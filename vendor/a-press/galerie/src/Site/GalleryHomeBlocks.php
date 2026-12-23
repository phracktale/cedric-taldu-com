<?php

declare(strict_types=1);

namespace APress\Galerie\Site;

use APress\Core\Editorial\HomeBlockData;
use APress\Core\I18n\Locale;
use APress\Core\Repository\MediaRepository;
use APress\Galerie\Domain\Artwork;
use APress\Galerie\Repository\ArtworkAdminRepository;
use APress\Galerie\Repository\ArtworkRepository;
use APress\Galerie\Repository\CategoryRepository;

/**
 * Contenu des modules « Vitrine » et « Grille des galeries » de l'accueil.
 */
final class GalleryHomeBlocks implements HomeBlockData
{
    public function __construct(
        private readonly CategoryRepository $categories,
        private readonly ArtworkRepository $artworks,
        private readonly ArtworkAdminRepository $artworkAdmin,
        private readonly MediaRepository $medias,
    ) {
    }

    public function data(Locale $locale, array $contents): array
    {
        // Œuvres choisies par l'artiste, dans l'ordre choisi : celle du milieu est
        // présentée plus haute que les deux autres.
        $ids = [];
        $choisies = $contents['home.showcase']['artwork_ids'] ?? null;
        foreach (is_array($choisies) ? $choisies : [] as $id) {
            if (is_int($id) || (is_string($id) && ctype_digit($id))) {
                $ids[] = (int) $id;
            }
        }
        $vitrine = $this->artworks->findByIds($ids);

        return [
            'rubriques' => $this->categories->findPublished(),
            'vitrine' => $vitrine,
            'medias' => $this->medias->findByIds(array_values(array_filter(
                array_map(static fn (Artwork $oeuvre): ?int => $oeuvre->primaryMediaId, $vitrine),
                'is_int',
            ))),
        ];
    }

    public function options(string $section): array
    {
        if ($section !== 'vitrine') {
            return [];
        }

        $choix = [];
        foreach ($this->artworkAdmin->findFiltered() as $oeuvre) {
            $traductions = is_array($oeuvre['translations'] ?? null) ? $oeuvre['translations'] : [];
            $titre = $traductions['fr']['title'] ?? null;
            $choix[(int) $oeuvre['id']] = (is_string($titre) ? $titre : '') . ' (' . $oeuvre['reference'] . ')';
        }

        return $choix;
    }
}
