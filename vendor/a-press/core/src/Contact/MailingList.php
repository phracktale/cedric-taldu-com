<?php

declare(strict_types=1);

namespace APress\Core\Contact;

use APress\Core\I18n\Locale;

/**
 * Liste de diffusion du site, tenue par une extension ou par le site.
 *
 * Qui recueille un accord (tunnel de commande, espace client) l'inscrit ici sans
 * savoir qui tient la liste ; sans liste, rien n'est proposé au visiteur.
 */
interface MailingList
{
    /** @param string $source où l'accord a été donné : « checkout », « account »… */
    public function subscribe(string $email, Locale $locale, string $source): void;

    public function unsubscribe(string $email): bool;

    public function isSubscribed(string $email): bool;
}
