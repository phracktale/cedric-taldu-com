<?php

declare(strict_types=1);

namespace APress\Core\Media;

use APress\Core\Request;

/** Réunit les panneaux du site et de chaque extension. */
final class ContributedMediaPanels implements MediaPanels
{
    /**
     * @param iterable<MediaPanels> $providers
     */
    public function __construct(private readonly iterable $providers)
    {
    }

    public function forIndex(Request $request): array
    {
        $panels = [];
        foreach ($this->providers as $provider) {
            $panels = [...$panels, ...$provider->forIndex($request)];
        }

        return $panels;
    }

    public function forMedia(Request $request, array $media): array
    {
        $panels = [];
        foreach ($this->providers as $provider) {
            $panels = [...$panels, ...$provider->forMedia($request, $media)];
        }

        return $panels;
    }
}
