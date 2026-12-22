<?php

declare(strict_types=1);

namespace APress\Core\Media;

use APress\Core\Request;

/** Un site sans panneau à lui. */
final class NoMediaPanels implements MediaPanels
{
    public function forIndex(Request $request): array
    {
        return [];
    }

    public function forMedia(Request $request, array $media): array
    {
        return [];
    }
}
