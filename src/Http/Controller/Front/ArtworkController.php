<?php

declare(strict_types=1);

namespace App\Http\Controller\Front;

use APress\Core\Exception\NotFoundException;
use APress\Core\Request;
use APress\Core\Response;
use APress\Core\View\View;
use App\Service\Site\GalleryLayouts;
use App\Domain\Catalog\Artwork;
use App\Domain\Catalog\Technique;
use APress\Core\Exception\InvalidSlug;
use APress\Core\I18n\Locale;
use APress\Core\Slug;
use App\Repository\ArtworkRepository;
use App\Repository\CategoryRepository;
use APress\Core\Repository\MediaRepository;
use APress\Core\I18n\UrlGenerator;
use APress\Core\Seo\StructuredData;
use APress\Core\Front\Chrome;

/**
 * Fiche œuvre, en LECTURE SEULE.
 *
 * 02-front-public §4. La zone d'achat, les reproductions et le formulaire de
 * question arrivent aux lots 3 et 4 : ici, le bouton « Acquérir » n'est pas
 * encore posé, mais l'information qui le conditionne — statut et prix — est
 * déjà là et déjà testée.
 */
final class ArtworkController
{
    /** 02-front-public §4 : trois œuvres « De la même recherche ». */
    private const LIEES = 3;

    public function __construct(
        private readonly View $view,
        private readonly Chrome $chrome,
        private readonly ArtworkRepository $artworks,
        private readonly CategoryRepository $categories,
        private readonly MediaRepository $medias,
        private readonly UrlGenerator $url,
        private readonly \App\Service\Content\PreviewToken $preview,
        private readonly \App\Repository\ProductRepository $products,
        private readonly StructuredData $seo,
        private readonly GalleryLayouts $layouts,
        // Extension « boutique » active ? Sinon ni reproductions ni ajout au panier.
        private readonly bool $boutique = true,
    ) {
    }

    public function show(Request $request): Response
    {
        $locale = Locale::fromString($request->attribute('locale') ?? Locale::reference()->value);
        $slug = self::slug($request->attribute('slug'));

        $artwork = $this->artworks->findBySlug($locale, $slug);
        $isPreview = false;

        // 04-back-office §5 : apercu avant publication par lien signe. La
        // recherche non filtree n'a lieu QUE si un jeton est present, et le
        // jeton n'ouvre que l'œuvre pour laquelle il a ete emis. Un jeton
        // absent, faux ou perime laisse le brouillon en 404, jamais en 403 :
        // 06-securite §8 interdit de confirmer son existence.
        if ($artwork === null && $request->query('preview') !== null) {
            $candidate = $this->artworks->findBySlugIncludingDrafts($locale, $slug);

            if (
                $candidate !== null
                && $this->preview->isValid((string) $request->query('preview'), 'artwork', $candidate->id)
            ) {
                $artwork = $candidate;
                $isPreview = true;
            }
        }

        if ($artwork === null) {
            throw new NotFoundException('Œuvre introuvable.');
        }

        $category = $this->categories->findById($artwork->categoryId);
        $related = $this->artworks->findRelated($artwork, self::LIEES);
        $medias = $this->medias->findByIds($this->mediaIds($artwork, $related));

        // Image de partage / données structurées : le visuel principal, en URL
        // absolue. Un aperçu de brouillon n'est pas partageable.
        $ogImage = $isPreview ? null : $this->primaryImageUrl($artwork, $medias);

        $data = [
            ...$this->chrome->base($request, $locale),
            'metaTitle' => $artwork->metaTitle($locale, $this->chrome->identity()->name),
            ...$this->layouts->data('artwork', $locale),
            'metaDescription' => $artwork->metaDescription($locale),
            'canonical' => $this->url->absolute('artwork.show', [
                'locale' => $locale->value,
                'slug' => $artwork->slug($locale)->value,
            ]),
            'alternates' => $this->alternates($artwork, $locale),
            'localeSwitch' => $this->alternatePaths($artwork),
            // Un aperçu de brouillon n'est pas indexable : pas de données structurées.
            'jsonLd' => $isPreview ? null : $this->artworkGraph($artwork, $category, $locale, $ogImage),
            'ogImage' => $ogImage,
            'currentCategoryId' => $artwork->categoryId,
            'artwork' => $artwork,
            'category' => $category,
            'related' => $related,
            'medias' => $medias,
            'isTranslated' => $artwork->isTranslatedIn($locale),
            'isPreview' => $isPreview,
            // Reproductions publiees de cette œuvre. Un apercu de brouillon
            // n'en montre aucune : elles n'existent pas encore publiquement.
            'products' => $isPreview || !$this->boutique ? [] : $this->products->findPublishedForArtwork($artwork->id, $locale),
            // Chaîne vide : boutique inactive, la route cart.add n'existe pas.
            'cartAddUrl' => $this->boutique ? $this->url->route('cart.add', ['locale' => $locale->value]) : '',
        ];

        $response = Response::html($this->view->render('front/artwork', $data, layout: 'layouts/public'));

        // Un apercu n'est ni indexable ni mettable en cache : le lien circule,
        // et la page qu'il ouvre n'existe pas encore publiquement.
        return $isPreview
            ? $response
                ->withHeader('X-Robots-Tag', 'noindex, nofollow')
                ->withHeader('Cache-Control', 'no-store, private')
            : $response;
    }

    /**
     * Product + VisualArtwork + fil d'Ariane de l'œuvre (05-i18n-seo §5).
     *
     * @return list<array<string, mixed>>
     */
    private function artworkGraph(
        Artwork $artwork,
        ?\App\Domain\Catalog\Category $category,
        Locale $locale,
        ?string $image,
    ): array {
        $url = $this->url->absolute('artwork.show', [
            'locale' => $locale->value,
            'slug' => $artwork->slug($locale)->value,
        ]);

        // Retours Search Console du 2026-10-26 : dans la langue de la page,
        // technique décomposée, titre, auteur et année sur l'œuvre.
        $technique = Technique::resolve($artwork->technique)?->schema($locale) ?? [];

        $product = $this->seo->artwork([
            'name' => $artwork->title($locale),
            'url' => $url,
            'description' => $artwork->productDescription($locale, $this->seo->artistName()),
            'material' => $artwork->techniqueLabel($locale),
            'artform' => $technique['artform'] ?? null,
            'artMedium' => $technique['artMedium'] ?? null,
            'artworkSurface' => $technique['artworkSurface'] ?? null,
            'year' => $artwork->year,
            'creatorUrl' => $this->url->absolute('page.about', ['locale' => $locale->value]),
            'widthMm' => $artwork->dimensions?->widthMm,
            'heightMm' => $artwork->dimensions?->heightMm,
            'priceDecimal' => $artwork->price?->decimal(),
            // Statut ET stock (2026-10-27) : des exemplaires épuisés sont SoldOut.
            'availability' => $artwork->schemaAvailability(),
            'image' => $image,
        ]);

        $trail = [
            ['name' => self::home($locale), 'url' => $this->url->absolute('home', ['locale' => $locale->value])],
            [
                'name' => GalleryController::galleryName($locale),
                'url' => $this->url->absolute('gallery.index', ['locale' => $locale->value]),
            ],
        ];

        if ($category !== null) {
            $trail[] = [
                'name' => $category->title($locale),
                'url' => $this->url->absolute('category.show', [
                    'locale' => $locale->value,
                    'slug' => $category->slug($locale)->value,
                ]),
            ];
        }

        $trail[] = ['name' => $artwork->title($locale), 'url' => $url];

        return [$product, $this->seo->breadcrumb($trail)];
    }

    private static function home(Locale $locale): string
    {
        return $locale === Locale::Fr ? 'Accueil' : 'Home';
    }

    /**
     * @param list<Artwork> $related
     * @return list<int>
     */
    private function mediaIds(Artwork $artwork, array $related): array
    {
        $ids = [];

        foreach ([$artwork, ...$related] as $candidate) {
            if ($candidate->primaryMediaId !== null) {
                $ids[] = $candidate->primaryMediaId;
            }
        }

        return $ids;
    }

    /**
     * URL absolue du visuel principal, dans son plus grand dérivé JPEG, ou null.
     *
     * Sert au partage social (og:image) et aux données structurées (Schema
     * image), qui exigent une URL complète et un format universel.
     *
     * @param array<int, \APress\Core\Media\Media> $medias
     */
    private function primaryImageUrl(Artwork $artwork, array $medias): ?string
    {
        $media = $artwork->primaryMediaId === null ? null : ($medias[$artwork->primaryMediaId] ?? null);

        if (!$media instanceof \APress\Core\Media\Media) {
            return null;
        }

        $widths = $media->availableWidths();

        if ($widths === []) {
            return null;
        }

        return $this->url->absoluteMedia($media->derivativeFilename($widths[count($widths) - 1], 'jpg'));
    }

    /**
     * @return array<string, string>
     */
    private function alternates(Artwork $artwork, Locale $locale): array
    {
        if (!$artwork->isTranslatedIn($locale)) {
            return [];
        }

        $alternates = [];

        foreach (Locale::cases() as $other) {
            if ($artwork->isTranslatedIn($other)) {
                $alternates[$other->value] = $this->url->absolute('artwork.show', [
                    'locale' => $other->value,
                    'slug' => $artwork->slug($other)->value,
                ]);
            }
        }

        return $alternates;
    }

    /**
     * @return array<string, string>
     */
    private function alternatePaths(Artwork $artwork): array
    {
        $paths = [];

        foreach (Locale::cases() as $other) {
            $paths[$other->value] = $this->url->route('artwork.show', [
                'locale' => $other->value,
                'slug' => $artwork->slug($other)->value,
            ]);
        }

        return $paths;
    }

    private static function slug(?string $value): Slug
    {
        try {
            return Slug::fromString($value ?? '');
        } catch (InvalidSlug) {
            throw new NotFoundException('Œuvre introuvable.');
        }
    }
}
