<?php

declare(strict_types=1);

namespace APress\Core\Ui;

use APress\Core\Auth\AuditTrail;
use APress\Core\Request;
use APress\Core\Response;
use DateTimeImmutable;

/**
 * Ce qu'un écran d'administration attend de son cadre. AdminShell le fournit
 * aux sites montés par Application ; un site qui a son propre cadre l'implémente.
 */
interface AdminPages
{
    /**
     * @param array<string, mixed> $data
     */
    public function page(Request $request, string $template, array $data = [], int $status = 200): Response;

    public function audit(): AuditTrail;

    public function currentUserId(): ?int;

    public function now(): DateTimeImmutable;
}
