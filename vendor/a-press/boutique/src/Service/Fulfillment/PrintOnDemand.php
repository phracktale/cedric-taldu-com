<?php

declare(strict_types=1);

namespace APress\Boutique\Service\Fulfillment;

use APress\Boutique\Domain\Shop\ValuedLine;
use APress\Boutique\Repository\PersistedOrder;
use APress\Core\Money;
use DateTimeImmutable;

/**
 * Impression à la demande : ce que la boutique attend d'un imprimeur.
 *
 * L'extension d'un prestataire y répond par `Hooks::contribute()`. Sans elle, la
 * boutique vend les originaux et les éditions de l'atelier, et retire de la
 * vente les tirages que plus personne n'imprime (voir Printers).
 */
interface PrintOnDemand
{
    /** Nom du prestataire, affiché en back-office. */
    public function name(): string;

    /**
     * Formats proposés à l'artiste, qui n'en fixe que le prix.
     *
     * @return list<PrintFormat>
     */
    public function formats(): array;

    /**
     * Cadrages acceptés, le premier par défaut.
     *
     * @return non-empty-array<string, string> valeur transmise → libellé
     */
    public function sizings(): array;

    /**
     * Port des tirages. Ne lève jamais : le prestataire a son propre repli.
     *
     * @param list<ValuedLine> $lines tirages à la demande du panier valorisé
     * @param bool             $live  vrai au paiement (devis réel), faux à
     *                                l'affichage (aucun appel réseau)
     */
    public function shipping(array $lines, string $countryCode, bool $live): Money;

    /**
     * Transmet les tirages d'une commande payée. Ne lève jamais et ne transmet
     * pas deux fois : l'encaissement ne dépend pas de l'imprimeur.
     */
    public function submit(PersistedOrder $order, DateTimeImmutable $now): void;

    /**
     * État d'une commande déjà transmise, lu chez l'imprimeur.
     *
     * @throws \RuntimeException si l'imprimeur est injoignable
     */
    public function state(string $reference): PrinterOrderState;

    /** Étape de production, en français, pour la liste des commandes. */
    public function stageLabel(string $stage): string;
}
