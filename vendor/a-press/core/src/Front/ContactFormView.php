<?php

declare(strict_types=1);

namespace APress\Core\Front;

use APress\Core\I18n\Locale;
use APress\Core\I18n\UrlGenerator;
use APress\Core\Spam\FormTimestamp;

/**
 * Ce que le formulaire de contact demande pour s'afficher, sur la page contact
 * comme sur toute page qui en porte la section. L'envoi va toujours à la même
 * adresse. L'horodatage signé interdit de rendre ces pages en statique.
 */
final class ContactFormView
{
    /** Champ appât : rempli par un robot, invisible pour un humain (06-securite §6.1). */
    public const HONEYPOT = 'site_web';

    /** Champ caché portant l'horodatage signé (06-securite §6.2). */
    public const TIMESTAMP = 'ts';

    public function __construct(
        private readonly UrlGenerator $url,
        private readonly FormTimestamp $timestamp,
        private readonly Chrome $chrome,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function data(Locale $locale): array
    {
        return [
            'contactPage' => $this->chrome->contactPage(),
            'submitUrl' => $this->url->route('contact.submit', ['locale' => $locale->value]),
            'honeypot' => self::HONEYPOT,
            'timestampField' => self::TIMESTAMP,
            'timestamp' => $this->timestamp->issue(),
        ];
    }
}
