<?php

declare(strict_types=1);

namespace APress\Boutique\Repository;

use APress\Boutique\Domain\Order\Address;
use APress\Boutique\Domain\Order\OrderStatus;
use APress\Boutique\Domain\Order\VatMode;
use APress\Boutique\Domain\Shipping\ShippingMethod;
use APress\Core\I18n\Locale;
use APress\Core\Money;

/**
 * Une commande telle qu'elle existe en base.
 *
 * Lecture seule : les montants sont ceux qui ont ete figes a la creation, et
 * rien ici ne permet de les recalculer (01-modele §7.7).
 */
final class PersistedOrder
{
    /**
     * @param list<PersistedOrderLine> $lines
     */
    public function __construct(
        public readonly int $id,
        public readonly string $reference,
        public readonly OrderStatus $status,
        public readonly Locale $locale,
        public readonly string $customerName,
        public readonly string $customerEmail,
        public readonly ?string $customerPhone,
        public readonly ShippingMethod $shippingMethod,
        public readonly ?Address $shippingAddress,
        public readonly ?Address $billingAddress,
        public readonly Money $subtotal,
        public readonly Money $shipping,
        public readonly Money $vat,
        public readonly Money $total,
        public readonly VatMode $vatMode,
        public readonly string $accessToken,
        public readonly ?string $customerNote,
        public readonly ?string $anomalyNote,
        public readonly ?string $trackingCarrier,
        public readonly ?string $trackingNumber,
        public readonly array $lines,
        // Espace client (revue du 2026-09-24) : dates et référence de transaction.
        public readonly ?\DateTimeImmutable $createdAt = null,
        public readonly ?\DateTimeImmutable $paidAt = null,
        /** Identifiant du paiement chez Stripe (payment intent), pour le client et la facture. */
        public readonly ?string $paymentReference = null,
    ) {
    }

    /** Au moins un tirage de la commande est sans droit de rétractation (2026-10-28). */
    public function hasLineWithoutWithdrawal(): bool
    {
        foreach ($this->lines as $line) {
            if ($line->noWithdrawal) {
                return true;
            }
        }

        return false;
    }

    public function legalMention(): ?string
    {
        return $this->vatMode->legalMention($this->locale);
    }

    public function hasAnomaly(): bool
    {
        return $this->anomalyNote !== null && $this->anomalyNote !== '';
    }
}
