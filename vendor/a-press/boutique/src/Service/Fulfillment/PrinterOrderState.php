<?php

declare(strict_types=1);

namespace APress\Boutique\Service\Fulfillment;

/**
 * État d'une commande chez l'imprimeur : étape de production et, une fois le
 * colis parti, son suivi.
 *
 * Le lien de suivi n'est retenu qu'en https : il finit dans un href du
 * back-office et de l'e-mail d'expédition.
 */
final class PrinterOrderState
{
    public readonly ?string $trackingUrl;

    public function __construct(
        public readonly string $stage,
        public readonly ?string $carrier = null,
        public readonly ?string $trackingNumber = null,
        ?string $trackingUrl = null,
    ) {
        $this->trackingUrl = preg_match('#^https://[^\s"<>]+$#D', (string) $trackingUrl) === 1 ? $trackingUrl : null;
    }

    public function isShipped(): bool
    {
        return $this->trackingNumber !== null;
    }
}
