<?php

declare(strict_types=1);

namespace APress\Galerie;

use APress\Core\ClockInterface;
use APress\Core\Composition\BlockPlacement;
use APress\Core\Composition\BlockRegistry;
use APress\Core\Config;
use APress\Core\Container;
use APress\Core\Editorial\TranslationInput;
use APress\Core\Extension\Hooks;
use APress\Core\Front\Chrome;
use APress\Core\Front\PlacedBlocks;
use APress\Core\I18n\UrlGenerator;
use APress\Core\Media\CoverUpload;
use APress\Core\Repository\ContentBlockRepository;
use APress\Core\Repository\MediaRepository;
use APress\Core\Repository\SettingRepository;
use APress\Core\Repository\SettingsAdminRepository;
use APress\Core\Seo\SlugHistory;
use APress\Core\Seo\StructuredData;
use APress\Core\Site\Contributions;
use APress\Core\Site\Resolve;
use APress\Core\Ui\AdminPages;
use APress\Core\View\View;
use APress\Galerie\Http\Admin;
use APress\Galerie\Http\Front;
use APress\Galerie\Repository\ArtworkAdminRepository;
use APress\Galerie\Repository\ArtworkRepository;
use APress\Galerie\Repository\CategoryAdminRepository;
use APress\Galerie\Repository\CategoryRepository;
use APress\Galerie\Repository\GalleryFigures;
use APress\Galerie\Repository\GalleryMediaUsages;
use APress\Galerie\Repository\SeriesAdminRepository;
use APress\Galerie\Repository\SeriesRepository;
use APress\Galerie\Service\PreviewToken;
use APress\Galerie\Site\ArtworkSeller;
use APress\Galerie\Site\ArtworkSubjects;
use APress\Galerie\Site\GalleryContext;
use APress\Galerie\Site\GalleryDashboard;
use APress\Galerie\Site\GalleryHomeBlocks;
use APress\Galerie\Site\GalleryLayouts;
use APress\Galerie\Site\GalleryLinks;
use APress\Galerie\Site\GalleryPages;
use APress\Galerie\Site\ThumbnailWidths;
use PDO;

/** Câblage de l'extension Galerie. */
final class GalerieServices
{
    public static function register(Hooks $hooks): void
    {
        self::repositories($hooks);
        self::contributions($hooks);
        self::controllers($hooks);
    }

    private static function repositories(Hooks $hooks): void
    {
        $hooks->addService(CategoryRepository::class, static fn (Container $c): CategoryRepository => new CategoryRepository(Resolve::get($c, PDO::class)));
        $hooks->addService(SeriesRepository::class, static fn (Container $c): SeriesRepository => new SeriesRepository(Resolve::get($c, PDO::class)));
        $hooks->addService(CategoryAdminRepository::class, static fn (Container $c): CategoryAdminRepository => new CategoryAdminRepository(Resolve::get($c, PDO::class)));
        $hooks->addService(SeriesAdminRepository::class, static fn (Container $c): SeriesAdminRepository => new SeriesAdminRepository(Resolve::get($c, PDO::class)));
        $hooks->addService(ArtworkAdminRepository::class, static fn (Container $c): ArtworkAdminRepository => new ArtworkAdminRepository(Resolve::get($c, PDO::class)));
        $hooks->addService(GalleryMediaUsages::class, static fn (Container $c): GalleryMediaUsages => new GalleryMediaUsages(Resolve::get($c, PDO::class)));
        $hooks->addService(ArtworkRepository::class, static fn (Container $c): ArtworkRepository => new ArtworkRepository(
            Resolve::get($c, PDO::class),
            Resolve::get($c, ClockInterface::class),
        ));
        $hooks->addService(PreviewToken::class, static fn (Container $c): PreviewToken => new PreviewToken(
            Resolve::get($c, Config::class)->securityPepper,
            Resolve::get($c, ClockInterface::class),
        ));
    }

    private static function contributions(Hooks $hooks): void
    {
        $hooks->addService(GalleryPages::class, static fn (Container $c): GalleryPages => new GalleryPages(
            Resolve::get($c, CategoryRepository::class),
            Resolve::get($c, ArtworkRepository::class),
        ));
        $hooks->addService(GalleryLinks::class, static fn (Container $c): GalleryLinks => new GalleryLinks(Resolve::get($c, CategoryRepository::class)));
        $hooks->addService(GalleryHomeBlocks::class, static fn (Container $c): GalleryHomeBlocks => new GalleryHomeBlocks(
            Resolve::get($c, CategoryRepository::class),
            Resolve::get($c, ArtworkRepository::class),
            Resolve::get($c, ArtworkAdminRepository::class),
            Resolve::get($c, MediaRepository::class),
        ));
        $hooks->addService(GalleryContext::class, static fn (Container $c): GalleryContext => new GalleryContext(
            Resolve::get($c, CategoryRepository::class),
            Resolve::get($c, SettingRepository::class),
        ));
        $hooks->addService(GalleryLayouts::class, static fn (Container $c): GalleryLayouts => new GalleryLayouts(
            Resolve::get($c, SettingRepository::class),
            Resolve::get($c, PlacedBlocks::class),
        ));
        $hooks->addService(ArtworkSubjects::class, static fn (Container $c): ArtworkSubjects => new ArtworkSubjects(Resolve::get($c, ArtworkRepository::class)));
        $hooks->addService(ThumbnailWidths::class, static fn (Container $c): ThumbnailWidths => new ThumbnailWidths(Resolve::get($c, SettingRepository::class)));
        $hooks->addService(GalleryDashboard::class, static fn (Container $c): GalleryDashboard => new GalleryDashboard(new GalleryFigures(Resolve::get($c, PDO::class))));
    }

    private static function controllers(Hooks $hooks): void
    {
        $hooks->addService(Front\GalleryController::class, static fn (Container $c): Front\GalleryController => new Front\GalleryController(
            Resolve::get($c, View::class),
            Resolve::get($c, Chrome::class),
            Resolve::get($c, ArtworkRepository::class),
            Resolve::get($c, MediaRepository::class),
            Resolve::get($c, UrlGenerator::class),
            Resolve::get($c, StructuredData::class),
            Resolve::get($c, SettingRepository::class),
        ));
        $hooks->addService(Front\CategoryController::class, static fn (Container $c): Front\CategoryController => new Front\CategoryController(
            Resolve::get($c, View::class),
            Resolve::get($c, Chrome::class),
            Resolve::get($c, CategoryRepository::class),
            Resolve::get($c, SeriesRepository::class),
            Resolve::get($c, ArtworkRepository::class),
            Resolve::get($c, MediaRepository::class),
            Resolve::get($c, UrlGenerator::class),
            Resolve::get($c, StructuredData::class),
            Resolve::get($c, GalleryLayouts::class),
        ));
        $hooks->addService(Front\ArtworkController::class, static fn (Container $c): Front\ArtworkController => new Front\ArtworkController(
            Resolve::get($c, View::class),
            Resolve::get($c, Chrome::class),
            Resolve::get($c, ArtworkRepository::class),
            Resolve::get($c, CategoryRepository::class),
            Resolve::get($c, MediaRepository::class),
            Resolve::get($c, UrlGenerator::class),
            Resolve::get($c, PreviewToken::class),
            Resolve::get($c, StructuredData::class),
            Resolve::get($c, GalleryLayouts::class),
            new Contributions($c, ArtworkSeller::class),
        ));
        $hooks->addService(Admin\ArtworkController::class, static fn (Container $c): Admin\ArtworkController => new Admin\ArtworkController(
            Resolve::get($c, AdminPages::class),
            Resolve::get($c, ArtworkAdminRepository::class),
            Resolve::get($c, CategoryAdminRepository::class),
            Resolve::get($c, SeriesAdminRepository::class),
            Resolve::get($c, TranslationInput::class),
            Resolve::get($c, PreviewToken::class),
            Resolve::get($c, UrlGenerator::class),
            Resolve::get($c, SlugHistory::class),
            Resolve::get($c, CoverUpload::class),
            Resolve::get($c, SettingRepository::class),
            Resolve::get($c, SettingsAdminRepository::class),
            new Contributions($c, ArtworkSeller::class),
        ));
        $hooks->addService(Admin\CategoryController::class, static fn (Container $c): Admin\CategoryController => new Admin\CategoryController(
            Resolve::get($c, AdminPages::class),
            Resolve::get($c, CategoryAdminRepository::class),
            Resolve::get($c, SeriesAdminRepository::class),
            Resolve::get($c, TranslationInput::class),
            Resolve::get($c, SlugHistory::class),
            Resolve::get($c, CoverUpload::class),
        ));
        $hooks->addService(Admin\GalleryPageController::class, static fn (Container $c): Admin\GalleryPageController => new Admin\GalleryPageController(
            Resolve::get($c, AdminPages::class),
            Resolve::get($c, SettingRepository::class),
            Resolve::get($c, SettingsAdminRepository::class),
        ));
        $hooks->addService(Admin\LayoutController::class, static fn (Container $c): Admin\LayoutController => new Admin\LayoutController(
            Resolve::get($c, AdminPages::class),
            Resolve::get($c, SettingRepository::class),
            Resolve::get($c, SettingsAdminRepository::class),
            Resolve::get($c, ContentBlockRepository::class),
            Resolve::get($c, BlockPlacement::class),
            Resolve::get($c, BlockRegistry::class),
        ));
    }
}
