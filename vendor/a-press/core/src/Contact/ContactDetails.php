<?php

declare(strict_types=1);

namespace APress\Core\Contact;

/**
 * Coordonnées de l'artiste réglées dans une extension (l'adresse de facturation
 * d'une boutique), employées à défaut de celles de l'environnement.
 */
interface ContactDetails
{
    /**
     * @return array{name: string, email: string} chaînes vides si non réglées
     */
    public function contactDetails(): array;
}
