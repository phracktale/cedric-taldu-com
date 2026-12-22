<?php

declare(strict_types=1);

namespace APress\Core\Http\Controller\Front;

use APress\Core\Exception\NotFoundException;
use APress\Core\Request;
use APress\Core\Response;
use APress\Core\I18n\Locale;
use APress\Core\Repository\PageRepository;
use APress\Core\Media\DocumentStore;

/**
 * Document PDF d'une page publiée — le livret (retour client du 2026-09-29).
 *
 * Adresse stable, /documents/{code}.pdf : elle ne change pas quand le PDF est
 * remplacé, un bouton peut donc la viser. Le fichier vit hors du webroot et
 * n'est servi qu'ici : page publiée, document présent, type imposé.
 */
final class DocumentController
{
    public function __construct(
        private readonly PageRepository $pages,
        private readonly DocumentStore $documents,
    ) {
    }

    public function show(Request $request): Response
    {
        $code = (string) $request->attribute('code');
        // Une page sans code se désigne par son identifiant : page-12.
        $page = preg_match('/^page-([1-9][0-9]{0,8})$/D', $code, $m) === 1
            ? $this->pages->findById((int) $m[1])
            : $this->pages->findByCode($code);
        $chemin = $page === null ? null : $this->documents->path($page->attachmentPath);

        if ($page === null || $chemin === null) {
            throw new NotFoundException('Aucun document pour cette page.');
        }

        // Nom proposé à l'enregistrement : le slug français de la page.
        $nom = $page->slug(Locale::Fr)->value . '.pdf';

        return (new Response((string) file_get_contents($chemin), 200))
            ->withHeader('Content-Type', 'application/pdf')
            ->withHeader('Content-Disposition', 'inline; filename="' . $nom . '"')
            ->withHeader('Cache-Control', 'public, max-age=300');
    }
}
