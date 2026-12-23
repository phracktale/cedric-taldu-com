<?php

declare(strict_types=1);

namespace APress\Galerie\Site;

use APress\Core\Media\ImageWidths;
use APress\Core\Repository\SettingRepository;
use APress\Galerie\Domain\ThumbnailLayout;
use APress\Galerie\Domain\ThumbnailZoom;

/**
 * Vignettes nettes (2026-09-30) : largeurs exactes des grilles d'œuvres, au
 * zoom réglé dans Apparence.
 */
final class ThumbnailWidths implements ImageWidths
{
    public function __construct(private readonly SettingRepository $settings)
    {
    }

    public function widths(int $width, int $height): array
    {
        $images = $this->settings->json(ThumbnailZoom::IMAGES_SETTING);

        return ThumbnailLayout::pixelWidths($width, $height, ThumbnailZoom::zoom($images['zoom'] ?? null));
    }
}
