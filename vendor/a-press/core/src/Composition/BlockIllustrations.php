<?php

declare(strict_types=1);

namespace APress\Core\Composition;

/**
 * Vignettes filaires de la palette, dessinées une fois dans la planche
 * `admin/composition/illustrations` et reprises par `<use href="#ill-…">`.
 */
final class BlockIllustrations
{
    /** Noms dessinés : types de blocs, modèles de section et sections. */
    public const NAMES = [
        'bloc',
        'text',
        'heading',
        'image',
        'media-text',
        'hero',
        'quote',
        'divider',
        'button',
        'columns',
        'section',
        'section-1',
        'section-2',
        'section-3',
        'cta',
        'breadcrumb',
        'header',
        'cover',
        'body',
        'children',
        'form',
        'map',
        'document',
    ];

    /** Vignette de ce nom, ou la vignette générique. */
    public static function idFor(string $name): string
    {
        return 'ill-' . (in_array($name, self::NAMES, true) ? $name : 'bloc');
    }
}
