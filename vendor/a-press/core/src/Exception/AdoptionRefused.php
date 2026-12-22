<?php

declare(strict_types=1);

namespace APress\Core\Exception;

use RuntimeException;

/**
 * Des tables existent déjà mais ne sont pas celles que la migration
 * construirait : les adopter ferait tourner le cœur sur un schéma inconnu.
 */
final class AdoptionRefused extends RuntimeException
{
    /**
     * @param list<string> $differences une phrase par écart
     */
    private function __construct(string $message, public readonly array $differences)
    {
        parent::__construct($message);
    }

    /**
     * @param list<string> $differences
     */
    public static function forFile(string $filename, array $differences): self
    {
        return new self(
            sprintf(
                "Les tables existantes diffèrent de « %s » : rien n'a été modifié ni enregistré.\n  - %s",
                $filename,
                implode("\n  - ", $differences),
            ),
            $differences,
        );
    }
}
