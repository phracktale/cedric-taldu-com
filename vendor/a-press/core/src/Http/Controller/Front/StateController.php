<?php

declare(strict_types=1);

namespace APress\Core\Http\Controller\Front;

use APress\Core\Csrf;
use APress\Core\Front\VisitorState;
use APress\Core\Request;
use APress\Core\Response;
use APress\Core\Editorial\DuePublications;

/**
 * État du visiteur pour les pages statiques (retours du 2026-09-25, point 7).
 *
 * Une page statique est la même pour tous : etat.js y lit ici le jeton CSRF de
 * la session et ce que les extensions savent du visiteur (la pastille du
 * panier), puis complète la page. Jamais mis en cache — c'est la seule partie personnelle.
 */
final class StateController
{
    /**
     * @param iterable<VisitorState> $extensions
     */
    public function __construct(
        private readonly Csrf $csrf,
        private readonly DuePublications $publications,
        private readonly iterable $extensions = [],
    ) {
    }

    public function show(Request $request): Response
    {
        // Seul appel de chaque visite qui atteigne PHP quand les pages sont statiques.
        $this->publications->apply();

        $etat = ['token' => $this->csrf->token()];
        foreach ($this->extensions as $extension) {
            $etat += $extension->state($request);
        }

        return Response::json($etat)->withHeader('Cache-Control', 'no-store');
    }
}
