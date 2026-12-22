<?php

declare(strict_types=1);

namespace APress\Core\Editorial;

/**
 * Hiérarchie des pages en back-office. Les pages arrivent dans l'ordre voulu
 * entre sœurs ; chacune porte `id` et `parent_id`.
 */
final class PageTree
{
    /**
     * Liste à plat, chaque page suivie de ses enfants, avec son niveau.
     *
     * @param  list<array<string, mixed>> $pages
     * @return list<array<string, mixed>>
     */
    public static function flatten(array $pages): array
    {
        $ids = array_column($pages, 'id');
        $parParent = [];
        foreach ($pages as $page) {
            $parent = in_array($page['parent_id'] ?? null, $ids, true) ? (int) $page['parent_id'] : 0;
            $parParent[$parent][] = $page;
        }

        $liste = self::branch($parParent, 0, 0);

        // Une boucle, impossible par l'écran, ne doit pas faire disparaître ses pages.
        $vues = array_column($liste, 'id');
        foreach ($pages as $page) {
            if (!in_array($page['id'], $vues, true)) {
                $liste[] = [...$page, 'depth' => 0];
            }
        }

        return $liste;
    }

    /**
     * Pages sous lesquelles celle-ci peut se ranger : ni elle, ni sa descendance.
     *
     * @param  list<array<string, mixed>> $pages
     * @return list<array<string, mixed>>
     */
    public static function parentsFor(?int $id, array $pages): array
    {
        $exclues = $id === null ? [] : [$id];

        do {
            $avant = count($exclues);
            foreach ($pages as $page) {
                if (in_array($page['parent_id'] ?? null, $exclues, true) && !in_array($page['id'], $exclues, true)) {
                    $exclues[] = $page['id'];
                }
            }
        } while (count($exclues) > $avant);

        return array_values(array_filter(
            self::flatten($pages),
            static fn (array $page): bool => !in_array($page['id'], $exclues, true),
        ));
    }

    /**
     * @param  array<int, list<array<string, mixed>>> $byParent
     * @return list<array<string, mixed>>
     */
    private static function branch(array $byParent, int $parent, int $depth): array
    {
        $liste = [];
        foreach ($byParent[$parent] ?? [] as $page) {
            $liste[] = [...$page, 'depth' => $depth];
            $liste = [...$liste, ...self::branch($byParent, (int) $page['id'], $depth + 1)];
        }

        return $liste;
    }
}
