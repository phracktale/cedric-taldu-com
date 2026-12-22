<?php

declare(strict_types=1);

namespace APress\Core\Contact;

use APress\Core\Request;

/**
 * Accroche : suite donnée à un message de contact accepté (jamais à un message
 * jugé indésirable) — l'inscription à la lettre d'information, par exemple.
 */
interface ContactListener
{
    public function accepted(Request $request, ContactMessage $message): void;
}
