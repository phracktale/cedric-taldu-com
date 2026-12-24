<?php

declare(strict_types=1);

namespace APress\Boutique\Site;

use APress\Boutique\Domain\Catalog\PrintSettings;
use APress\Core\Media\MediaPanels;
use APress\Core\Repository\SettingRepository;
use APress\Core\Request;

/** Fiche d'une image : qualité obtenue pour chaque format de Paramètres › Impression. */
final class PrintQualityPanel implements MediaPanels
{
    public function __construct(private readonly SettingRepository $settings)
    {
    }

    public function forIndex(Request $request): array
    {
        return [];
    }

    public function forMedia(Request $request, array $media): array
    {
        return [[
            'template' => 'admin/impression/qualite',
            'data' => [
                'basePath' => $request->basePath,
                'impression' => PrintSettings::fromStored($this->settings->json(PrintSettings::SETTING))
                    ->evaluate((int) $media['width'], (int) $media['height']),
            ],
        ]];
    }
}
