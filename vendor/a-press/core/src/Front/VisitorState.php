<?php

declare(strict_types=1);

namespace APress\Core\Front;

use APress\Core\Request;

/**
 * Accroche : ce qu'une extension dit du visiteur aux pages statiques, par
 * /api/etat (le nombre d'articles de son panier). Jamais mis en cache.
 */
interface VisitorState
{
    /**
     * @return array<string, mixed>
     */
    public function state(Request $request): array;
}
