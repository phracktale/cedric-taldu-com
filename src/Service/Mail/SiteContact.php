<?php

declare(strict_types=1);

namespace App\Service\Mail;

use APress\Core\Env;
use App\Domain\Order\SellerIdentity;
use APress\Core\Repository\SettingRepository;
use App\Service\View\SiteIdentityProvider;

/**
 * Nom et adresses de l'artiste pour les e-mails et les factures.
 *
 * L'environnement d'abord (ARTIST_*, MAIL_FROM_*), puis les réglages du
 * back-office : Facturation pour l'adresse, Global pour le nom. Rien n'est
 * inventé : sans adresse, l'envoi échoue et se journalise, plutôt que d'écrire à
 * un inconnu.
 */
final class SiteContact
{
    public function __construct(
        private readonly Env $env,
        private readonly SettingRepository $settings,
        private readonly SiteIdentityProvider $site,
    ) {
    }

    /** Destinataire des messages et des commandes. */
    public function email(): string
    {
        return $this->variable('ARTIST_EMAIL') ?: $this->seller()->email ?: $this->variable('MAIL_FROM_ADDRESS');
    }

    public function name(): string
    {
        return $this->variable('ARTIST_NAME') ?: $this->site->get()->name ?: $this->seller()->name;
    }

    /** Expéditeur : une boîte que le serveur d'envoi autorise (09-environnements §9). */
    public function senderAddress(): string
    {
        return $this->variable('MAIL_FROM_ADDRESS') ?: $this->email();
    }

    public function senderName(): string
    {
        return $this->variable('MAIL_FROM_NAME') ?: $this->name();
    }

    private function seller(): SellerIdentity
    {
        return SellerIdentity::fromSetting($this->settings->json(SellerIdentity::SETTING));
    }

    private function variable(string $name): string
    {
        return trim($this->env->getOptional($name, '') ?? '');
    }
}
