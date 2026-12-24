<?php

declare(strict_types=1);

namespace APress\Boutique\Service\Fulfillment;

use APress\Boutique\Repository\FulfillmentRepository;
use APress\Core\LoggerInterface;
use APress\Core\LogLevel;
use Throwable;

/**
 * « Actualiser le suivi » (Boutique › Commandes, retours du 2026-09-25) :
 * interroge l'imprimeur pour chaque commande encore chez l'imprimeur, au cas où un
 * webhook se serait perdu. Une commande injoignable n'empêche pas les autres.
 */
final class TrackingRefresh
{
    public function __construct(
        private readonly FulfillmentRepository $fulfillment,
        private readonly Printers $printers,
        private readonly ShipmentRecorder $recorder,
        private readonly LoggerInterface $logger,
    ) {
    }

    /**
     * @return array{checked: int, shipped: int, failed: int}
     */
    public function refresh(): array
    {
        $bilan = ['checked' => 0, 'shipped' => 0, 'failed' => 0];
        $printer = $this->printers->current();

        if ($printer === null) {
            return $bilan;
        }

        foreach ($this->fulfillment->ordersAtPrinter() as $orderId => $reference) {
            $bilan['checked']++;

            try {
                if ($this->recorder->record($orderId, $printer->state($reference))) {
                    $bilan['shipped']++;
                }
            } catch (Throwable $e) {
                $bilan['failed']++;
                $this->logger->log(LogLevel::Warning, 'Suivi de l’imprimeur indisponible', [
                    'order' => $orderId,
                    'exception' => $e::class,
                ]);
            }
        }

        return $bilan;
    }
}
