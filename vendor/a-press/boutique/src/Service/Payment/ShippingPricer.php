<?php

declare(strict_types=1);

namespace APress\Boutique\Service\Payment;

use APress\Boutique\Domain\Shipping\ShippingMethod;
use APress\Boutique\Domain\Shipping\ShippingQuote;
use APress\Boutique\Domain\Shop\ValuedLine;
use APress\Boutique\Repository\ShippingRepository;
use APress\Boutique\Service\Fulfillment\PrintOnDemand;
use APress\Core\Money;

/**
 * Frais de port d'un panier, éventuellement mixte (03-boutique §4, impression à la demande).
 *
 * Deux circuits d'expédition coexistent :
 *   - les ORIGINAUX partent de l'atelier → barème au poids (ShippingCalculator) ;
 *   - les REPRODUCTIONS partent de chez l'imprimeur → son devis (PrintOnDemand).
 *
 * Le port total est la SOMME des deux. Une pièce sur devis (zone/poids hors
 * barème) met tout le panier en « sur devis » : on ne compose pas un total qu'on
 * ne connaît pas. La remise en main propre est refusée dès qu'une reproduction
 * est présente — l'imprimeur l'expédie, elle ne peut pas être retirée à l'atelier.
 *
 * Le calcul est fait côté serveur, exclusivement (03-boutique §8.1).
 */
final class ShippingPricer
{
    public function __construct(
        private readonly ShippingRepository $shipping,
        private readonly ?PrintOnDemand $printer,
    ) {
    }

    /**
     * @param list<ValuedLine> $lines lignes du panier valorisé
     * @param bool             $live  true au paiement (devis réel de l'imprimeur), false
     *                                à l'affichage (forfait, aucun appel réseau)
     */
    public function price(
        array $lines,
        ShippingMethod $method,
        string $countryCode,
        Money $subtotal,
        bool $live,
    ): ShippingQuote {
        // Deux circuits d'expédition, selon le TRAITEMENT de chaque ligne :
        //   - atelier : originaux ET éditions limitées (rehaussées à l'atelier),
        //     expédiés par l'artiste → barème au poids ;
        //   - imprimeur : tirages Fine Art à la demande → devis prestataire.
        $studio = array_values(array_filter(
            $lines,
            static fn (ValuedLine $line): bool => !$line->item->isPrintOnDemand(),
        ));
        $printOnDemand = array_values(array_filter(
            $lines,
            static fn (ValuedLine $line): bool => $line->item->isPrintOnDemand(),
        ));

        // Hors gabarit (revue du 2026-09-24) : une œuvre hors gabarit n'est NI
        // expédiée NI remise automatiquement ; la livraison se fixe sur rendez-vous.
        // Réciproquement, le rendez-vous est réservé aux paniers hors gabarit.
        $oversized = array_filter($lines, static fn (ValuedLine $line): bool => $line->item->isOversized) !== [];

        if ($oversized !== ($method === ShippingMethod::Appointment)) {
            return ShippingQuote::onRequest(null);
        }

        if ($method === ShippingMethod::Appointment) {
            return ShippingQuote::free(null);
        }

        // Retours du 2026-09-25 : la remise en main propre n'est offerte que si le
        // panier contient une édition rehaussée à l'atelier.
        if (
            $method === ShippingMethod::Pickup
            && array_filter($lines, static fn (ValuedLine $line): bool => $line->item->isHandFinished()) === []
        ) {
            return ShippingQuote::onRequest(null);
        }

        if ($method === ShippingMethod::Pickup) {
            // Un tirage à la demande ne se retire pas : le prestataire l'expédie.
            // Un original ou une édition limitée (à l'atelier), si.
            if ($printOnDemand !== []) {
                return ShippingQuote::onRequest(null);
            }

            return ShippingQuote::free(null);
        }

        // Part atelier : barème au poids des lignes expédiées de l'atelier. Le
        // franco reste apprécié sur le sous-total complet, comme aujourd'hui.
        $artist = Money::zero();

        // Port sur devis choisi pour une œuvre (2026-10-26) : aucun barème ne
        // s'applique, la commande passe par un message.
        if (array_filter($studio, static fn (ValuedLine $line): bool => $line->item->isShippingOnQuote) !== []) {
            return ShippingQuote::onRequest(null);
        }

        if ($studio !== []) {
            $quote = $this->shipping->calculator()->quote(
                ShippingMethod::Shipping,
                $countryCode,
                self::weightOf($studio),
                $subtotal,
            );

            if ($quote->price === null) {
                return ShippingQuote::onRequest($quote->zone);
            }

            $artist = $quote->price;
        }

        // Part imprimeur : devis (ou forfait) des tirages à la demande. Sans
        // imprimeur ils ne sont plus en vente ; un port inconnu ne se devine pas.
        if ($printOnDemand === []) {
            return ShippingQuote::priced($artist, null);
        }

        if ($this->printer === null) {
            return ShippingQuote::onRequest(null);
        }

        return ShippingQuote::priced(
            $artist->plus($this->printer->shipping($printOnDemand, $countryCode, $live)),
            null,
        );
    }

    /**
     * Poids cumulé de lignes, ou null dès qu'une ligne n'a pas de poids déclaré.
     *
     * @param list<ValuedLine> $lines
     */
    private static function weightOf(array $lines): ?int
    {
        $total = 0;

        foreach ($lines as $line) {
            $weight = $line->weightGrams();

            if ($weight === null) {
                return null;
            }

            $total += $weight;
        }

        return $total;
    }
}
