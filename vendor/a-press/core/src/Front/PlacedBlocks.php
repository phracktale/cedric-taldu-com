<?php

declare(strict_types=1);

namespace APress\Core\Front;

use APress\Core\Media\Media;
use APress\Core\Composition\Block;
use APress\Core\Composition\ContentBlock;
use APress\Core\I18n\Locale;
use APress\Core\Repository\ContentBlockRepository;
use APress\Core\Repository\MediaRepository;
use APress\Core\Composition\BlockRegistry;

/**
 * Blocs de la bibliothèque placés dans la mise en page d'un type de contenu, prêts à
 * rendre : blocs de la langue et médias qu'ils citent, chargés en deux
 * requêtes. Une clef dont le bloc a disparu ne donne rien.
 */
final class PlacedBlocks
{
    public function __construct(
        private readonly ContentBlockRepository $blocks,
        private readonly MediaRepository $medias,
        private readonly BlockRegistry $blockTypes,
    ) {
    }

    /**
     * @param list<string> $keys clefs de placement (les autres sont ignorées)
     * @return array<int, array{blocks: list<Block>, medias: array<int, Media>}>
     */
    public function load(array $keys, Locale $locale): array
    {
        $ids = [];
        foreach ($keys as $key) {
            $id = ContentBlock::idFromKey($key);
            if ($id !== null) {
                $ids[] = $id;
            }
        }

        $parBloc = [];
        $tousLesBlocs = [];
        foreach ($this->blocks->findByIds($ids) as $id => $bloc) {
            $parBloc[$id] = $bloc->blocks($locale->value);
            $tousLesBlocs = [...$tousLesBlocs, ...$parBloc[$id]];
        }

        $medias = $this->medias->findByIds($this->blockTypes->mediaIdsIn($tousLesBlocs));

        $places = [];
        foreach ($parBloc as $id => $blocs) {
            $places[$id] = ['blocks' => $blocs, 'medias' => $medias];
        }

        return $places;
    }
}
