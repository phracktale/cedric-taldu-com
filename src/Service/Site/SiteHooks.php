<?php

declare(strict_types=1);

namespace App\Service\Site;

use App\Service\Media\SiteMediaPanels;
use APress\Core\Contact\ContactListener;
use APress\Core\Contact\MailingList;
use APress\Core\Extension\Hooks;
use APress\Core\Media\MediaPanels;

/**
 * Ce que ce site ajoute au CMS, par les seules accroches du cœur, hors de ses
 * extensions : newsletter et panneaux de la médiathèque.
 *
 * Les services nommés ici sont câblés dans config/services.php.
 */
final class SiteHooks
{
    public static function register(Hooks $hooks): void
    {
        $hooks->contribute(ContactListener::class, NewsletterOptIn::class);
        $hooks->contribute(MailingList::class, NewsletterMailingList::class);
        $hooks->contribute(MediaPanels::class, SiteMediaPanels::class);
        // Case facultative du formulaire de contact (NewsletterOptIn).
        $hooks->shareWithTemplates('contactCases', static fn (): array => ['newsletter' => 'newsletter.consent']);
    }
}
