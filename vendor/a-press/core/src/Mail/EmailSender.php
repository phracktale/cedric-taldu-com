<?php

declare(strict_types=1);

namespace APress\Core\Mail;

/**
 * Envoi d'un courriel du site à une personne. L'expéditeur est celui du site :
 * l'appelant ne le choisit pas.
 */
interface EmailSender
{
    /**
     * @throws MailFailed
     */
    public function send(Email $email): void;
}
