<?php

declare(strict_types=1);

namespace App\Service\Content;

use APress\Core\Request;
use App\Domain\Editorial\EventStatus;
use APress\Core\EuroAmount;
use App\Repository\Admin\PageAdminRepository;

/**
 * Exposition d'une actu, lue et vérifiée depuis le formulaire de sa page.
 *
 * @phpstan-import-type EventFields from PageAdminRepository
 */
final class EventForm
{
    /**
     * Champs d'exposition du formulaire (demande du 2026-09-30), complétés le
     * 2026-10-26 pour le balisage Event : adresse en champs séparés, statut,
     * organisateur, entrée (vide = non précisée, 0 = libre).
     *
     * @return EventFields
     */
    public static function fields(Request $request): array
    {
        $entree = trim($request->input('entree_evenement') ?? '');

        return [
            'date' => $request->input('date_evenement'),
            'end' => $request->input('date_fin'),
            'place' => $request->input('lieu_evenement'),
            'street' => $request->input('rue_evenement'),
            'postal_code' => $request->input('code_postal_evenement'),
            'city' => $request->input('ville_evenement'),
            'country' => $request->input('pays_evenement'),
            'status' => $request->input('statut_evenement'),
            'organizer' => $request->input('organisateur_evenement'),
            'organizer_url' => $request->input('site_organisateur_evenement'),
            'price_cents' => $entree === '' ? null : EuroAmount::toCents($entree),
            'url' => $request->input('lien_evenement'),
        ];
    }

    /**
     * Cohérence de l'exposition : fin après le début, lien web seulement — un
     * « javascript: » affiché sur le site public serait une XSS (06-securite §2).
     */
    public static function error(Request $request): ?string
    {
        $debut = trim($request->input('date_evenement') ?? '');
        $fin = trim($request->input('date_fin') ?? '');
        $lien = trim($request->input('lien_evenement') ?? '');

        if ($fin !== '' && $debut === '') {
            return 'Indiquez la date de début de l’exposition avant sa date de fin.';
        }

        // Dates AAAA-MM-JJ : l'ordre alphabétique est l'ordre chronologique.
        if ($fin !== '' && strcmp($fin, $debut) < 0) {
            return 'La date de fin ne peut pas précéder la date de début.';
        }

        if ($lien !== '' && (preg_match('#^https?://[^\s/]+#i', $lien) !== 1 || strlen($lien) > 500)) {
            return 'Le lien doit être une adresse web commençant par http:// ou https://.';
        }

        // Affiché en lien sur le site public, comme le lien de l'exposition.
        $site = trim($request->input('site_organisateur_evenement') ?? '');
        if ($site !== '' && (preg_match('#^https?://[^\s/]+#i', $site) !== 1 || strlen($site) > 500)) {
            return 'Le site de l’organisateur doit être une adresse web commençant par http:// ou https://.';
        }

        $entree = trim($request->input('entree_evenement') ?? '');
        if ($entree !== '' && EuroAmount::toCents($entree) === null) {
            return 'L’entrée s’indique en euros, par exemple 5 ou 5,50 — 0 pour une entrée libre.';
        }

        $statut = trim($request->input('statut_evenement') ?? '');
        if ($statut !== '' && EventStatus::tryFrom($statut) === null) {
            return 'Ce statut d’événement n’existe pas.';
        }

        $pays = trim($request->input('pays_evenement') ?? '');
        if ($pays !== '' && preg_match('/^[A-Za-z]{2}$/D', $pays) !== 1) {
            return 'Le pays s’indique en deux lettres, par exemple FR pour la France.';
        }

        foreach (['rue_evenement' => 200, 'code_postal_evenement' => 16, 'ville_evenement' => 120, 'organisateur_evenement' => 200] as $champ => $max) {
            if (mb_strlen(trim($request->input($champ) ?? '')) > $max) {
                return sprintf('Un champ de l’adresse ou de l’organisateur dépasse %d caractères.', $max);
            }
        }

        return null;
    }
}
