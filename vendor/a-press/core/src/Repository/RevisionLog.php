<?php

declare(strict_types=1);

namespace APress\Core\Repository;

use DateTimeImmutable;

/**
 * Où garder la version précédente d'un réglage avant de l'écraser.
 */
interface RevisionLog
{
    public function record(
        string $type,
        string $key,
        string $label,
        string $action,
        mixed $snapshot,
        ?int $userId,
        DateTimeImmutable $now,
    ): void;
}
