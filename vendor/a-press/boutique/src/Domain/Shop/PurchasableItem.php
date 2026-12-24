<?php

declare(strict_types=1);

namespace APress\Boutique\Domain\Shop;

use APress\Boutique\Domain\Order\VatCategory;
use APress\Core\Money;

/**
 * Ce que le CATALOGUE dit d'un objet vendable, a cet instant.
 *
 * Construit par le depot a chaque affichage du panier et a chaque etape du
 * tunnel. C'est la seule source de prix, de disponibilite, de poids et de
 * categorie de TVA : rien de tout cela ne transite jamais par le client
 * (03-boutique §8.1).
 *
 * Le libelle et le SKU sont ici parce qu'ils seront FIGES dans order_items
 * (01-modele §5, colonnes INSTANTANE) : une modification ulterieure du
 * catalogue ne doit jamais alterer une commande passee.
 */
final class PurchasableItem
{
    public function __construct(
        public readonly LineKind $kind,
        public readonly int $targetId,
        public readonly string $label,
        public readonly ?string $sku,
        public readonly Money $unitPrice,
        public readonly VatCategory $vatCategory,
        /** Null quand le poids n'est pas renseigne : artworks.weight_grams est facultatif. */
        public readonly ?int $weightGrams,
        /** Publie, actif, et dans un statut achetable. */
        public readonly bool $isSellable,
        /** Null pour un original, qui n'a pas de stock mais un statut. */
        public readonly ?int $stockQty,
        /** Null si l'edition n'est pas limitee (products.kind = 'standard'). */
        public readonly ?int $editionsRemaining,
        /**
         * Circuit logistique de la reproduction ; null pour un original (toujours
         * traité à l'atelier). Détermine le mode d'expédition : impression à la
         * demande (imprimeur) ou atelier (barème au poids).
         */
        public readonly ?ProcessingMode $processingMode = null,
        /**
         * Œuvre hors gabarit (revue du 2026-09-24) : pas d'expédition
         * automatique, livraison organisée sur rendez-vous.
         */
        public readonly bool $isOversized = false,
        /** Port établi sur devis (2026-10-26) : pas de paiement en ligne. */
        public readonly bool $isShippingOnQuote = false,
        /**
         * Pièce unique (2026-10-27) : une œuvre en « pièce originale » se vend à
         * un exemplaire et se réserve pendant le paiement. Une œuvre en
         * quantité ou illimitée, non : elle se compte comme une reproduction.
         */
        public readonly bool $isUniquePiece = true,
        /**
         * Tirage transmis au prestataire et imprimé pour le client, d'une œuvre
         * réglée « sans droit de rétractation » (2026-10-28).
         */
        public readonly bool $noWithdrawal = false,
    ) {
    }

    /**
     * Expédiée par l'atelier mais sans tarif calculable : port sur devis
     * choisi, ou poids absent. L'achat passe alors par un message.
     */
    public function needsShippingQuote(): bool
    {
        return !$this->isPrintOnDemand()
            && !$this->isOversized
            && ($this->isShippingOnQuote || $this->weightGrams === null);
    }

    public function matches(LineKind $kind, int $targetId): bool
    {
        return $this->kind === $kind && $this->targetId === $targetId;
    }

    /**
     * Article imprimé et expédié à la demande par le prestataire.
     *
     * Les originaux et les éditions limitées (rehaussées à l'atelier) sont, eux,
     * expédiés depuis l'atelier : leur port suit le barème au poids.
     */
    /**
     * Édition rehaussée à la main à l'atelier (circuit manuel). Avec les œuvres
     * hors gabarit, ce sont les seuls articles qui ouvrent un choix de livraison
     * (retours du 2026-09-25) ; le reste s'expédie.
     */
    public function isHandFinished(): bool
    {
        return $this->kind === LineKind::Reproduction
            && $this->processingMode === ProcessingMode::ArtistManual;
    }

    public function isPrintOnDemand(): bool
    {
        return $this->kind === LineKind::Reproduction
            && $this->processingMode === ProcessingMode::PrintOnDemand;
    }
}
