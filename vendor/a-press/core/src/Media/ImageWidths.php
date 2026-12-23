<?php

declare(strict_types=1);

namespace APress\Core\Media;

/**
 * Accroche : largeurs exactes de fichiers dont les gabarits d'une extension ont
 * besoin, en plus des largeurs communes (Media::WIDTHS).
 */
interface ImageWidths
{
    /**
     * @return list<int> pour une image de ces dimensions, en pixels
     */
    public function widths(int $width, int $height): array;
}
