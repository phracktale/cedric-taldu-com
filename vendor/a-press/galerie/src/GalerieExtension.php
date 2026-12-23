<?php

declare(strict_types=1);

namespace APress\Galerie;

use APress\Core\Composition\CoreBlocks;
use APress\Core\Contact\ContactSubjects;
use APress\Core\Container;
use APress\Core\Editorial\HomeBlockData;
use APress\Core\Editorial\HomeSection;
use APress\Core\Extension\AdminMenuItem;
use APress\Core\Extension\ExtensionInterface;
use APress\Core\Extension\Hooks;
use APress\Core\Front\PageContext;
use APress\Core\Front\PublicPages;
use APress\Core\Media\ImageWidths;
use APress\Core\Media\MediaUsageProvider;
use APress\Core\Navigation\LinkTargets;
use APress\Core\Repository\SettingRepository;
use APress\Core\Route;
use APress\Core\Site\Resolve;
use APress\Core\Ui\DashboardPanel;
use APress\Galerie\Domain\ContentTemplate;
use APress\Galerie\Domain\ThumbnailZoom;
use APress\Galerie\Repository\GalleryMediaUsages;
use APress\Galerie\Site\ArtworkSubjects;
use APress\Galerie\Site\GalleryContext;
use APress\Galerie\Site\GalleryDashboard;
use APress\Galerie\Site\GalleryHomeBlocks;
use APress\Galerie\Site\GalleryLinks;
use APress\Galerie\Site\GalleryPages;
use APress\Galerie\Site\ThumbnailWidths;

/**
 * Extension « Galerie » : galeries, séries, œuvres, leurs fiches et leurs écrans.
 *
 * Elle montre un prix et une disponibilité sans savoir vendre : la vente se
 * branche par l'accroche Site\ArtworkSeller.
 */
final class GalerieExtension implements ExtensionInterface
{
    /** Rubrique de menu de l'administration. */
    public const MENU = 'Galerie';

    /** Adresse du bouton dans le modèle « appel à l'action ». */
    private const CTA_URL = '/fr/galerie';

    public function register(Hooks $hooks): void
    {
        foreach (self::routes() as $route) {
            $hooks->addRoute($route);
        }
        $hooks->addAdminMenuItem(new AdminMenuItem('Galeries', 'admin.category.index', self::MENU, 10));
        $hooks->addAdminMenuItem(new AdminMenuItem('Œuvres', 'admin.artwork.index', self::MENU, 20));
        $hooks->addAdminMenuItem(new AdminMenuItem('Mise en page', 'admin.layouts.edit', self::MENU, 30));
        $hooks->addAdminAsset('admin.css');
        $hooks->addAdminAsset('admin.js');
        $hooks->addPublicStyle('galerie.css');

        GalerieServices::register($hooks);
        $hooks->contribute(PublicPages::class, GalleryPages::class);
        $hooks->contribute(LinkTargets::class, GalleryLinks::class);
        $hooks->contribute(HomeBlockData::class, GalleryHomeBlocks::class);
        $hooks->contribute(PageContext::class, GalleryContext::class);
        $hooks->contribute(ContactSubjects::class, ArtworkSubjects::class);
        $hooks->contribute(MediaUsageProvider::class, GalleryMediaUsages::class);
        $hooks->contribute(ImageWidths::class, ThumbnailWidths::class);
        $hooks->contribute(DashboardPanel::class, GalleryDashboard::class);

        self::homeSections($hooks);
        foreach (ContentTemplate::TYPES as $type => [$libelle]) {
            $hooks->addSettingTitle(ContentTemplate::settingKey($type), 'Mise en page « ' . $libelle . ' »');
        }
        $hooks->addSettingTitle('gallery.page', 'Page « Galerie »');
        $hooks->addSettingTitle('works.sort', 'Classement de « Toutes les œuvres »');

        // Le modèle d'appel à l'action mène ici à la galerie.
        $cta = CoreBlocks::registry()->presets()['cta'];
        $hooks->addBlockPreset('cta', $cta['label'], self::withButtonUrl($cta['blocks']));

        // Vignettes nettes (2026-09-30) : le facteur de zoom entre dans le choix des fichiers.
        $hooks->shareWithTemplates('vignetteZoom', static fn (Container $c): int => ThumbnailZoom::zoom(
            Resolve::get($c, SettingRepository::class)->json(ThumbnailZoom::IMAGES_SETTING)['zoom'] ?? null,
        ));
    }

    /**
     * @return list<Route>
     */
    public static function routes(): array
    {
        /** @var list<Route> $routes */
        $routes = require dirname(__DIR__) . '/routes.php';

        return $routes;
    }

    /** Modules de l'accueil, à leur rang d'origine (02-front-public §2). */
    private static function homeSections(Hooks $hooks): void
    {
        $surtitre = ['Surtitre', 'text', HomeSection::SHORT];
        $titre = ['Titre', 'text', HomeSection::SHORT];

        $hooks->addHomeSection(new HomeSection(
            'vitrine',
            'vitrine',
            'Vitrine (3 œuvres)',
            'home.showcase',
            20,
            picks: 'Œuvres présentées',
            illustration: 'columns',
        ));
        // Retour client du 2026-09-29 : titres du bloc Galeries modifiables.
        $hooks->addHomeSection(new HomeSection('galeries', 'galeries', 'Grille des galeries', 'home.galleries', 40, [
            'eyebrow' => $surtitre,
            'title' => $titre,
            'intro' => ['Introduction', 'textarea', HomeSection::LONG],
        ]));
        $hooks->addHomeSection(new HomeSection('boutique', 'bande-boutique', 'Bande boutique', 'home.shop', 50, [
            'eyebrow' => $surtitre,
            'title' => $titre,
            'text' => ['Texte', 'textarea', HomeSection::LONG],
        ], ['target' => 'galleries', 'style' => 'plein', 'label' => 'home.shop_cta'], illustration: 'cta'));
    }

    /**
     * @param  list<array<string, mixed>> $blocks
     * @return list<array<string, mixed>>
     */
    private static function withButtonUrl(array $blocks): array
    {
        return array_map(static function (array $block): array {
            if ($block['type'] === 'button' && is_array($block['props'] ?? null)) {
                $block['props']['url'] = self::CTA_URL;
            }
            if (is_array($block['children'] ?? null)) {
                /** @var list<array<string, mixed>> $children */
                $children = $block['children'];
                $block['children'] = self::withButtonUrl($children);
            }

            return $block;
        }, $blocks);
    }
}
