<?php

declare(strict_types=1);

namespace App\Http\Controller\Front;

use APress\Core\Exception\NotFoundException;
use APress\Core\Request;
use APress\Core\Response;
use App\Core\View;
use APress\Core\Composition\Block;
use APress\Core\Composition\Composition;
use APress\Core\Composition\SectionRegistry;
use APress\Core\Composition\TemplateApplication;
use App\Domain\Editorial\Page;
use App\Domain\Editorial\PageComposition;
use App\Domain\Exception\InvalidSlug;
use App\Domain\Locale;
use App\Domain\Slug;
use App\Repository\MediaRepository;
use App\Repository\PageRepository;
use App\Service\I18n\UrlGenerator;
use App\Service\View\Chrome;
use App\Service\View\ContactFormView;
use APress\Core\Composition\BlockRegistry;

/**
 * Pages du site : les cinq pages à code fixe (02-front §6), et celles créées en
 * back-office, à leur slug (spec 12, lot T4).
 *
 * La page se rend d'après SA composition : sections liées à ses champs et blocs,
 * dans l'ordre voulu par l'artiste. Une page dépubliée renvoie 404 (06-securite
 * §8, pas d'énumération) ; les pages réglementaires restent toujours publiées.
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
        private readonly SectionRegistry $sections,
        private readonly TemplateApplication $templates,
        private readonly ContactFormView $contactForm,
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

    /** Page créée en back-office : son slug fait son adresse. */
    public function free(Request $request): Response
    {
        try {
            $slug = Slug::fromString((string) $request->attribute('slug'));
        } catch (InvalidSlug) {
            throw new NotFoundException('Page introuvable.');
        }

        return $this->render($request, $this->pages->findBySlug(self::locale($request), $slug));
    }

    private function show(Request $request, string $code): Response
    {
        return $this->render($request, $this->pages->findByCode($code));
    }

    private function render(Request $request, ?Page $page): Response
    {
        if ($page === null) {
            throw new NotFoundException('Page introuvable.');
        }

        $locale = self::locale($request);
        $noeuds = $this->templates->expand($page->composition($locale), $locale->value);
        $sections = Composition::fields($noeuds);
        $enfants = in_array('children', $sections, true) ? $this->pages->childrenOf($page->id) : [];
        $couvertures = array_filter([$page->coverMediaId, ...array_map(static fn (Page $p): ?int => $p->coverMediaId, $enfants)]);
        $medias = $this->medias->findByIds([
            ...array_values($couvertures),
            ...$this->blockTypes->mediaIdsIn(Block::listFromArray($noeuds)),
        ]);

        $parametres = [];
        $traduites = [];
        foreach (Locale::cases() as $langue) {
            $parametres[$langue->value] = $page->routeParameters($langue);
            if ($page->isTranslatedIn($langue)) {
                $traduites[$langue->value] = $parametres[$langue->value];
            }
        }
        $route = $page->routeName();

        return Response::html($this->view->render('front/page', [
            ...$this->chrome->base($request, $locale),
            ...(in_array('form', $sections, true) ? $this->contactForm->data($locale) : []),
            'metaTitle' => $page->title($locale),
            'page' => $page,
            'segments' => PageComposition::segments($noeuds),
            // Seules sections que le gabarit peut rendre : celles du type de page.
            'sections' => array_keys($this->sections->forKind($page->kind)),
            'ancestors' => in_array('breadcrumb', $sections, true) ? $this->pages->ancestorsOf($page) : [],
            'children' => $enfants,
            // Image de couverture téléversée en back-office (revue du 2026-09-24).
            'cover' => $medias[$page->coverMediaId ?? 0] ?? null,
            'blockMedias' => $medias,
            'canonical' => $this->url->absolute($route, [...$parametres[$locale->value], 'locale' => $locale->value]),
            'alternates' => $this->url->hreflangAlternates($route, $traduites),
            'localeSwitch' => $this->url->localeAlternates($route, $parametres),
        ], layout: 'layouts/public'));
    }

    private static function locale(Request $request): Locale
    {
        return Locale::fromString($request->attribute('locale') ?? Locale::reference()->value);
    }
}
