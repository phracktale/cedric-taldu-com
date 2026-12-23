<?php

declare(strict_types=1);

namespace App\Service\View;

/**
 * Menu du back-office, regroupé en rubriques (retours du 2026-09-25).
 *
 * Source unique : la mise en page l'affiche en rubriques déroulantes. Une
 * entrée `null` est un séparateur. Les écrans à venir (carte interactive,
 * paramètres globaux, modèles) s'ajoutent ici quand ils existent.
 */
final class AdminMenu
{
    /** Pictogrammes des rubriques : caractères seuls, aucune police d'icônes. */
    private const PICTOS = ['Contenus' => '✎', 'Boutique' => '▣', 'Galerie' => '▣', 'Modules' => '◫', 'Extensions' => '⧉', 'Paramètres' => '⚙'];

    /**
     * @param list<array{chemin: string, libelle: string, groupe?: string}> $extensions entrées
     *        déclarées par les extensions actives (A-Press, lots 2 et 3). Une entrée
     *        rejoint la rubrique qu'elle nomme (après un séparateur, ou avant
     *        « Extensions » dans Paramètres) ; sans rubrique connue, elle va dans
     *        une rubrique « Extensions », omise si vide.
     * @return list<array{label: string, items: list<array{chemin: string, libelle: string}|null>}>
     */
    public static function groups(array $extensions = []): array
    {
        $groupes = self::base();
        // Les écrans de la galerie ouvrent la rubrique « Boutique » ; sans
        // boutique, ils forment la rubrique « Galerie ».
        $galerie = array_values(array_filter($extensions, static fn (array $e): bool => ($e['groupe'] ?? '') === 'Galerie'));
        $extensions = array_filter($extensions, static fn (array $e): bool => ($e['groupe'] ?? '') !== 'Galerie');
        if ($galerie !== []) {
            $vend = in_array('Boutique', array_column($extensions, 'groupe'), true);
            array_splice($groupes, 1, 0, [[
                'label' => $vend ? 'Boutique' : 'Galerie',
                'items' => array_map(static fn (array $e): array => ['chemin' => $e['chemin'], 'libelle' => $e['libelle']], $galerie),
            ]]);
        }

        $autres = [];
        $separe = [];

        foreach ($extensions as $entree) {
            $item = ['chemin' => $entree['chemin'], 'libelle' => $entree['libelle']];
            $index = array_search($entree['groupe'] ?? '', array_column($groupes, 'label'), true);

            if ($index === false) {
                $autres[] = $item;
            } elseif ($groupes[$index]['label'] === 'Paramètres') {
                // Avant « Extensions » et « Historique », qui ferment la rubrique.
                array_splice($groupes[$index]['items'], count($groupes[$index]['items']) - 2, 0, [$item]);
            } else {
                if (!isset($separe[$index])) {
                    $groupes[$index]['items'][] = null;
                    $separe[$index] = true;
                }
                $groupes[$index]['items'][] = $item;
            }
        }

        if ($autres !== []) {
            // Avant « Paramètres », qui reste la dernière rubrique.
            array_splice($groupes, count($groupes) - 1, 0, [['label' => 'Extensions', 'items' => $autres]]);
        }

        return $groupes;
    }

    /**
     * Rubriques du site lui-même, sans extension. Les écrans des galeries et de la
     * boutique viennent de leurs extensions.
     *
     * @return list<array{label: string, items: list<array{chemin: string, libelle: string}|null>}>
     */
    private static function base(): array
    {
        return [
            ['label' => 'Contenus', 'items' => [
                ['chemin' => '/admin/medias', 'libelle' => 'Médiathèque'],
                ['chemin' => '/admin/pages', 'libelle' => 'Pages'],
            ]],
            ['label' => 'Modules', 'items' => [
                ['chemin' => '/admin/messages', 'libelle' => 'Messages'],
                ['chemin' => '/admin/newsletter', 'libelle' => 'Newsletter'],
                ['chemin' => '/admin/carte', 'libelle' => 'Carte interactive'],
            ]],
            ['label' => 'Paramètres', 'items' => [
                ['chemin' => '/admin/global', 'libelle' => 'Global'],
                ['chemin' => '/admin/apparence', 'libelle' => 'Apparence'],
                ['chemin' => '/admin/menu', 'libelle' => 'Menu'],
                ['chemin' => '/admin/templates', 'libelle' => 'Templates'],
                ['chemin' => '/admin/blocs', 'libelle' => 'Blocs'],
                ['chemin' => '/admin/ecoindex', 'libelle' => 'EcoIndex'],
                // Thèmes (lot 4) et extensions (lot 2) A-Press.
                ['chemin' => '/admin/themes', 'libelle' => 'Thèmes'],
                ['chemin' => '/admin/extensions', 'libelle' => 'Extensions'],
                // Historique des versions (demande du 2026-09-30), toujours en dernier.
                ['chemin' => '/admin/historique', 'libelle' => 'Historique'],
            ]],
        ];
    }

    /**
     * Menu au format du cadre A-Press (gabarit admin/cadre du cœur) : adresses
     * complètes, rubrique et écran courants signalés.
     *
     * @param list<array{chemin: string, libelle: string, groupe?: string}> $extensions
     * @return list<array{
     *     libelle: string, url: string, picto: string, courant: bool,
     *     entrees: list<array{url: string, libelle: string, courant: bool}|null>
     * }>
     */
    public static function cadre(string $base, string $path, array $extensions = []): array
    {
        $rubriques = [];
        $courante = self::groupOf($path, $extensions);

        foreach (self::groups($extensions) as $groupe) {
            $entrees = array_map(static fn (?array $item): ?array => $item === null ? null : [
                'url' => $base . $item['chemin'],
                'libelle' => $item['libelle'],
                'courant' => self::isCurrent($path, $item['chemin']),
            ], $groupe['items']);
            $premiere = array_values(array_filter($entrees))[0] ?? null;

            if ($premiere === null) {
                continue;
            }

            $rubriques[] = [
                'libelle' => $groupe['label'],
                'url' => $premiere['url'],
                'picto' => self::PICTOS[$groupe['label']] ?? '•',
                'courant' => $groupe['label'] === $courante,
                'entrees' => $entrees,
            ];
        }

        return $rubriques;
    }

    /**
     * Rubrique contenant le chemin demandé (écran ou sous-écran), ou null.
     *
     * @param list<array{chemin: string, libelle: string, groupe?: string}> $extensions
     */
    public static function groupOf(string $path, array $extensions = []): ?string
    {
        foreach (self::groups($extensions) as $groupe) {
            foreach ($groupe['items'] as $item) {
                if ($item !== null && self::isCurrent($path, $item['chemin'])) {
                    return $groupe['label'];
                }
            }
        }

        return null;
    }

    /**
     * L'entrée correspond-elle à la page courante (écran ou sous-écran) ?
     */
    public static function isCurrent(string $path, string $chemin): bool
    {
        // Le contenu des blocs de l'accueil s'ouvre depuis la page Accueil.
        $path = str_starts_with($path, '/admin/accueil/') ? '/admin/pages' : $path;

        return $path === $chemin || str_starts_with($path, $chemin . '/');
    }
}
