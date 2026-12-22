<?php

declare(strict_types=1);

namespace APress\Core\Media;

/** Réunit les usages déclarés par le site et par chaque extension. */
final class MediaUsages implements MediaUsageProvider
{
    /** @var list<MediaUsageProvider> */
    private readonly array $providers;

    public function __construct(MediaUsageProvider ...$providers)
    {
        $this->providers = array_values($providers);
    }

    public function usagesOf(int $mediaId): array
    {
        $usages = [];
        foreach ($this->providers as $provider) {
            $usages = [...$usages, ...$provider->usagesOf($mediaId)];
        }

        return $usages;
    }

    public function countsFor(array $mediaIds): array
    {
        $counts = [];
        foreach ($this->providers as $provider) {
            foreach ($provider->countsFor($mediaIds) as $id => $count) {
                $counts[$id] = ($counts[$id] ?? 0) + $count;
            }
        }

        return $counts;
    }
}
