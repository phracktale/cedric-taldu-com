<?php

declare(strict_types=1);

namespace App\Service\Site;

use APress\Core\Contact\ContactListener;
use APress\Core\Contact\ContactMessage;
use APress\Core\Request;
use App\Service\Newsletter\Newsletter;

/**
 * Newsletter : case facultative du formulaire de contact, jamais précochée. Un
 * message jugé indésirable n'abonne personne (le cœur ne l'annonce pas).
 */
final class NewsletterOptIn implements ContactListener
{
    public function __construct(private readonly Newsletter $newsletter)
    {
    }

    public function accepted(Request $request, ContactMessage $message): void
    {
        if ($request->input('newsletter') !== null) {
            $this->newsletter->subscribe($message->senderEmail, $message->locale, Newsletter::SOURCE_CONTACT);
        }
    }
}
