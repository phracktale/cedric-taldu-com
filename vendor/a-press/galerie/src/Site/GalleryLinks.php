<?php

declare(strict_types=1);

namespace APress\Galerie\Site;

use APress\Core\I18n\Locale;
use APress\Core\Navigation\Cta;
use APress\Core\Navigation\LinkTarget;
use APress\Core\Navigation\LinkTargets;
use APress\Core\Navigation\SiteLinks;
use APress\Galerie\Repository\CategoryRepository;

/**
 * Galerie (et ses galeries en sous-menu), toutes les œuvres, chaque galerie publiée.
 */
final class GalleryLinks implements LinkTargets
{
    public function __construct(private readonly CategoryRepository $categories)
    {
    }

    public function targets(): array
    {
        $cibles = [
            // Première des cibles : celle d'un bouton sans cible valable.
            new LinkTarget(
                'gallery',
                SiteLinks::SECTIONS,
                'Galerie (et ses galeries en sous-menu)',
                'gallery.index',
                'nav.gallery',
                section: 'gallery',
                button: 'galleries',
                buttonLabel: 'Galeries',
                inMain: 20,
                dropdown: true,
            ),
            new LinkTarget('works', SiteLinks::SECTIONS, 'Toutes les œuvres', 'artwork.index', 'gallery.all_works_title', section: 'works', button: 'works'),
        ];

        foreach ($this->categories->findPublished() as $category) {
            $parametres = [];
            foreach (Locale::cases() as $langue) {
                $parametres[$langue->value] = ['slug' => $category->slug($langue)->value];
            }
            $cibles[] = new LinkTarget(
                'category:' . $category->id,
                'Galeries',
                $category->title(Locale::reference()),
                'category.show',
                $category->title(...),
                $parametres,
                button: Cta::ITEM,
                buttonChoice: 'Une galerie précise',
            );
        }

        return $cibles;
    }
}
