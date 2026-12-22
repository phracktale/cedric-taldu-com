<?php

declare(strict_types=1);

namespace APress\Core\Editorial;

use APress\Core\Composition\Block;
use APress\Core\Composition\Composition;

/**
 * Lecture de la composition d'une page (spec 12, lot T4).
 *
 * Une page d'avant ce lot n'a que des blocs, ou rien, et aucune section : elle se
 * relit avec la mise en page qu'elle a toujours eue (PageRole), ses blocs sous le
 * contenu.
 */
final class PageComposition
{
    /**
     * @return list<array<string, mixed>>
     */
    public static function nodes(?string $json, PageRole $role = PageRole::Standard): array
    {
        $noeuds = json_decode((string) $json, true);

        return self::complete(is_array($noeuds) ? $noeuds : [], $role);
    }

    /**
     * @param  array<mixed> $nodes
     * @return list<array<string, mixed>>
     */
    public static function complete(array $nodes, PageRole $role = PageRole::Standard): array
    {
        $noeuds = Composition::fromStored($nodes);

        return Composition::fields($noeuds) !== [] ? $noeuds : $role->layout($noeuds);
    }

    /**
     * Découpe pour le rendu : une section, une suite de blocs, ou un bloc qui
     * prend toute la largeur (`full`).
     *
     * @param  list<array<string, mixed>> $nodes
     * @param  list<string>               $fullTypes types de blocs rendus seuls
     * @return list<array{section: string|null, full: bool, blocks: list<Block>}>
     */
    public static function segments(array $nodes, array $fullTypes = []): array
    {
        $segments = [];
        $blocs = [];

        foreach ($nodes as $noeud) {
            $section = Composition::fieldOf($noeud);
            $plein = in_array($noeud['type'] ?? null, $fullTypes, true);

            if ($section === null && !$plein) {
                $blocs = [...$blocs, ...Block::listFromArray([$noeud])];
                continue;
            }

            if ($blocs !== []) {
                $segments[] = ['section' => null, 'full' => false, 'blocks' => $blocs];
                $blocs = [];
            }
            $segments[] = ['section' => $section, 'full' => $plein, 'blocks' => $plein ? Block::listFromArray([$noeud]) : []];
        }
        if ($blocs !== []) {
            $segments[] = ['section' => null, 'full' => false, 'blocks' => $blocs];
        }

        return $segments;
    }
}
