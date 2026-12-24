<?php

declare(strict_types=1);

namespace APress\Boutique\Service\Account;

use APress\Core\Contact\MailingList;

/**
 * La liste de diffusion du site : la première qu'une extension ou le site apporte,
 * ou aucune. Sans elle, la boutique ne propose aucun abonnement.
 */
final class MailingLists
{
    /**
     * @param iterable<MailingList> $lists
     */
    public function __construct(private readonly iterable $lists)
    {
    }

    public function current(): ?MailingList
    {
        foreach ($this->lists as $list) {
            return $list;
        }

        return null;
    }
}
