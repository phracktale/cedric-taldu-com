<?php

declare(strict_types=1);

namespace App\Service\Site;

use APress\Core\Contact\MailingList;
use APress\Core\I18n\Locale;
use App\Repository\NewsletterRepository;
use App\Service\Newsletter\Newsletter;

/** La newsletter de ce site, proposée par la boutique (tunnel, espace client). */
final class NewsletterMailingList implements MailingList
{
    public function __construct(
        private readonly Newsletter $newsletter,
        private readonly NewsletterRepository $subscribers,
    ) {
    }

    public function subscribe(string $email, Locale $locale, string $source): void
    {
        $this->newsletter->subscribe($email, $locale, $source);
    }

    public function unsubscribe(string $email): bool
    {
        return $this->newsletter->unsubscribe($email);
    }

    public function isSubscribed(string $email): bool
    {
        return $this->subscribers->isActive($email);
    }
}
