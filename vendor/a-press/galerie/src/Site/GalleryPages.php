<?php

declare(strict_types=1);

namespace APress\Galerie\Site;

use APress\Core\Front\EditorialPages;
use APress\Core\Front\PublicPage;
use APress\Core\Front\PublicPages;
use APress\Core\I18n\Locale;
use APress\Galerie\Repository\ArtworkRepository;
use APress\Galerie\Repository\CategoryRepository;

/**
 * Page mère Galerie, toutes les œuvres, galeries et œuvres publiées. Les pages
 * à chaîne de requête (série filtrée) restent servies par PHP.
 */
final class GalleryPages implements PublicPages
{
    public function __construct(
        private readonly CategoryRepository $categories,
        private readonly ArtworkRepository $artworks,
    ) {
    }

    public function pages(): iterable
    {
        foreach (['gallery.index', 'artwork.index'] as $route) {
            yield new PublicPage($route, EditorialPages::parameters(Locale::cases(), static fn (Locale $l): array => []));
        }

        foreach ($this->categories->findPublished() as $category) {
            yield new PublicPage('category.show', EditorialPages::parameters(
                $category->translations->availableLocales(),
                static fn (Locale $l): array => ['slug' => $category->slug($l)->value],
            ));
        }

        foreach ($this->artworks->findAllPublished() as $artwork) {
            yield new PublicPage('artwork.show', EditorialPages::parameters(
                $artwork->translations->availableLocales(),
                static fn (Locale $l): array => ['slug' => $artwork->slug($l)->value],
            ));
        }
    }
}
