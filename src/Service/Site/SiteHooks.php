<?php

declare(strict_types=1);

namespace App\Service\Site;

use APress\Core\Contact\ContactListener;
use APress\Core\Container;
use APress\Core\Extension\Hooks;
use APress\Core\Media\MediaPanels;
use APress\Core\Repository\SettingRepository;
use App\Domain\Editorial\TermsPdf;
use App\Service\Media\SiteMediaPanels;

/**
 * Ce que ce site ajoute au CMS, par les seules accroches du cœur, hors de ses
 * extensions : newsletter, conditions de vente en PDF, panneaux de la médiathèque.
 *
 * Les services nommés ici sont câblés dans config/services.php.
 */
final class SiteHooks
{
    public static function register(Hooks $hooks): void
    {
        $hooks->contribute(ContactListener::class, NewsletterOptIn::class);
        $hooks->contribute(MediaPanels::class, SiteMediaPanels::class);
        $hooks->addSettingTitle('print.settings', 'Formats d’impression');
        $hooks->addSettingTitle('shipping', 'Livraisons');

        $hooks->shareWithTemplates('termsPdf', static fn (Container $c): TermsPdf => TermsPdf::fromStored(self::setting($c, TermsPdf::SETTING)));
        // Boutique active (extension A-Press, lot 3) : sans elle, aucun lien vers le
        // panier ou l'espace client, aucun formulaire d'achat.
        $hooks->shareWithTemplates('boutique', static fn (): bool => $hooks->isBooted('boutique'));
        // Case facultative du formulaire de contact (NewsletterOptIn).
        $hooks->shareWithTemplates('contactCases', static fn (): array => ['newsletter' => 'newsletter.consent']);
    }

    /**
     * @return array<string, mixed>
     */
    private static function setting(Container $c, string $key): array
    {
        $settings = $c->get(SettingRepository::class);
        assert($settings instanceof SettingRepository);

        return $settings->json($key);
    }
}
