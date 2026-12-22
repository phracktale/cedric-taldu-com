<?php

declare(strict_types=1);

namespace Tests\Integration;

use APress\Core\Contact\ContactMessage;
use APress\Core\Contact\ContactSubject;
use APress\Core\Contact\MessageStatus;
use APress\Core\I18n\Locale;
use APress\Core\I18n\UrlGenerator;
use APress\Core\Theme\TemplatePaths;
use APress\Core\View\View;
use APress\Core\Mail\ArrayMailer;
use APress\Core\Contact\ContactMailer;
use PHPUnit\Framework\TestCase;

/**
 * Notification à l'artiste d'un nouveau message de contact (04-back-office §10).
 *
 * Un seul destinataire : l'artiste, toujours en français. Le `replyTo` pointe
 * vers le visiteur, pour qu'un simple « Répondre » écrive à la bonne personne
 * sans passer par le site. Rendu par un GABARIT, sous la surveillance
 * d'EscapingTest.
 */
final class ContactMailerTest extends TestCase
{
    private ArrayMailer $mailer;
    private ContactMailer $contactMailer;

    protected function setUp(): void
    {
        $racine = dirname(__DIR__, 2);

        $this->mailer = new ArrayMailer();
        $this->contactMailer = new ContactMailer(
            new View(
                new TemplatePaths([$racine . '/templates', $racine . '/vendor/a-press/core/templates']),
                self::url($racine),
                \Tests\Support\Lang::translator(),
            ),
            $this->mailer,
            'artiste@example.test',
            'Cédric Taldu',
        );
    }

    private function message(?string $contextRef = null): ContactMessage
    {
        return new ContactMessage(
            id: 12,
            contextRef: $contextRef,
            senderName: 'Camille Dupont',
            senderEmail: 'camille@example.com',
            subject: 'Question sur une œuvre',
            body: "Bonjour,\nCette œuvre est-elle encore disponible ?",
            locale: Locale::Fr,
            status: MessageStatus::New,
            spamScore: 0,
            ipHash: null,
            userAgent: null,
            createdAt: null,
        );
    }

    public function test_l_artiste_recoit_le_message_avec_les_coordonnees_du_visiteur(): void
    {
        $this->contactMailer->notify($this->message(), null, 'https://example.test/admin/messages/12');

        $email = $this->mailer->lastTo('artiste@example.test');

        $this->assertNotNull($email);
        $this->assertStringContainsString('Camille Dupont', $email->html);
        $this->assertStringContainsString('camille@example.com', $email->html);
        $this->assertStringContainsString('encore disponible', $email->html);
        // Répondre écrit au visiteur, pas à soi-même.
        $this->assertSame('camille@example.com', $email->replyTo);
    }

    public function test_une_question_sur_une_oeuvre_nomme_l_oeuvre(): void
    {
        $sujet = new ContactSubject('artwork:7', 'Articulation', 'Question', 'Nouveau message — question sur une œuvre');

        $this->contactMailer->notify($this->message('artwork:7'), $sujet, 'https://example.test/admin/messages/12');

        $email = $this->mailer->lastTo('artiste@example.test');

        $this->assertNotNull($email);
        $this->assertStringContainsString('Articulation', $email->html);
        $this->assertSame('Nouveau message — question sur une œuvre', $email->subject);
    }

    public function test_le_sujet_de_l_e_mail_est_fixe_cote_serveur(): void
    {
        // Le visiteur ne choisit pas le sujet de l'e-mail : il est composé par
        // le serveur (06-securite §6.6). Le texte du visiteur reste dans le corps.
        $this->contactMailer->notify($this->message(), null, 'https://example.test/admin/messages/12');

        $email = $this->mailer->lastTo('artiste@example.test');

        $this->assertNotNull($email);
        $this->assertStringContainsString('message', mb_strtolower($email->subject));
    }

    private static function url(string $racine): UrlGenerator
    {
        /** @var list<\APress\Core\Route> $routes */
        $routes = \Tests\Support\Routes::all();

        return new UrlGenerator(
            new \APress\Core\Router($routes),
            \APress\Core\Config::fromEnv(\APress\Core\Env::fromArray([
                'APP_ENV' => 'preprod',
                'APP_DEBUG' => '0',
                'APP_URL' => 'https://example.test',
                'APP_BASE_PATH' => '',
                'APP_DEFAULT_LOCALE' => 'fr',
                'APP_LOCALES' => 'fr,en',
                'TRUSTED_PROXIES' => '',
                'SECURITY_PEPPER' => str_repeat('a', 64),
            ])),
            '',
            $racine . '/public',
        );
    }
}
