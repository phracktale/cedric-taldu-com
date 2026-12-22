<?php

declare(strict_types=1);

namespace APress\Core\Mail;

use InvalidArgumentException;

/**
 * Ajoute l'expéditeur du site au message et le confie au serveur.
 */
final class SiteSender implements EmailSender
{
    public function __construct(
        private readonly Mailer $mailer,
        private readonly string $fromAddress,
        private readonly string $fromName,
    ) {
    }

    public function send(Email $email): void
    {
        try {
            $message = new Message(
                $this->fromAddress,
                [$email->to],
                $email->subject,
                $email->text,
                $email->replyTo,
                $email->html,
                $this->fromName,
                $email->toName,
            );
        } catch (InvalidArgumentException $exception) {
            throw new MailFailed('Courriel refusé avant envoi : ' . $exception->getMessage(), 0, $exception);
        }

        $this->mailer->send($message);
    }
}
