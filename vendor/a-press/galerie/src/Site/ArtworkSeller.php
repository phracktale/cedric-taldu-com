<?php

declare(strict_types=1);

namespace APress\Galerie\Site;

use APress\Core\I18n\Locale;
use APress\Galerie\Domain\Artwork;

/**
 * Accroche de l'extension qui vend les œuvres (la boutique).
 *
 * La galerie affiche un prix et une disponibilité ; elle ne sait pas vendre.
 * Dès qu'un vendeur répond à cette accroche, le formulaire d'une œuvre demande
 * aussi ce que la vente exige : TVA, poids, port. Sans lui, ces champs sont
 * masqués et leurs valeurs gardées telles quelles.
 */
interface ArtworkSeller
{
    /**
     * @param  bool $preview aperçu d'un brouillon : rien n'y est encore en vente
     * @return array<string, mixed> données ajoutées à la fiche publique. Deux clefs
     *         facultatives nomment un partiel affiché par la fiche neutre, qui reçoit
     *         les données de la page : « encartAchat », sous le prix de l'œuvre, et
     *         « encartOffres », sous ce bloc (tirages)
     */
    public function page(Artwork $artwork, Locale $locale, bool $preview): array;

    /**
     * Encarts du formulaire d'une œuvre : « vente » suit le bloc Commerce,
     * « image » ferme le bloc Média. Chaque gabarit reçoit aussi les données du
     * formulaire (oeuvre, saisie, basePath).
     *
     * @param  array<string, mixed>|null $artwork null : œuvre en cours de création
     * @return array<'vente'|'image', array{template: string, data: array<string, mixed>}>
     */
    public function formPanels(?array $artwork): array;
}
