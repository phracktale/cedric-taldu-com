<?php

declare(strict_types=1);

namespace APress\Core\Contact;

use APress\Core\Env;
use APress\Core\Editorial\SiteIdentityProvider;
use Closure;

/**
 * Nom et adresses de l'artiste pour les e-mails et les factures.
 *
 * L'environnement d'abord (ARTIST_*, MAIL_FROM_*), puis les réglages du
 * back-office : Global pour le nom, et ceux d'une extension (l'adresse de facturation). Rien n'est
 * inventé : sans adresse, l'envoi échoue et se journalise, plutôt que d'écrire à
 * un inconnu.
 */
final class SiteContact
{
    /**
     * @param (Closure(): array{name: string, email: string})|null $extra coordonnées réglées ailleurs dans le site
     */
    public function __construct(
        private readonly Env $env,
        private readonly SiteIdentityProvider $site,
        private readonly ?Closure $extra = null,
    ) {
    }

    /** Destinataire des messages et des commandes. */
    public function email(): string
    {
        return $this->variable('ARTIST_EMAIL') ?: $this->extra()['email'] ?: $this->variable('MAIL_FROM_ADDRESS');
    }

    public function name(): string
    {
        return $this->variable('ARTIST_NAME') ?: $this->site->get()->name ?: $this->extra()['name'];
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

    /**
     * @return array{name: string, email: string}
     */
    private function extra(): array
    {
        return $this->extra === null ? ['name' => '', 'email' => ''] : ($this->extra)();
    }

    private function variable(string $name): string
    {
        return trim($this->env->getOptional($name, '') ?? '');
    }
}
