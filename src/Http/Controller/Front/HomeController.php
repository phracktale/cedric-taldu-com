<?php

declare(strict_types=1);

namespace App\Http\Controller\Front;

use APress\Core\Exception\NotFoundException;
use APress\Core\Request;
use APress\Core\Response;
use App\Domain\Locale;
use App\Repository\PageRepository;
use App\Service\I18n\UrlGenerator;
use App\Service\Seo\StructuredData;
use App\Service\View\Chrome;
use App\Service\View\HomeBlocks;
use App\Service\View\PageView;

/**
 * Accueil : la page `home`, composée en back-office (spec 12, lot T5).
 *
 * Ses modules (02-front-public §2) sont des blocs : HomeBlocks les alimente.
 */
final class HomeController
{
    public function __construct(
        private readonly PageRepository $pages,
        private readonly PageView $view,
        private readonly HomeBlocks $blocks,
        private readonly Chrome $chrome,
        private readonly UrlGenerator $url,
        private readonly StructuredData $seo,
    ) {
    }

    public function show(Request $request): Response
    {
        $locale = Locale::fromString($request->attribute('locale') ?? Locale::reference()->value);
        $page = $this->pages->findByCode('home') ?? throw new NotFoundException('Page d’accueil introuvable.');
        $adresse = $this->url->absolute('home', ['locale' => $locale->value]);

        return $this->view->response($request, 'front/home', $page, [
            // À défaut : la bannière, puis le titre de l'accueil de Paramètres › Global.
            'metaTitle' => $page->metaTitle($locale)
                ?? $this->blocks->heroText($locale, 'meta_title')
                ?? $this->chrome->identity()->homeTitle($locale),
            'metaDescription' => $page->metaDescription($locale) ?? $this->blocks->heroText($locale, 'baseline'),
            'jsonLd' => [$this->seo->person($adresse), $this->seo->website($adresse)],
        ]);
    }
}
