<?php

declare(strict_types=1);

namespace APress\Core\Repository;

use APress\Core\Composition\Block;
use APress\Core\Composition\BlockRegistry;
use APress\Core\Media\MediaUsage;
use APress\Core\Media\MediaUsageProvider;
use PDO;

/**
 * Où le site éditorial se sert de ses images : couvertures et blocs des pages,
 * bibliothèque de blocs, modules de l'accueil.
 */
final class EditorialMediaUsages implements MediaUsageProvider
{
    public function __construct(
        private readonly PDO $pdo,
        private readonly BlockRegistry $blockTypes,
    ) {
    }

    /**
     * Chaque usage est nommé : on voit OÙ l'image sert, et on peut l'y retirer.
     *
     * @return list<MediaUsage>
     */
    public function usagesOf(int $mediaId): array
    {
        $usages = [];

        $requetes = [
            ['page', 'couverture', "SELECT p.id, t.title FROM pages p
                LEFT JOIN page_translations t ON t.page_id = p.id AND t.locale = 'fr'
                WHERE p.cover_media_id = :id ORDER BY p.id"],
            ['block', 'illustration', 'SELECT id, name AS title FROM content_blocks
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
     * Rien ici : lire les blocs de toutes les pages à chaque affichage de la
     * médiathèque coûterait trop. La suppression, elle, vérifie usagesOf().
     */
    public function countsFor(array $mediaIds): array
    {
        return [];
    }

    /**
     * @param array<string, mixed> $ligne
     */
    private static function usage(string $type, array $ligne, string $role): MediaUsage
    {
        $ecran = $type === 'page' ? 'pages' : 'blocs';

        return new MediaUsage(self::usageLabel($type, $ligne, $role), '/admin/' . $ecran . '/' . (int) $ligne['id']);
    }

    /**
     * @param array<string, mixed> $ligne
     */
    private static function usageLabel(string $type, array $ligne, string $role): string
    {
        $titre = is_string($ligne['title'] ?? null) && trim($ligne['title']) !== '' ? trim($ligne['title']) : null;
        $nom = $type === 'page' ? 'Page « ' . ($titre ?? 'sans titre') . ' »' : 'Bloc « ' . ($titre ?? 'sans nom') . ' »';

        return $nom . ' — ' . $role;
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
