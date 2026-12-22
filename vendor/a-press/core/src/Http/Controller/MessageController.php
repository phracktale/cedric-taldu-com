<?php

declare(strict_types=1);

namespace APress\Core\Http\Controller;

use APress\Core\Exception\NotFoundException;
use APress\Core\RedirectResponse;
use APress\Core\Request;
use APress\Core\Response;
use APress\Core\Contact\MessageStatus;
use APress\Core\Contact\ContactMessage;
use APress\Core\Contact\ContactSubject;
use APress\Core\Contact\ContactSubjects;
use APress\Core\Repository\ContactMessageRepository;
use APress\Core\Ui\AdminPages;

/**
 * Boîte de réception des messages de contact (04-back-office §10).
 *
 * La réponse ne passe PAS par le site : l'artiste répond depuis son client de
 * messagerie, via un lien `mailto:` pré-rempli. Le site ne fait que recevoir,
 * classer et conserver. Consulter un message neuf le marque « lu ».
 */
final class MessageController
{
    private const PER_PAGE = 50;

    /**
     * @param iterable<ContactSubjects> $subjects
     */
    public function __construct(
        private readonly AdminPages $chrome,
        private readonly ContactMessageRepository $messages,
        private readonly iterable $subjects = [],
    ) {
    }

    public function index(Request $request): Response
    {
        $filter = self::statusFilter($request->query('statut'));

        return $this->chrome->page($request, 'admin/messages/index', [
            'titre' => 'Messages',
            'messages' => $this->messages->findAll($filter, self::PER_PAGE, 0),
            'nature' => $this->nature(...),
            'filtre' => $filter,
            'compte' => [
                'tous' => $this->messages->countByStatus(null),
                'new' => $this->messages->countByStatus(MessageStatus::New),
                'answered' => $this->messages->countByStatus(MessageStatus::Answered),
                'spam' => $this->messages->countByStatus(MessageStatus::Spam),
            ],
        ]);
    }

    public function show(Request $request): Response
    {
        $message = $this->message($request);

        // Ouvrir un message neuf le marque lu : le tableau de bord compte les
        // messages « non lus », il doit refléter ce qui a été vu.
        if ($message->status === MessageStatus::New && $message->id !== null) {
            $this->messages->updateStatus($message->id, MessageStatus::Read);
        }

        return $this->chrome->page($request, 'admin/messages/detail', [
            'titre' => 'Message',
            'message' => $message,
            'sujet' => $this->about($message),
        ]);
    }

    public function updateStatus(Request $request): Response
    {
        $message = $this->message($request);
        $id = (int) $message->id;

        $status = self::statusFilter($request->input('statut'));

        // Liste close : un statut hors des quatre valeurs est ignoré, jamais
        // interpolé (06-securite §1). `null` (aucun statut valide) ne fait rien.
        if ($status !== null) {
            $this->messages->updateStatus($id, $status);
            $this->chrome->audit()->record(
                $this->chrome->currentUserId(),
                'message.status',
                $request,
                'contact_message',
                $id,
                ['status' => $status->value],
            );
        }

        return RedirectResponse::to($request->basePath . '/admin/messages/' . $id);
    }

    public function delete(Request $request): Response
    {
        $message = $this->message($request);
        $id = (int) $message->id;

        $this->messages->delete($id);
        $this->chrome->audit()->record(
            $this->chrome->currentUserId(),
            'message.delete',
            $request,
            'contact_message',
            $id,
        );

        return RedirectResponse::to($request->basePath . '/admin/messages');
    }

    // -------------------------------------------------------------- interne

    /** Nature du sujet d'un message (« œuvre »), sans lecture en base. */
    private function nature(ContactMessage $message): ?string
    {
        $ref = $message->contextRef;
        if ($ref === null) {
            return null;
        }
        foreach ($this->subjects as $source) {
            $nature = $source->label($ref);
            if ($nature !== null) {
                return $nature;
            }
        }

        return null;
    }

    private function about(ContactMessage $message): ?ContactSubject
    {
        $ref = $message->contextRef;
        if ($ref === null) {
            return null;
        }
        foreach ($this->subjects as $source) {
            $about = $source->find($ref);
            if ($about !== null) {
                return $about;
            }
        }

        return null;
    }

    private function message(Request $request): ContactMessage
    {
        $id = $request->attribute('id');

        $message = ctype_digit((string) $id) ? $this->messages->findById((int) $id) : null;

        return $message ?? throw new NotFoundException('Message introuvable.');
    }

    private static function statusFilter(?string $value): ?MessageStatus
    {
        return $value === null ? null : MessageStatus::tryFrom($value);
    }
}
