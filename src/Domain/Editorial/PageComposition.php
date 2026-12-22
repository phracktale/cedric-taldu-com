<?php

declare(strict_types=1);

namespace App\Domain\Editorial;

use APress\Core\Composition\Block;
use APress\Core\Composition\Composition;

/**
 * Lecture de la composition d'une page (spec 12, lot T4).
 *
 * Une page d'avant ce lot n'a que des blocs, ou rien, et aucune section : elle se
 * relit avec la mise en page qu'elle a toujours eue, ses blocs sous le contenu.
 */
final class PageComposition
{
    /**
     * @return list<array<string, mixed>>
     */
    public static function nodes(?string $json): array
    {
        $noeuds = json_decode((string) $json, true);

        return self::complete(is_array($noeuds) ? $noeuds : []);
    }

    /**
     * @param  array<mixed> $nodes
     * @return list<array<string, mixed>>
     */
    public static function complete(array $nodes): array
    {
        $noeuds = Composition::fromStored($nodes);

        if (Composition::fields($noeuds) !== []) {
            return $noeuds;
        }

        return [
            Composition::field('header'),
            Composition::field('cover'),
            Composition::field('body'),
            ...$noeuds,
            Composition::field('pdf'),
        ];
    }

    /**
     * Découpe pour le rendu : une section, ou une suite de blocs.
     *
     * @param  list<array<string, mixed>> $nodes
     * @return list<array{section: string|null, blocks: list<Block>}>
     */
    public static function segments(array $nodes): array
    {
        $segments = [];
        $blocs = [];

        foreach ($nodes as $noeud) {
            $section = Composition::fieldOf($noeud);

            if ($section === null) {
                $blocs = [...$blocs, ...Block::listFromArray([$noeud])];
                continue;
            }

            if ($blocs !== []) {
                $segments[] = ['section' => null, 'blocks' => $blocs];
                $blocs = [];
            }
            $segments[] = ['section' => $section, 'blocks' => []];
        }

        if ($blocs !== []) {
            $segments[] = ['section' => null, 'blocks' => $blocs];
        }

        return $segments;
    }
}
