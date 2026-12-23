<?php

declare(strict_types=1);

namespace APress\Core\Site;

use APress\Core\ClockInterface;
use APress\Core\Container;
use APress\Core\Http\Controller\MediaController;
use APress\Core\I18n\UrlGenerator;
use APress\Core\Media\ContributedMediaPanels;
use APress\Core\Media\ImageProcessor;
use APress\Core\Media\ImageWidths;
use APress\Core\Media\MediaPanels;
use APress\Core\Media\MediaStore;
use APress\Core\Media\MediaUsageProvider;
use APress\Core\Media\MediaUsages;
use APress\Core\Media\UploadValidator;
use APress\Core\RandomInterface;
use APress\Core\Repository\EditorialMediaUsages;
use APress\Core\Repository\MediaAdminRepository;
use APress\Core\Ui\AdminPages;
use APress\Core\Validator;
use PDO;

/**
 * Câblage de la médiathèque, complétée par les extensions : usages, panneaux,
 * largeurs de fichiers. Demande les tables du jeu « core-socle ».
 */
final class MediaServices
{
    /**
     * Les deux chemins sont donnés ICI et nulle part ailleurs : storage/uploads
     * est hors webroot, public/media ne reçoit que des dérivés ré-engendrés.
     */
    public static function register(Container $c, string $sitePath): void
    {
        $c->set(MediaAdminRepository::class, static fn (Container $c): MediaAdminRepository
            => new MediaAdminRepository(Resolve::get($c, PDO::class)));
        $c->set(MediaStore::class, static fn (Container $c): MediaStore => new MediaStore(
            new UploadValidator(),
            new ImageProcessor(),
            Resolve::get($c, MediaAdminRepository::class),
            Resolve::get($c, RandomInterface::class),
            Resolve::get($c, ClockInterface::class),
            $sitePath . '/storage/uploads',
            $sitePath . '/public/media',
            static function (int $width, int $height) use ($c): array {
                $widths = [];
                foreach (new Contributions($c, ImageWidths::class) as $source) {
                    $widths = [...$widths, ...$source->widths($width, $height)];
                }

                return array_values(array_unique($widths));
            },
        ));
        $c->set(MediaUsages::class, static fn (Container $c): MediaUsages => new MediaUsages(
            ...new Contributions($c, MediaUsageProvider::class),
            ...[Resolve::get($c, EditorialMediaUsages::class)],
        ));
        $c->set(MediaPanels::class, static fn (Container $c): MediaPanels
            => new ContributedMediaPanels(new Contributions($c, MediaPanels::class)));
        $c->set(MediaController::class, static fn (Container $c): MediaController => new MediaController(
            Resolve::get($c, AdminPages::class),
            Resolve::get($c, MediaAdminRepository::class),
            Resolve::get($c, MediaStore::class),
            new Validator(),
            Resolve::get($c, UrlGenerator::class),
            Resolve::get($c, MediaUsages::class),
            Resolve::get($c, MediaPanels::class),
        ));
    }
}
