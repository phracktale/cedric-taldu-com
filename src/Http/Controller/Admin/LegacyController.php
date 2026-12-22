<?php

declare(strict_types=1);

namespace App\Http\Controller\Admin;

use APress\Core\Exception\NotFoundException;
use APress\Core\RedirectResponse;
use APress\Core\Request;
use APress\Core\Response;
use APress\Core\Repository\PageAdminRepository;

/**
 * Écrans devenus des pages (spec 12, lot T5) : un signet, un lien d'e-mail ou
 * l'historique du navigateur mènent encore à leurs adresses.
 */
final class LegacyController
{
    public function __construct(private readonly PageAdminRepository $pages)
    {
    }

    public function home(Request $request): Response
    {
        return $this->sheet($request, $this->pages->idOfCode('home'));
    }

    public function contact(Request $request): Response
    {
        return $this->sheet($request, $this->pages->idOfCode('contact'));
    }

    public function news(Request $request): Response
    {
        return $this->sheet($request, $this->pages->idOfCode('news'));
    }

    public function newPost(Request $request): Response
    {
        return RedirectResponse::to($request->basePath . '/admin/pages/nouvelle?parent=' . $this->pages->idOfCode('news'));
    }

    public function post(Request $request): Response
    {
        return $this->sheet($request, $this->pages->idOfFormerPost((int) $request->attribute('id')));
    }

    private function sheet(Request $request, ?int $id): Response
    {
        if ($id === null) {
            throw new NotFoundException('Page introuvable.');
        }

        return RedirectResponse::to($request->basePath . '/admin/pages/' . $id);
    }
}
