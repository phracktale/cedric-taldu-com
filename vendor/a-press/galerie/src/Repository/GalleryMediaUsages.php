<?php

declare(strict_types=1);

namespace APress\Galerie\Repository;

use APress\Core\Media\MediaUsage;
use APress\Core\Media\MediaUsageProvider;
use PDO;

/**
 * Où les galeries se servent des images : œuvres et couvertures. Pages, blocs et
 * accueil relèvent du cœur (EditorialMediaUsages).
 */
final class GalleryMediaUsages implements MediaUsageProvider
{
    private const LIENS_DIRECTS = [
        'SELECT cover_media_id AS id, COUNT(*) AS nombre FROM categories WHERE cover_media_id IN (%s) GROUP BY cover_media_id',
        'SELECT primary_media_id AS id, COUNT(*) AS nombre FROM artworks WHERE primary_media_id IN (%s) GROUP BY primary_media_id',
        'SELECT media_id AS id, COUNT(*) AS nombre FROM artwork_media WHERE media_id IN (%s) GROUP BY media_id',
    ];

    public function __construct(private readonly PDO $pdo)
    {
    }

    /**
     * Chaque usage d'une image, nommé (retour client du 2026-09-29) : l'artiste
     * voit OÙ elle sert, et peut l'y retirer.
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
        ];

        foreach ($requetes as [$type, $role, $sql]) {
            $statement = $this->pdo->prepare($sql);
            $statement->execute(['id' => $mediaId]);
            foreach ($statement->fetchAll(PDO::FETCH_ASSOC) as $ligne) {
                $usages[] = self::usage($type, $ligne, $role);
            }
        }

        return $usages;
    }

    /**
     * Comptes de la liste.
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
        $ecran = $type === 'artwork' ? 'oeuvres' : 'galeries';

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
            default => 'Galerie « ' . ($titre ?? 'sans titre') . ' »',
        };

        return $nom . $ref . ' — ' . $role;
    }
}
