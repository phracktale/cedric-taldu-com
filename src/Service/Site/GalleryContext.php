<?php

declare(strict_types=1);

namespace App\Service\Site;

use APress\Core\Front\PageContext;
use APress\Core\I18n\Locale;
use APress\Core\Repository\SettingRepository;
use APress\Core\Request;
use App\Domain\Catalog\ThumbnailLayout;
use App\Domain\Editorial\Theme;
use App\Repository\CategoryRepository;

/**
 * Sous-menu des galeries, pastille du panier, grilles et zoom des vignettes.
 *
 * Le sous-menu est alimenté DEPUIS LA BASE (02-front-public §1) : ajouter une
 * galerie en back-office la fait apparaître dans la navigation de tout le site.
 */
final class GalleryContext implements PageContext
{
    public function __construct(
        private readonly CategoryRepository $categories,
        private readonly SettingRepository $settings,
        private readonly CartState $cart,
    ) {
    }

    public function data(Request $request, Locale $locale, bool $static): array
    {
        return [
            'menuCategories' => $this->categories->findPublished(),
            // Renseigné par les pages de galerie et d'œuvre.
            'currentCategoryId' => null,
            ...($static ? ['cartCount' => 0] : $this->cart->state($request)),
        ];
    }

    public function menuSections(): array
    {
        return [
            'gallery.index' => 'gallery',
            'artwork.index' => 'works',
            'category.show' => 'gallery',
            'artwork.show' => 'gallery',
        ];
    }

    public function cssVariables(): string
    {
        $images = $this->settings->json(Theme::IMAGES_SETTING);

        return array_key_exists('zoom', $images) ? Theme::zoomCss(Theme::zoom($images['zoom'])) : '';
    }

    /**
     * Grilles de vignettes d'œuvres à colonnes fixes (vignettes nettes,
     * 2026-09-30), engendrées des mêmes tables que les fichiers.
     */
    public function css(): string
    {
        return ThumbnailLayout::css();
    }
}
