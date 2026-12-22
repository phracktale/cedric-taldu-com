<?php

declare(strict_types=1);

namespace APress\Core\Http\Controller\Front;

use APress\Core\ClockInterface;
use APress\Core\Exception\NotFoundException;
use APress\Core\Exception\ValidationFailed;
use APress\Core\LoggerInterface;
use APress\Core\LogLevel;
use APress\Core\RedirectResponse;
use APress\Core\Request;
use APress\Core\Response;
use APress\Core\Rule;
use APress\Core\Validator;
use APress\Core\Contact\ContactListener;
use APress\Core\Contact\ContactMessage;
use APress\Core\Contact\ContactSubject;
use APress\Core\Contact\ContactSubjects;
use APress\Core\Contact\MessageStatus;
use APress\Core\Editorial\Page;
use APress\Core\I18n\Locale;
use APress\Core\Repository\ContactMessageRepository;
use APress\Core\Repository\PageRepository;
use APress\Core\I18n\UrlGenerator;
use APress\Core\Contact\ContactMailer;
use APress\Core\Spam\SpamGuard;
use APress\Core\Spam\SpamSignals;
use APress\Core\Front\ContactFormView;
use APress\Core\Front\PageView;

/**
 * Formulaire de contact, général ou rattaché à un sujet qu'une extension
 * reconnaît dans l'adresse (`?oeuvre={slug}`) : le formulaire l'affiche, le
 * message le garde. Tout passe par le {@see SpamGuard} — honeypot, horodatage
 * signé, débit, heuristiques — avant le moindre enregistrement.
 *
 * Le SUJET de l'e-mail est composé côté serveur (06-securite §6.6) ; le texte
 * du visiteur ne vit que dans le corps. L'adresse IP n'est stockée que hachée
 * (06-securite §9).
 */
final class ContactController
{
    private const MESSAGE_MAX = 3000;

    /**
     * @param iterable<ContactSubjects> $subjects  sujets que les extensions proposent
     * @param iterable<ContactListener> $listeners suites qu'elles donnent à un message accepté
     */
    public function __construct(
        private readonly PageView $view,
        private readonly PageRepository $pages,
        private readonly ContactMessageRepository $messages,
        private readonly SpamGuard $spamGuard,
        private readonly ContactMailer $mailer,
        private readonly Validator $validator,
        private readonly UrlGenerator $url,
        private readonly LoggerInterface $logger,
        private readonly ClockInterface $clock,
        private readonly string $pepper,
        private readonly iterable $subjects = [],
        private readonly iterable $listeners = [],
    ) {
    }

    public function form(Request $request): Response
    {
        $locale = self::locale($request);
        $about = $this->subject($request, $locale);

        // Le sélecteur de langue préserve le sujet, dans l'adresse de chaque langue.
        return $this->view->response($request, 'front/contact', $this->page(), [
            'localeSwitch' => $this->url->localeAlternates('contact.form', $about->parameters ?? []),
            ...self::aboutData($about, $locale),
            'sent' => $request->query('envoye') === '1',
        ]);
    }

    public function submit(Request $request): Response
    {
        $locale = self::locale($request);

        $verdict = $this->spamGuard->evaluate(new SpamSignals(
            honeypot: $request->input(ContactFormView::HONEYPOT) ?? '',
            timestamp: $request->input(ContactFormView::TIMESTAMP) ?? '',
            clientIp: $request->clientIp,
            message: $request->input('message') ?? '',
            locale: $locale,
        ));

        // Rejet silencieux (honeypot, horodatage, débit) : on répond comme un
        // succès, sans rien enregistrer ni notifier. Le robot n'apprend rien.
        if ($verdict->isRejected()) {
            $this->logger->log(LogLevel::Warning, 'Message de contact rejeté', ['motif' => $verdict->reason]);

            return $this->confirmed($locale);
        }

        // Le sujet éventuel est résolu hors validation : une désignation inconnue ou
        // trafiquée dégrade vers un message général, il ne bloque pas l'envoi.
        $about = $this->subject($request, $locale);

        try {
            $clean = $this->validator->validate(
                [
                    'nom' => $request->input('nom') ?? '',
                    'email' => $request->input('email') ?? '',
                    'message' => $request->input('message') ?? '',
                ],
                [
                    'nom' => Rule::text(160),
                    'email' => Rule::email(),
                    'message' => Rule::multiline(self::MESSAGE_MAX),
                ],
            );
        } catch (ValidationFailed $failure) {
            return $this->rejectForm($request, $locale, $about, $failure);
        }

        // Consentement RGPD explicite (revue du 2026-09-24) : sans la case, le
        // message n'est pas conservé.
        if ($request->input('rgpd') === null) {
            return $this->rejectForm($request, $locale, $about, new ValidationFailed([
                'rgpd' => $locale === Locale::Fr
                    ? 'Cochez la case pour nous permettre de traiter votre message.'
                    : 'Please tick the box so that we can process your message.',
            ]));
        }

        $subject = $about->subject ?? 'Message de contact';

        $message = new ContactMessage(
            id: null,
            contextRef: $about?->ref,
            senderName: (string) $clean['nom'],
            senderEmail: (string) $clean['email'],
            subject: mb_substr($subject, 0, 220),
            body: (string) $clean['message'],
            locale: $locale,
            status: MessageStatus::from($verdict->status()),
            spamScore: $verdict->score,
            ipHash: hash('sha256', $request->clientIp . "\0" . $this->pepper),
            userAgent: self::userAgent($request),
            createdAt: null,
        );

        $now = $this->clock->now();
        $id = $this->messages->store($message, $now, $now);

        // Un message signalé (indésirable) est conservé pour consultation, mais
        // ne dérange pas l'artiste. Seul un message accepté le notifie.
        if ($verdict->shouldNotify()) {
            $this->sendNotification($message, $id, $about);

            foreach ($this->listeners as $listener) {
                $listener->accepted($request, $message);
            }
        }

        return $this->confirmed($locale);
    }

    // ------------------------------------------------------------ assistance

    private function sendNotification(ContactMessage $message, int $id, ?ContactSubject $about): void
    {
        // Un échec d'e-mail ne doit jamais faire perdre un message reçu
        // (même principe que les e-mails de commande, 03-boutique §7).
        try {
            $this->mailer->notify(
                $message,
                $about,
                // Lien absolu vers la boîte de réception : l'e-mail est lu hors
                // du site, l'URL doit donc être complète (jamais l'en-tête Host).
                $this->url->absolute('admin.message.show', ['id' => $id]),
            );
        } catch (\Throwable $exception) {
            $this->logger->log(LogLevel::Error, 'Notification de contact non envoyée', [
                'message_id' => $id,
                'exception' => $exception->getMessage(),
            ]);
        }
    }

    private function subject(Request $request, Locale $locale): ?ContactSubject
    {
        foreach ($this->subjects as $source) {
            $about = $source->fromRequest($request, $locale);
            if ($about !== null) {
                return $about;
            }
        }

        return null;
    }

    /**
     * Ce que le gabarit du formulaire sait du sujet : son nom, et les champs
     * cachés qui le désignent à l'envoi.
     *
     * @return array<string, mixed>
     */
    private static function aboutData(?ContactSubject $about, Locale $locale): array
    {
        return [
            ...($about->data ?? []),
            'sujet' => $about?->title,
            'sujetChamps' => $about->parameters[$locale->value] ?? [],
        ];
    }

    private function rejectForm(
        Request $request,
        Locale $locale,
        ?ContactSubject $about,
        ValidationFailed $failure,
    ): Response {
        return $this->view->response($request, 'front/contact', $this->page(), [
            ...self::aboutData($about, $locale),
            'error' => 'Le formulaire comporte des erreurs.',
            'errors' => $failure->errors(),
            'values' => [
                'nom' => (string) ($request->input('nom') ?? ''),
                'email' => (string) ($request->input('email') ?? ''),
                'message' => (string) ($request->input('message') ?? ''),
            ],
        ], 422);
    }

    private function page(): Page
    {
        return $this->pages->findByCode('contact') ?? throw new NotFoundException('Page Contact introuvable.');
    }

    private function confirmed(Locale $locale): Response
    {
        // Motif « Post/Redirect/Get » : un rafraîchissement ne renvoie pas le
        // message. Rejet silencieux et vrai succès aboutissent à la même URL,
        // ce qui est exactement l'indistinguabilité recherchée.
        return RedirectResponse::to(
            $this->url->route('contact.form', ['locale' => $locale->value]) . '?envoye=1',
            303,
        );
    }

    private static function userAgent(Request $request): ?string
    {
        $agent = $request->header('User-Agent');

        if ($agent === null || $agent === '') {
            return null;
        }

        return mb_substr(str_replace(["\r", "\n", "\0"], '', $agent), 0, 255);
    }

    private static function locale(Request $request): Locale
    {
        return Locale::fromString($request->attribute('locale') ?? Locale::reference()->value);
    }
}
