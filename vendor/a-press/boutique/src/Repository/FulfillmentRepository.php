<?php

declare(strict_types=1);

namespace APress\Boutique\Repository;

use DateTimeImmutable;
use PDO;

/**
 * Lectures et écritures liées à l'impression à la demande.
 *
 * Regroupe ici, hors des contrôleurs (SqlLocationTest), les requêtes propres à
 * l'impression à la demande : localisation du fichier d'impression d'une œuvre,
 * correspondance variante → référence d'impression, et suivi de la commande chez
 * l'imprimeur. Leurs colonnes gardent leur nom d'origine, mais servent à
 * tout imprimeur : la boutique ne sait pas lequel la sert.
 */
final class FulfillmentRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    /**
     * Fichier d'impression d'une œuvre, ou null s'il n'y en a aucun.
     *
     * Depuis le 2026-09-30, une seule image HD sert à tout : c'est l'original
     * de l'image principale, gardé intact par la Médiathèque. Un fichier
     * d'impression déposé avant cette date reste prioritaire tant qu'il existe.
     * Les deux chemins sont relatifs à storage/.
     *
     * @return array{path: string, mime: string}|null
     */
    public function printAssetOf(int $artworkId): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT COALESCE(a.print_asset_path, m.storage_path) AS path,
                    CASE WHEN a.print_asset_path IS NULL THEN m.mime ELSE a.print_asset_mime END AS mime
               FROM artworks a
               LEFT JOIN media m ON m.id = a.primary_media_id
              WHERE a.id = :id'
        );
        $statement->execute(['id' => $artworkId]);

        /** @var array<string, mixed>|false $row */
        $row = $statement->fetch();

        if ($row === false || $row['path'] === null) {
            return null;
        }

        return [
            'path' => (string) $row['path'],
            'mime' => $row['mime'] === null
                ? 'application/octet-stream'
                : (string) $row['mime'],
        ];
    }

    /**
     * Lignes REPRODUCTION d'une commande, prêtes pour l'imprimeur.
     *
     * Jointe jusqu'à l'œuvre pour ramener la référence d'impression, le cadrage, la
     * quantité, l'identifiant d'œuvre (pour l'URL du fichier) et le chemin du
     * fichier d'impression (à défaut, l'original de l'image principale — voir
     * printAssetOf). Une variante supprimée depuis (variant_id NULL) sort
     * de la jointure : la ligne n'est alors pas soumissible, et c'est visible.
     *
     * @return list<array{sku: string, sizing: string, copies: int, artworkId: int, printAssetPath: string|null, processingMode: string}>
     */
    public function reproductionLinesFor(int $orderId): array
    {
        $statement = $this->pdo->prepare(
            'SELECT oi.qty, pv.prodigi_sku, pv.prodigi_sizing, p.artwork_id, p.processing_mode,
                    COALESCE(a.print_asset_path, m.storage_path) AS print_asset_path
               FROM order_items oi
               JOIN product_variants pv ON pv.id = oi.variant_id
               JOIN products p ON p.id = pv.product_id
               JOIN artworks a ON a.id = p.artwork_id
               LEFT JOIN media m ON m.id = a.primary_media_id
              WHERE oi.order_id = :id AND oi.kind = :kind'
        );
        $statement->execute(['id' => $orderId, 'kind' => 'reproduction']);

        $lines = [];

        /** @var array<string, mixed> $row */
        foreach ($statement->fetchAll() as $row) {
            $lines[] = [
                'sku' => $row['prodigi_sku'] === null ? '' : (string) $row['prodigi_sku'],
                'sizing' => (string) $row['prodigi_sizing'],
                'copies' => (int) $row['qty'],
                'artworkId' => (int) $row['artwork_id'],
                'printAssetPath' => $row['print_asset_path'] === null ? null : (string) $row['print_asset_path'],
                'processingMode' => (string) $row['processing_mode'],
            ];
        }

        return $lines;
    }

    /**
     * Référence d'impression et cadrage des variantes données, pour un devis avant commande.
     *
     * Les variantes sans référence sont omises du résultat : l'imprimeur en
     * déduit qu'il ne peut pas les chiffrer et retombe sur son forfait.
     *
     * @param  list<int> $variantIds
     * @return array<int, array{sku: string, sizing: string}>
     */
    public function printReferences(array $variantIds): array
    {
        if ($variantIds === []) {
            return [];
        }

        $placeholders = [];
        $parameters = [];

        foreach (array_values($variantIds) as $index => $id) {
            $key = 'v' . $index;
            $placeholders[] = ':' . $key;
            $parameters[$key] = $id;
        }

        $statement = $this->pdo->prepare(
            'SELECT id, prodigi_sku, prodigi_sizing FROM product_variants WHERE id IN ('
            . implode(', ', $placeholders) . ')'
        );
        $statement->execute($parameters);

        $map = [];

        /** @var array<string, mixed> $row */
        foreach ($statement->fetchAll() as $row) {
            if ($row['prodigi_sku'] === null || (string) $row['prodigi_sku'] === '') {
                continue;
            }

            $map[(int) $row['id']] = [
                'sku' => (string) $row['prodigi_sku'],
                'sizing' => (string) $row['prodigi_sizing'],
            ];
        }

        return $map;
    }

    public function alreadySubmitted(int $orderId): bool
    {
        $statement = $this->pdo->prepare('SELECT prodigi_order_id FROM orders WHERE id = :id');
        $statement->execute(['id' => $orderId]);

        $value = $statement->fetchColumn();

        return $value !== false && $value !== null;
    }

    public function markSubmitted(int $orderId, string $reference, string $stage, DateTimeImmutable $now): void
    {
        $statement = $this->pdo->prepare(
            'UPDATE orders
                SET prodigi_order_id = :pid, prodigi_status = :stage, prodigi_submitted_at = :now
              WHERE id = :id'
        );
        $statement->execute([
            'pid' => $reference,
            'stage' => $stage,
            'now' => $now->format('Y-m-d H:i:s'),
            'id' => $orderId,
        ]);
    }

    /**
     * Retrouve la commande locale à partir de l'identifiant donné par l'imprimeur (callback).
     */
    public function orderIdByPrinterReference(string $reference): ?int
    {
        $statement = $this->pdo->prepare('SELECT id FROM orders WHERE prodigi_order_id = :pid LIMIT 1');
        $statement->execute(['pid' => $reference]);

        $value = $statement->fetchColumn();

        return $value === false ? null : (int) $value;
    }

    /**
     * Commandes transmises à l'imprimeur et pas encore expédiées (payées) : celles
     * dont le suivi peut encore arriver.
     *
     * @return array<int, string> identifiant de commande → identifiant donné par l'imprimeur
     */
    public function ordersAtPrinter(): array
    {
        $statement = $this->pdo->prepare(
            'SELECT id, prodigi_order_id FROM orders
              WHERE prodigi_order_id IS NOT NULL AND status = :paid
              ORDER BY id'
        );
        $statement->execute(['paid' => 'paid']);

        $commandes = [];
        foreach ($statement->fetchAll(PDO::FETCH_ASSOC) as $ligne) {
            $commandes[(int) $ligne['id']] = (string) $ligne['prodigi_order_id'];
        }

        return $commandes;
    }

    public function updatePrinterStatus(int $orderId, string $status): void
    {
        $statement = $this->pdo->prepare('UPDATE orders SET prodigi_status = :status WHERE id = :id');
        $statement->execute(['status' => $status, 'id' => $orderId]);
    }

    /**
     * État de fulfillment d'une commande, pour l'affichage back-office.
     *
     * @return array{reference: string|null, status: string|null, submittedAt: string|null}
     */
    public function statusOf(int $orderId): array
    {
        $statement = $this->pdo->prepare(
            'SELECT prodigi_order_id, prodigi_status, prodigi_submitted_at FROM orders WHERE id = :id'
        );
        $statement->execute(['id' => $orderId]);

        /** @var array<string, mixed>|false $row */
        $row = $statement->fetch();

        if ($row === false) {
            return ['reference' => null, 'status' => null, 'submittedAt' => null];
        }

        return [
            'reference' => $row['prodigi_order_id'] === null ? null : (string) $row['prodigi_order_id'],
            'status' => $row['prodigi_status'] === null ? null : (string) $row['prodigi_status'],
            'submittedAt' => $row['prodigi_submitted_at'] === null ? null : (string) $row['prodigi_submitted_at'],
        ];
    }

    /**
     * Une commande a-t-elle au moins une ligne reproduction ? (afficher ou non le
     * bloc d'impression en back-office).
     */
    public function hasReproductions(int $orderId): bool
    {
        $statement = $this->pdo->prepare(
            "SELECT 1 FROM order_items WHERE order_id = :id AND kind = 'reproduction' LIMIT 1"
        );
        $statement->execute(['id' => $orderId]);

        return $statement->fetchColumn() !== false;
    }
}
