<?php

declare(strict_types=1);

namespace APress\Core\Contact;

use APress\Core\I18n\Locale;
use APress\Core\Request;

/**
 * Accroche : sujets auxquels une extension rattache un message de contact.
 */
interface ContactSubjects
{
    /**
     * Sujet que désigne la requête (adresse du formulaire, ou champ posté), ou
     * null : une désignation inconnue dégrade vers un message général.
     */
    public function fromRequest(Request $request, Locale $locale): ?ContactSubject;

    /** Sujet d'un message reçu, ou null si la référence n'est pas à cette extension ou n'existe plus. */
    public function find(string $ref): ?ContactSubject;

    /** Nature de l'élément (« œuvre »), sans lecture en base ; null si la référence n'est pas à cette extension. */
    public function label(string $ref): ?string;
}
