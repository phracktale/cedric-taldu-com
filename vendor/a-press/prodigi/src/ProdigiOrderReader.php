<?php

declare(strict_types=1);

namespace APress\Prodigi;

use APress\Boutique\Service\Fulfillment\PrinterOrderState;

/**
 * Lit une commande Prodigi, reçue d'un webhook ou de GET /orders/{id} : étape
 * de production et première expédition portant un numéro de suivi.
 */
final class ProdigiOrderReader
{
    /**
     * @param array<mixed> $order objet `order` de l'API Prodigi
     */
    public static function state(array $order): PrinterOrderState
    {
        $stage = is_array($order['status'] ?? null) && is_string($order['status']['stage'] ?? null)
            ? $order['status']['stage']
            : 'Unknown';

        foreach (is_array($order['shipments'] ?? null) ? $order['shipments'] : [] as $shipment) {
            if (!is_array($shipment) || !is_array($shipment['tracking'] ?? null)) {
                continue;
            }

            $numero = is_string($shipment['tracking']['number'] ?? null) ? trim($shipment['tracking']['number']) : '';
            if ($numero === '') {
                continue;
            }

            $transporteur = is_array($shipment['carrier'] ?? null) && is_string($shipment['carrier']['name'] ?? null)
                ? $shipment['carrier']['name']
                : 'Transporteur';

            return new PrinterOrderState(
                $stage,
                $transporteur,
                $numero,
                is_string($shipment['tracking']['url'] ?? null) ? $shipment['tracking']['url'] : null,
            );
        }

        return new PrinterOrderState($stage);
    }
}
