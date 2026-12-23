<?php

declare(strict_types=1);

namespace APress\Galerie\Http\Front;

use APress\Core\Request;
use APress\Core\Response;
use APress\Core\View\View;
use APress\Galerie\Domain\Artwork;
use APress\Galerie\Domain\Category;
use APress\Galerie\Domain\WorksSort;
use APress\Galerie\Domain\GalleryPage;
use APress\Core\I18n\Locale;
use APress\Galerie\Repository\ArtworkRepository;
use APress\Core\Repository\MediaRepository;
use APress\Core\Repository\SettingRepository;
use APress\Core\I18n\UrlGenerator;
use APress\Core\Seo\StructuredData;
use APress\Core\Front\Chrome;

/**
 * Page mère « Galerie » et page « Toutes les œuvres » (revue du 2026-09-24).
 *
 * « Galerie » était un ouvreur de sous-menu et une ancre de l'accueil ; elle
 * devient une page qui liste les sous-galeries publiées, avec un accès à toutes
 * les œuvres, galeries confondues.
 */
final class GalleryController
{
    /** Même pagination que les rubriques (02-front-public §3). */
    private const PAR_PAGE = 24;

    public function __construct(
        private readonly View $view,
        private readonly Chrome $chrome,
        private readonly ArtworkRepository $artworks,
        private readonly MediaRepository $medias,
        private readonly UrlGenerator $url,
        private readonly StructuredData $seo,
        private readonly SettingRepository $settings,
    ) {
    }

    public function index(Request $request): Response
    {
        $locale = self::locale($request);
        $chrome = $this->chrome->base($request, $locale);

        /** @var list<Category> $rubriques */
        $rubriques = is_array($chrome['menuCategories'] ?? null) ? $chrome['menuCategories'] : [];
        $couvertures = array_values(array_filter(
            array_map(static fn (Category $c): ?int => $c->coverMediaId, $rubriques),
            'is_int',
        ));

        return Response::html($this->view->render('front/gallery', [
            ...$chrome,
            'metaTitle' => $locale === Locale::Fr ? 'Galerie' : 'Gallery',
            'canonical' => $this->url->absolute('gallery.index', ['locale' => $locale->value]),
            'alternates' => $this->alternates('gallery.index'),
            'localeSwitch' => $this->url->localeAlternates('gallery.index'),
            'jsonLd' => [$this->seo->breadcrumb([
                $this->home($locale),
                ['name' => self::galleryName($locale), 'url' => $this->url->absolute('gallery.index', ['locale' => $locale->value])],
            ])],
            'categories' => $rubriques,
            'covers' => $this->medias->findByIds($couvertures),
            // Texte explicatif saisi en back-office (compte rendu client du 2026-10-12).
            'galleryPage' => GalleryPage::fromStored($this->settings->json(GalleryPage::SETTING)),
        ], layout: 'layouts/public'));
    }

    public function works(Request $request): Response
    {
        $locale = self::locale($request);
        $pages = max(1, (int) ceil($this->artworks->countPublished() / self::PAR_PAGE));
        // Page bornée aux pages qui existent : « ?page=9999… » ne déborde pas l'OFFSET.
        $page = min(self::page($request->query('page')), $pages);
        // Classement choisi par l'artiste (demande du 2026-10-12) : ordre libre,
        // alphabétique dans la langue affichée, ou les plus récentes d'abord.
        $oeuvres = $this->artworks->findPublished(
            self::PAR_PAGE,
            ($page - 1) * self::PAR_PAGE,
            WorksSort::fromStored($this->settings->json(WorksSort::SETTING)),
            $locale,
        );

        $images = array_values(array_filter(
            array_map(static fn (Artwork $a): ?int => $a->primaryMediaId, $oeuvres),
            'is_int',
        ));

        return Response::html($this->view->render('front/works', [
            ...$this->chrome->base($request, $locale),
            'metaTitle' => $locale === Locale::Fr ? 'Toutes les œuvres' : 'All works',
            'canonical' => $this->url->absolute('artwork.index', ['locale' => $locale->value]),
            'alternates' => $this->alternates('artwork.index'),
            'localeSwitch' => $this->url->localeAlternates('artwork.index'),
            'artworks' => $oeuvres,
            'medias' => $this->medias->findByIds($images),
            'page' => $page,
            'pages' => $pages,
        ], layout: 'layouts/public'));
    }

    /**
     * @return array{name: string, url: string}
     */
    private function home(Locale $locale): array
    {
        return [
            'name' => $locale === Locale::Fr ? 'Accueil' : 'Home',
            'url' => $this->url->absolute('home', ['locale' => $locale->value]),
        ];
    }

    public static function galleryName(Locale $locale): string
    {
        return $locale === Locale::Fr ? 'Galerie' : 'Gallery';
    }

    /**
     * @return array<string, string>
     */
    private function alternates(string $route): array
    {
        return $this->url->hreflangAlternates($route, [Locale::Fr->value => [], Locale::En->value => []]);
    }

    private static function locale(Request $request): Locale
    {
        return Locale::fromString($request->attribute('locale') ?? Locale::reference()->value);
    }

    private static function page(?string $raw): int
    {
        return $raw !== null && ctype_digit($raw) && strlen($raw) < 7 ? max(1, (int) $raw) : 1;
    }
}
