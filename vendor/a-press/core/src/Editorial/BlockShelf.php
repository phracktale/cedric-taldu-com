<?php

declare(strict_types=1);

namespace APress\Core\Editorial;

use APress\Core\Composition\ContentBlock;
use APress\Core\Repository\ContentBlockRepository;
use APress\Core\Repository\MediaRepository;
use APress\Core\I18n\UrlGenerator;

/**
 * Bibliothèque de blocs telle que la palette et la liste la montrent : nom,
 * adresse d'édition et vignette de l'illustration, chargées en deux requêtes.
 */
final class BlockShelf
{
    /** Largeur du dérivé affiché en vignette. */
    private const WIDTH = 320;

    public function __construct(
        private readonly ContentBlockRepository $blocks,
        private readonly MediaRepository $medias,
        private readonly UrlGenerator $url,
    ) {
    }

    /**
     * @return list<array{id: int, nom: string, url: string, image: string|null}>
     */
    public function all(string $basePath): array
    {
        $blocs = $this->blocks->all();
        $medias = $this->medias->findByIds(array_values(array_unique(array_filter(
            array_map(static fn (ContentBlock $b): ?int => $b->illustrationId, $blocs),
        ))));

        return array_map(function (ContentBlock $bloc) use ($basePath, $medias): array {
            $media = $medias[$bloc->illustrationId ?? 0] ?? null;

            return [
                'id' => $bloc->id,
                'nom' => $bloc->name,
                'url' => $basePath . '/admin/blocs/' . $bloc->id,
                'image' => $media === null ? null : $this->url->media($media->publicBasename . '-' . self::WIDTH . '.jpg'),
            ];
        }, $blocs);
    }
}
