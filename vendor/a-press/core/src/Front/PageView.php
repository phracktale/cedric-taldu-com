<?php

declare(strict_types=1);

namespace APress\Core\Front;

use APress\Core\Navigation\CtaLinker;
use APress\Core\Composition\Block;
use APress\Core\Composition\BlockRegistry;
use APress\Core\Composition\Composition;
use APress\Core\Composition\SectionRegistry;
use APress\Core\Composition\TemplateApplication;
use APress\Core\Request;
use APress\Core\Response;
use APress\Core\View\View;
use APress\Core\Navigation\Cta;
use APress\Core\Editorial\HomeSectionForm;
use APress\Core\Editorial\HomeSections;
use APress\Core\Editorial\Page;
use APress\Core\Editorial\PageComposition;
use APress\Core\Editorial\PageRole;
use APress\Core\I18n\Locale;
use APress\Core\Repository\MediaRepository;
use APress\Core\Repository\PageRepository;
use APress\Core\Repository\SettingRepository;
use APress\Core\I18n\Translator;
use APress\Core\I18n\UrlGenerator;

/**
 * Rend une page d'après SA composition (spec 12, lots T4 et T5) : l'accueil,
 * Actus, une actu, Contact et toutes les autres passent par ici. Le contrôleur
 * n'ajoute que ce qui lui est propre (liste d'actus, erreurs du formulaire…).
 */
final class PageView
{
    /** Rôle → dossier et noms des sections qui lui sont propres ; les autres : sections/page. */
    private const OWN_SECTIONS = [
        'Contact' => ['contact', ['header', 'body', 'form', 'map', 'rgpd']],
        'News' => ['actus', ['header', 'children']],
        'Article' => ['post', ['breadcrumb', 'header', 'cover', 'body']],
    ];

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
        private readonly HomeBlocks $homeBlocks,
        private readonly SettingRepository $settings,
        private readonly CtaLinker $ctas,
        private readonly Translator $translator,
        private readonly HomeSections $homeSections,
    ) {
    }

    /**
     * @param array<string, mixed> $extra données propres au contrôleur ; elles priment
     */
    public function response(Request $request, string $template, Page $page, array $extra = [], int $status = 200): Response
    {
        $locale = Locale::fromString($request->attribute('locale') ?? Locale::reference()->value);
        $role = $page->role();
        $noeuds = $this->templates->expand($this->homeSections->complete($page->composition($locale), $role), $locale->value);
        $sections = Composition::fields($noeuds);
        $chrome = $this->chrome->base($request, $locale);

        // La liste d'Actus est paginée : son contrôleur la fournit.
        $enfants = $role !== PageRole::News && in_array('children', $sections, true) ? $this->pages->childrenOf($page->id) : [];
        $medias = $this->medias->findByIds(array_values(array_unique([
            ...array_filter([$page->coverMediaId, ...array_map(static fn (Page $p): ?int => $p->coverMediaId, $enfants)]),
            ...$this->blockTypes->mediaIdsIn(Block::listFromArray($noeuds)),
        ])));

        return Response::html($this->view->render($template, [
            ...$chrome,
            ...$this->addresses($page, $locale),
            ...($role === PageRole::Contact || in_array('form', $sections, true) ? $this->contactForm->data($locale) : []),
            'themeCss' => $this->themeCss($chrome, $noeuds),
            'metaTitle' => $page->metaTitle($locale) ?? $page->title($locale),
            'metaDescription' => $page->metaDescription($locale),
            'currentSection' => $chrome['currentSection'] ?? ($page->code === null ? 'page:' . $page->id : null),
            'page' => $page,
            'segments' => PageComposition::segments($noeuds, $this->homeSections->blockTypes()),
            'sections' => $this->partials($page),
            'ancestors' => array_intersect(['breadcrumb', 'back'], $sections) === [] ? [] : $this->pages->ancestorsOf($page),
            'children' => $enfants,
            // Image de couverture téléversée en back-office (revue du 2026-09-24).
            'cover' => $medias[$page->coverMediaId ?? 0] ?? null,
            'blockMedias' => $medias,
            'endCta' => in_array('cta', $sections, true) ? $this->endCta($locale) : null,
            ...$extra,
        ], layout: 'layouts/public'), $status);
    }

    /**
     * Section → gabarit, pour les seules sections que ce type de page peut porter.
     *
     * @return array<string, string>
     */
    private function partials(Page $page): array
    {
        [$dossier, $propres] = self::OWN_SECTIONS[$page->role()->name] ?? ['page', []];

        $gabarits = [];
        foreach (array_keys($this->sections->forKind($page->kind)) as $section) {
            $gabarits[$section] = 'sections/' . (in_array($section, $propres, true) ? $dossier : 'page') . '/' . $section;
        }

        return $gabarits;
    }

    /**
     * Adresse canonique, traductions et sélecteur de langue.
     *
     * @return array<string, mixed>
     */
    private function addresses(Page $page, Locale $locale): array
    {
        $route = $page->routeName();
        $parametres = [];
        $traduites = [];

        foreach (Locale::cases() as $langue) {
            $parametres[$langue->value] = $page->routeParameters($langue);
            // hreflang seulement vers les langues traduites (05-i18n-seo §3).
            if ($page->isTranslatedIn($langue)) {
                $traduites[$langue->value] = $parametres[$langue->value];
            }
        }

        return [
            'canonical' => $this->url->absolute($route, [...$parametres[$locale->value], 'locale' => $locale->value]),
            'alternates' => $this->url->hreflangAlternates($route, $traduites),
            'localeSwitch' => $this->url->localeAlternates($route, $parametres),
        ];
    }

    /**
     * @param array<string, mixed> $chrome
     * @param array<mixed>         $nodes
     */
    private function themeCss(array $chrome, array $nodes): string
    {
        $css = is_string($chrome['themeCss'] ?? null) ? $chrome['themeCss'] : '';

        return self::contains($nodes, 'accueil-banniere') ? $css . $this->homeBlocks->themeCss() : $css;
    }

    /**
     * Bouton de fin d'actualité (écran Apparence) : absent tant qu'il n'est pas réglé.
     *
     * @return array{cta: Cta, href: string}|null
     */
    private function endCta(Locale $locale): ?array
    {
        $reglage = $this->settings->json(Cta::END_OF_POST_SETTING);

        return isset(HomeSectionForm::common($reglage)['cta'])
            ? $this->ctas->fromSetting('blog', $reglage, $locale, $this->translator->tRaw('home.hero_cta', $locale))
            : null;
    }

    /**
     * @param array<mixed> $nodes
     */
    private static function contains(array $nodes, string $type): bool
    {
        foreach ($nodes as $noeud) {
            if (!is_array($noeud)) {
                continue;
            }
            if (($noeud['type'] ?? null) === $type || (is_array($noeud['children'] ?? null) && self::contains($noeud['children'], $type))) {
                return true;
            }
        }

        return false;
    }
}
