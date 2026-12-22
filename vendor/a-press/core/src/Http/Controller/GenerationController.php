<?php

declare(strict_types=1);

namespace APress\Core\Http\Controller;

use APress\Core\RedirectResponse;
use APress\Core\Request;
use APress\Core\Response;
use APress\Core\StaticSite\Generator;
use APress\Core\Ui\AdminPages;

/**
 * Génération statique lancée depuis la barre du back-office (retours du
 * 2026-09-25, point 7). Sans JavaScript, le formulaire poste et revient au
 * tableau de bord ; en fetch, la réponse JSON met la barre à jour sur place.
 */
final class GenerationController
{
    public function __construct(
        private readonly AdminPages $chrome,
        private readonly Generator $generator,
    ) {
    }

    public function generate(Request $request): Response
    {
        $etat = $this->generator->generate($request);

        $this->chrome->audit()->record($this->chrome->currentUserId(), 'static.generation', $request, 'setting', null);

        if (str_contains($request->header('accept') ?? '', 'application/json')) {
            return Response::json($etat->toArray())->withHeader('Cache-Control', 'no-store');
        }

        return RedirectResponse::to($request->basePath . '/admin', 303);
    }
}
