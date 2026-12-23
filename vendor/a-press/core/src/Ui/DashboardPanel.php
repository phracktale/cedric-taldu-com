<?php

declare(strict_types=1);

namespace APress\Core\Ui;

use APress\Core\Request;

/**
 * Accroche : encart du tableau de bord d'administration.
 */
interface DashboardPanel
{
    /**
     * @return array{template: string, data: array<string, mixed>}|null null : rien à montrer
     */
    public function panel(Request $request): ?array;
}
