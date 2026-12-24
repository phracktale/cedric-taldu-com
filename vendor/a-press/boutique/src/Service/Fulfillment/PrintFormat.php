<?php

declare(strict_types=1);

namespace APress\Boutique\Service\Fulfillment;

/**
 * Format de tirage proposé par l'imprimeur : l'artiste n'en saisit que le prix.
 */
final class PrintFormat
{
    /** Stock d'un tirage : imprimé à la demande, jamais épuisé en pratique. */
    public const STOCK = 999;

    public function __construct(
        /** Référence de l'article chez l'imprimeur. */
        public readonly string $reference,
        /** Code court, pour composer le SKU de la boutique. */
        public readonly string $code,
        public readonly string $size,
        public readonly int $weightGrams,
    ) {
    }

    /** Nom du champ de prix (sans caractère spécial en clé). */
    public function field(): string
    {
        return 'prix_' . (string) preg_replace('/[^A-Za-z0-9]/', '_', $this->reference);
    }

    /**
     * SKU de la boutique, GLOBALEMENT unique : la même référence sert plusieurs
     * œuvres, on la préfixe donc par l'œuvre.
     */
    public function shopSku(int $artworkId): string
    {
        return 'CT' . $artworkId . '-' . $this->code;
    }
}
