<?php

declare(strict_types=1);

namespace APress\Galerie\Site;

use APress\Core\Request;
use APress\Core\Ui\DashboardPanel;
use APress\Galerie\Repository\GalleryFigures;

/** État du catalogue, sur le tableau de bord. */
final class GalleryDashboard implements DashboardPanel
{
    public function __construct(private readonly GalleryFigures $figures)
    {
    }

    public function panel(Request $request): array
    {
        return ['template' => 'admin/galerie/tableau-de-bord', 'data' => [
            'compteurs' => $this->figures->counts(),
            'basePath' => $request->basePath,
        ]];
    }
}
