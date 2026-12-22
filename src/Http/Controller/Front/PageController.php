<?php

declare(strict_types=1);

namespace App\Http\Controller\Front;

use APress\Core\Exception\NotFoundException;
use APress\Core\Request;
use APress\Core\Response;
use App\Core\View;
use APress\Core\Composition\Block;
use App\Domain\Locale;
use App\Repository\MediaRepository;
use App\Repository\PageRepository;
use App\Service\I18n\UrlGenerator;
use App\Service\View\Chrome;
use APress\Core\Composition\BlockRegistry;

/**
 * Pages éditoriales à code fixe (02-front §6) : À propos, Livret, Mentions
 * légales, Confidentialité, CGV.
 *
 * Chaque route fixe fournit le CODE de la page — la clef stable — plutôt qu'un
 * slug variable. Une page dépubliée renvoie 404 (06-securite §8, pas d'énumération) ;
 * les pages réglementaires (legal, privacy, terms) restent toujours publiées.
 *
 * Le téléchargement du PDF du livret (04-back-office §9) viendra avec le
 * téléversement de pièce jointe : le service par identifiant, jamais par chemin
 * client, se branchera ici.
 */
final class PageController
{
    public function __construct(
        private readonly View $view,
        private readonly Chrome $chrome,
        private readonly PageRepository $pages,
        private readonly UrlGenerator $url,
        private readonly MediaRepository $medias,
        private readonly BlockRegistry $blockTypes,
    ) {
    }

    public function about(Request $request): Response
    {
        return $this->show($request, 'about');
    }

    public function booklet(Request $request): Response
    {
        return $this->show($request, 'booklet');
    }

    public function legal(Request $request): Response
    {
        return $this->show($request, 'legal');
    }

    public function privacy(Request $request): Response
    {
        return $this->show($request, 'privacy');
    }

    public function terms(Request $request): Response
    {
        return $this->show($request, 'terms');
    }

    private function show(Request $request, string $code): Response
    {
        $locale = self::locale($request);
        $page = $this->pages->findByCode($code);

        if ($page === null) {
            throw new NotFoundException('Page introuvable.');
        }

        $route = 'page.' . $code;
        $translated = [];
        foreach (Locale::cases() as $autre) {
            if ($page->isTranslatedIn($autre)) {
                $translated[$autre->value] = [];
            }
        }

        return Response::html($this->view->render('front/page', [
            ...$this->chrome->base($request, $locale),
            'metaTitle' => $page->title($locale),
            ...$this->chrome->templateData('page', $locale),
            'page' => $page,
            // Image de couverture téléversée en back-office (revue du 2026-09-24).
            'cover' => $page->coverMediaId === null
                ? null
                : ($this->medias->findByIds([$page->coverMediaId])[$page->coverMediaId] ?? null),
            'blockMedias' => $this->medias->findByIds($this->blockTypes->mediaIdsIn($page->blocks($locale))),
            'canonical' => $this->url->absolute($route, ['locale' => $locale->value]),
            'alternates' => $this->url->hreflangAlternates($route, $translated),
            // Le code fixe donne le nom de route (page.about, page.terms, …).
            'localeSwitch' => $this->url->localeAlternates($route),
        ], layout: 'layouts/public'));
    }

    private static function locale(Request $request): Locale
    {
        return Locale::fromString($request->attribute('locale') ?? Locale::reference()->value);
    }
}
