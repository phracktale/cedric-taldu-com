<?php

declare(strict_types=1);

namespace App\Repository\Admin;

use APress\Core\Composition\Block;
use APress\Core\Composition\BlockRegistry;
use APress\Core\Media\MediaUsage;
use APress\Core\Media\MediaUsageProvider;
use PDO;

/**
 * Où le site se sert de ses images : œuvres, galeries, pages, blocs, accueil.
 *
 * Provisoire (spec 13) : les pages et les blocs rejoignent le cœur au lot A2,
 * les œuvres et les galeries leur extension au lot A3.
 */
final class SiteMediaUsages implements MediaUsageProvider
{
    private const LIENS_DIRECTS = [
        'SELECT cover_media_id AS id, COUNT(*) AS nombre FROM categories WHERE cover_media_id IN (%s) GROUP BY cover_media_id',
        'SELECT primary_media_id AS id, COUNT(*) AS nombre FROM artworks WHERE primary_media_id IN (%s) GROUP BY primary_media_id',
        'SELECT media_id AS id, COUNT(*) AS nombre FROM artwork_media WHERE media_id IN (%s) GROUP BY media_id',
    ];

    public function __construct(
        private readonly PDO $pdo,
        private readonly BlockRegistry $blockTypes,
    ) {
    }

    /**
     * Chaque usage d'une image, nommé (retour client du 2026-09-29) : l'artiste
     * voit OÙ elle sert, et peut l'y retirer. Couvre les liens directs (œuvres,
     * images secondaires, couvertures de galerie, de page et d'actu), les blocs
     * (pages, actus, bibliothèque) et l'accueil (fond du hero, portrait).
     *
     * @return list<MediaUsage>
     */
    public function usagesOf(int $mediaId): array
    {
        $usages = [];

        $requetes = [
            ['artwork', 'image principale', "SELECT a.id, a.reference AS ref, t.title FROM artworks a
                LEFT JOIN artwork_translations t ON t.artwork_id = a.id AND t.locale = 'fr'
                WHERE a.primary_media_id = :id ORDER BY a.id"],
            ['artwork', 'image secondaire', "SELECT a.id, a.reference AS ref, t.title FROM artwork_media am
                JOIN artworks a ON a.id = am.artwork_id
                LEFT JOIN artwork_translations t ON t.artwork_id = a.id AND t.locale = 'fr'
                WHERE am.media_id = :id ORDER BY a.id"],
            ['category', 'couverture', "SELECT c.id, NULL AS ref, t.title FROM categories c
                LEFT JOIN category_translations t ON t.category_id = c.id AND t.locale = 'fr'
                WHERE c.cover_media_id = :id ORDER BY c.id"],
            ['page', 'couverture', "SELECT p.id, NULL AS ref, t.title FROM pages p
                LEFT JOIN page_translations t ON t.page_id = p.id AND t.locale = 'fr'
                WHERE p.cover_media_id = :id ORDER BY p.id"],
            ['block', 'illustration', 'SELECT id, NULL AS ref, name AS title FROM content_blocks
                WHERE illustration_media_id = :id ORDER BY id'],
        ];

        foreach ($requetes as [$type, $role, $sql]) {
            $statement = $this->pdo->prepare($sql);
            $statement->execute(['id' => $mediaId]);
            foreach ($statement->fetchAll(PDO::FETCH_ASSOC) as $ligne) {
                $usages[] = self::usage($type, $ligne, $role);
            }
        }

        // Blocs : le JSON est lu par la même règle que le rendu (BlockRegistry::mediaIdsIn).
        $blocs = [
            ['page', "SELECT t.page_id AS id, t.blocks AS json, fr.title FROM page_translations t
                LEFT JOIN page_translations fr ON fr.page_id = t.page_id AND fr.locale = 'fr'
                WHERE t.blocks IS NOT NULL"],
            ['block', "SELECT id, CONCAT('[', COALESCE(blocks_fr, '[]'), ',', COALESCE(blocks_en, '[]'), ']') AS json, name AS title
                FROM content_blocks"],
        ];
        $vus = [];
        foreach ($blocs as [$type, $sql]) {
            $statement = $this->pdo->query($sql);
            foreach ($statement === false ? [] : $statement->fetchAll(PDO::FETCH_ASSOC) as $ligne) {
                $cle = $type . ':' . $ligne['id'];
                if (isset($vus[$cle]) || !in_array($mediaId, $this->mediaInJson((string) $ligne['json']), true)) {
                    continue;
                }
                $vus[$cle] = true;
                $usages[] = self::usage($type, $ligne, 'bloc image');
            }
        }

        // Accueil : fond du hero, portrait de l'atelier.
        $statement = $this->pdo->prepare("SELECT `key`, value FROM settings WHERE `key` IN ('home.hero', 'home.studio')");
        $statement->execute();
        foreach ($statement->fetchAll(PDO::FETCH_ASSOC) as $ligne) {
            $document = json_decode((string) $ligne['value'], true);
            $commun = is_array($document) && is_array($document['common'] ?? null) ? $document['common'] : [];
            if ($ligne['key'] === 'home.hero' && ($commun['background']['media_id'] ?? null) === $mediaId) {
                $usages[] = new MediaUsage('Accueil — fond du hero', '/admin/accueil/hero');
            }
            if ($ligne['key'] === 'home.studio' && ($commun['portrait_media_id'] ?? null) === $mediaId) {
                $usages[] = new MediaUsage('Accueil — portrait de l’atelier', '/admin/accueil/atelier');
            }
        }

        return $usages;
    }

    /**
     * Comptes de la liste : les liens directs seulement. Lire les blocs de
     * toutes les pages à chaque affichage de la médiathèque coûterait trop.
     */
    public function countsFor(array $mediaIds): array
    {
        if ($mediaIds === []) {
            return [];
        }

        $comptes = [];
        $marques = implode(', ', array_fill(0, count($mediaIds), '?'));

        foreach (self::LIENS_DIRECTS as $requete) {
            $statement = $this->pdo->prepare(sprintf($requete, $marques));
            $statement->execute($mediaIds);

            /** @var array{id: int|string, nombre: int|string} $ligne */
            foreach ($statement->fetchAll(PDO::FETCH_ASSOC) as $ligne) {
                $comptes[(int) $ligne['id']] = ($comptes[(int) $ligne['id']] ?? 0) + (int) $ligne['nombre'];
            }
        }

        return $comptes;
    }

    /**
     * @param array<string, mixed> $ligne
     */
    private static function usage(string $type, array $ligne, string $role): MediaUsage
    {
        $ecran = ['artwork' => 'oeuvres', 'category' => 'galeries', 'page' => 'pages', 'block' => 'blocs'][$type];

        return new MediaUsage(self::usageLabel($type, $ligne, $role), '/admin/' . $ecran . '/' . (int) $ligne['id']);
    }

    /**
     * @param array<string, mixed> $ligne
     */
    private static function usageLabel(string $type, array $ligne, string $role): string
    {
        $titre = is_string($ligne['title'] ?? null) && trim($ligne['title']) !== '' ? trim($ligne['title']) : null;
        $ref = is_string($ligne['ref'] ?? null) && $ligne['ref'] !== '' ? ' (' . $ligne['ref'] . ')' : '';

        $nom = match ($type) {
            'artwork' => $titre === null ? 'Œuvre sans titre' : 'Œuvre « ' . $titre . ' »',
            'category' => 'Galerie « ' . ($titre ?? 'sans titre') . ' »',
            'page' => 'Page « ' . ($titre ?? 'sans titre') . ' »',
            default => 'Bloc « ' . ($titre ?? 'sans nom') . ' »',
        };

        return $nom . $ref . ' — ' . $role;
    }

    /**
     * @return list<int>
     */
    private function mediaInJson(string $json): array
    {
        $donnees = json_decode($json, true);
        if (!is_array($donnees)) {
            return [];
        }

        // Un document de bibliothèque arrive en [[fr…], [en…]] : on aplatit.
        $liste = array_is_list($donnees) && isset($donnees[0]) && is_array($donnees[0]) && array_is_list($donnees[0])
            ? array_merge(...array_values(array_filter($donnees, 'is_array')))
            : $donnees;

        return $this->blockTypes->mediaIdsIn(Block::listFromArray($liste));
    }
}
