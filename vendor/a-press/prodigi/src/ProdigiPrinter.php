<?php

declare(strict_types=1);

namespace APress\Prodigi;

use APress\Boutique\Repository\PersistedOrder;
use APress\Boutique\Service\Fulfillment\PrinterOrderState;
use APress\Boutique\Service\Fulfillment\PrintOnDemand;
use APress\Core\Money;
use DateTimeImmutable;

/**
 * Prodigi, vu par la boutique.
 */
final class ProdigiPrinter implements PrintOnDemand
{
    public function __construct(
        private readonly ProdigiClientInterface $client,
        private readonly ProdigiShipping $shipping,
        private readonly ProdigiSubmission $submission,
    ) {
    }

    public function name(): string
    {
        return 'Prodigi';
    }

    public function formats(): array
    {
        return ProdigiCatalog::formats();
    }

    public function sizings(): array
    {
        return ProdigiCatalog::SIZINGS;
    }

    public function shipping(array $lines, string $countryCode, bool $live): Money
    {
        return $this->shipping->quoteFor($lines, $countryCode, $live);
    }

    public function submit(PersistedOrder $order, DateTimeImmutable $now): void
    {
        $this->submission->submit($order, $now);
    }

    public function state(string $reference): PrinterOrderState
    {
        return $this->client->order($reference);
    }

    public function stageLabel(string $stage): string
    {
        return match ($stage) {
            'InProgress' => 'en production',
            'Complete' => 'terminée',
            'Cancelled' => 'annulée',
            'OnHold' => 'en attente',
            default => mb_strtolower($stage),
        };
    }
}
