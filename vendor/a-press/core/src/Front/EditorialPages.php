<?php

declare(strict_types=1);

namespace APress\Core\Front;

use APress\Core\ClockInterface;
use APress\Core\Composition\Composition;
use APress\Core\Editorial\PageRole;
use APress\Core\I18n\Locale;
use APress\Core\Repository\PageRepository;
use APress\Core\Repository\PostRepository;

/**
 * Toutes les pages publiques du site : l'accueil, celles des extensions, les
 * actus, puis les pages. Une page traduite dans une seule langue n'y figure que
 * pour cette langue (05-i18n-seo §3).
 */
final class EditorialPages implements PublicPages
{
    /** Au-delà, les actus les plus anciennes restent servies par PHP. */
    private const STATIC_POSTS = 1000;

    /** Au-delà, le sitemap devrait être scindé. */
    private const MAX_POSTS = 5000;

    /**
     * @param iterable<PublicPages> $extensions
     */
    public function __construct(
        private readonly PageRepository $pages,
        private readonly PostRepository $posts,
        private readonly ClockInterface $clock,
        private readonly iterable $extensions = [],
    ) {
    }

    public function pages(): iterable
    {
        yield new PublicPage('home', self::parameters(Locale::cases(), static fn (Locale $l): array => []));

        foreach ($this->extensions as $extension) {
            yield from $extension->pages();
        }

        foreach ($this->posts->findPublished($this->clock->now(), self::MAX_POSTS, 0) as $rang => $post) {
            yield new PublicPage(
                'blog.show',
                self::parameters($post->translations->availableLocales(), static fn (Locale $l): array => ['slug' => $post->slug($l)->value]),
                $rang < self::STATIC_POSTS,
            );
        }

        foreach ($this->pages->findAllPublished() as $page) {
            // Déjà données : l'accueil en tête, les actus dans leur boucle.
            if (in_array($page->role(), [PageRole::Home, PageRole::Article], true)) {
                continue;
            }

            yield new PublicPage(
                $page->routeName(),
                self::parameters($page->translations->availableLocales(), $page->routeParameters(...)),
                // Un formulaire porte un jeton horodaté émis à l'affichage.
                !in_array('form', Composition::fields($page->composition(Locale::reference())), true),
            );
        }
    }

    /**
     * @param  list<Locale>                              $locales
     * @param  callable(Locale): array<string, string|int> $parameters
     * @return array<string, array<string, string|int>>
     */
    public static function parameters(array $locales, callable $parameters): array
    {
        $parLangue = [];
        foreach ($locales as $locale) {
            $parLangue[$locale->value] = $parameters($locale);
        }

        return $parLangue;
    }
}
