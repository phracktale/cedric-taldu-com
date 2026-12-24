<?php

declare(strict_types=1);

namespace APress\Boutique\Repository\Admin;

use APress\Boutique\Domain\Order\OrderStatus;
use APress\Core\Money;

/**
 * Ligne de la liste des commandes en back-office. Lecture seule.
 */
final class OrderSummary
{
    public function __construct(
        public readonly int $id,
        public readonly string $reference,
        public readonly OrderStatus $status,
        public readonly string $customerEmail,
        public readonly string $customerName,
        public readonly Money $total,
        public readonly bool $hasAnomaly,
        public readonly string $createdAt,
        // Expédition et suivi (retours du 2026-09-25).
        public readonly ?string $shippedAt = null,
        public readonly ?string $trackingCarrier = null,
        public readonly ?string $trackingNumber = null,
        public readonly ?string $trackingUrl = null,
        public readonly ?string $printerStage = null,
    ) {
    }

    /**
     * État d'expédition lisible pour la liste.
     *
     * @param (callable(string): string)|null $stageLabel étape traduite par l'imprimeur en service
     */
    public function shippingLabel(?callable $stageLabel = null): string
    {
        if ($this->status === OrderStatus::Shipped) {
            return $this->shippedAt === null
                ? 'Expédiée'
                : 'Expédiée le ' . (new \DateTimeImmutable($this->shippedAt))->format('d/m/Y');
        }

        if ($this->status !== OrderStatus::Paid) {
            return '—';
        }

        if ($this->printerStage !== null) {
            return 'Chez l’imprimeur : '
                . ($stageLabel === null ? mb_strtolower($this->printerStage) : $stageLabel($this->printerStage));
        }

        return 'À préparer';
    }
}
