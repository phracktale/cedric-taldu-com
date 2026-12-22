<?php

declare(strict_types=1);

namespace APress\Core\Media;

use APress\Core\Request;

/**
 * Panneaux qu'un site ajoute à la médiathèque : documents, qualité
 * d'impression… Chacun est un gabarit et ses données.
 *
 * @phpstan-type Panel array{template: string, data: array<string, mixed>}
 */
interface MediaPanels
{
    /**
     * @return list<Panel> au-dessus de la liste des images
     */
    public function forIndex(Request $request): array;

    /**
     * @param  array<string, mixed> $media
     * @return list<Panel> sur la fiche d'une image
     */
    public function forMedia(Request $request, array $media): array;
}
