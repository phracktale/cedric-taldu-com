<?php

declare(strict_types=1);

namespace APress\Core\Http\Controller\Front;

use APress\Core\ClockInterface;
use APress\Core\Exception\NotFoundException;
use APress\Core\Request;
use APress\Core\Response;
use APress\Core\Editorial\Page;
use APress\Core\Exception\InvalidSlug;
use APress\Core\I18n\Locale;
use APress\Core\Slug;
use APress\Core\Repository\MediaRepository;
use APress\Core\Repository\PageRepository;
use APress\Core\Repository\PostRepository;
use APress\Core\I18n\UrlGenerator;
use APress\Core\Seo\StructuredData;
use APress\Core\Front\PageView;

/**
 * Blog public « Actus » : la page Actus et sa liste paginée, une actu (02-front
 * §6). Depuis le lot T5 de la spec 12, l'une et l'autre sont des pages.
 *
 * La visibilité — publié ET daté au plus tard maintenant — est portée par le
 * dépôt ; le contrôleur lui passe l'heure courante et ne décide de rien. Un
 * article non visible renvoie 404, jamais 403 (06-securite §8, pas d'énumération).
 */
final class BlogController
{
    private const PER_PAGE = 9;

    public function __construct(
        private readonly PageView $view,
        private readonly PageRepository $pages,
        private readonly PostRepository $posts,
        private readonly MediaRepository $medias,
        private readonly UrlGenerator $url,
        private readonly ClockInterface $clock,
        private readonly StructuredData $seo,
    ) {
    }

    public function index(Request $request): Response
    {
        $locale = self::locale($request);
        $now = $this->clock->now();

        $total = $this->posts->countPublished($now);
        $pages = max(1, (int) ceil($total / self::PER_PAGE));

        // La page vient de l'URL : bornée aux pages qui existent, pour qu'un
        // « ?page=99999999 » ne déborde pas l'entier.
        $page = min(self::page($request->query('page')), $pages);

        $posts = $this->posts->findPublished($now, self::PER_PAGE, ($page - 1) * self::PER_PAGE);

        return $this->view->response($request, 'front/blog-list', $this->newsPage(), [
            'posts' => $posts,
            'medias' => $this->coversFor($posts),
            // « page » est la page du site ; ceci, le numéro dans la liste.
            'pageNumber' => $page,
            'pages' => $pages,
            'articleUrl' => fn (string $slug): string
                => $this->url->route('blog.show', ['locale' => $locale->value, 'slug' => $slug]),
        ]);
    }

    public function show(Request $request): Response
    {
        $locale = self::locale($request);
        $slug = self::slug($request->attribute('slug'));

        $post = $this->posts->findBySlug($locale, $slug, $this->clock->now());

        if ($post === null) {
            throw new NotFoundException('Article introuvable.');
        }

        // L'actu est une page : sa composition la rend, ses champs d'exposition
        // viennent de Post.
        $page = $this->pages->findById($post->id) ?? throw new NotFoundException('Article introuvable.');
        $cover = $post->coverMediaId === null ? null : ($this->coversFor([$post])[$post->coverMediaId] ?? null);

        return $this->view->response($request, 'front/blog-article', $page, [
            'post' => $post,
            'listUrl' => $this->url->route('blog.index', ['locale' => $locale->value]),
            'jsonLd' => $this->articleGraph($post, $locale, $cover),
        ]);
    }

    private function newsPage(): Page
    {
        return $this->pages->findByCode('news') ?? throw new NotFoundException('Page Actus introuvable.');
    }

    /**
     * BlogPosting (ou Event si daté) + fil d'Ariane (05-i18n-seo §5).
     *
     * @return list<array<string, mixed>>
     */
    private function articleGraph(\APress\Core\Editorial\Post $post, Locale $locale, ?\APress\Core\Media\Media $cover): array
    {
        $url = $this->url->absolute('blog.show', ['locale' => $locale->value, 'slug' => $post->slug($locale)->value]);
        $home = $locale === Locale::Fr ? 'Accueil' : 'Home';
        $news = $locale === Locale::Fr ? 'Actus' : 'News';

        // Retours Search Console du 2026-10-26 : l'événement décrit en entier,
        // dans la langue de la page.
        $article = $this->seo->article([
            'name' => $post->title($locale),
            'url' => $url,
            'datePublished' => $post->publishedAt?->format('Y-m-d'),
            'image' => $this->imageUrl($cover),
            'description' => $post->excerpt($locale),
            'eventDate' => $post->eventDate?->format('Y-m-d'),
            'eventEndDate' => $post->eventEndDate?->format('Y-m-d'),
            'eventPlace' => $post->eventPlace,
            'eventStreet' => $post->eventStreet,
            'eventPostalCode' => $post->eventPostalCode,
            'eventCity' => $post->eventCity,
            'eventCountry' => $post->eventCountry,
            'eventStatus' => $post->eventStatus->schemaUrl(),
            'eventDescription' => $post->eventDescription($locale),
            'performerUrl' => $this->url->absolute('page.about', ['locale' => $locale->value]),
            'organizerName' => $post->eventOrganizer,
            'organizerUrl' => $post->eventOrganizerUrl,
            'eventPriceDecimal' => $post->eventPriceCents === null
                ? null
                : \APress\Core\Money::fromCents($post->eventPriceCents)->decimal(),
            'eventUrl' => $post->eventUrl,
        ]);

        return [$article, $this->seo->breadcrumb([
            ['name' => $home, 'url' => $this->url->absolute('home', ['locale' => $locale->value])],
            ['name' => $news, 'url' => $this->url->absolute('blog.index', ['locale' => $locale->value])],
            ['name' => $post->title($locale), 'url' => $url],
        ])];
    }

    /**
     * Image d'une actu pour Google : la couverture, en URL absolue, à sa plus
     * grande largeur produite en JPEG (même règle que la fiche d'œuvre).
     */
    private function imageUrl(?\APress\Core\Media\Media $media): ?string
    {
        if ($media === null) {
            return null;
        }

        $widths = $media->availableWidths();

        return $widths === []
            ? null
            : $this->url->absoluteMedia($media->derivativeFilename($widths[count($widths) - 1], 'jpg'));
    }

    /**
     * Couvertures des articles listés, indexées par identifiant de média.
     *
     * @param list<\APress\Core\Editorial\Post> $posts
     * @return array<int, \APress\Core\Media\Media>
     */
    private function coversFor(array $posts): array
    {
        $ids = [];

        foreach ($posts as $post) {
            if ($post->coverMediaId !== null) {
                $ids[] = $post->coverMediaId;
            }
        }

        return $ids === [] ? [] : $this->medias->findByIds($ids);
    }

    private static function slug(?string $value): Slug
    {
        try {
            return Slug::fromString($value ?? '');
        } catch (InvalidSlug) {
            // Un slug malformé ne désigne aucun article : 404, pas une erreur.
            throw new NotFoundException('Article introuvable.');
        }
    }

    private static function page(?string $value): int
    {
        if ($value === null || !ctype_digit($value) || strlen($value) > 6) {
            return 1;
        }

        return max(1, (int) $value);
    }

    private static function locale(Request $request): Locale
    {
        return Locale::fromString($request->attribute('locale') ?? Locale::reference()->value);
    }
}
