<?php

declare(strict_types=1);

namespace APress\Core\Editorial;

use APress\Core\I18n\Locale;
use APress\Core\Slug;

/**
 * Textes d'une page éditoriale pour une langue.
 *
 * `body` est du HTML déjà assaini à l'écriture (06-securite §2) : la lecture ne
 * fait plus qu'afficher.
 */
final class PageTranslation
{
    public function __construct(
        public readonly Locale $locale,
        public readonly Slug $slug,
        public readonly string $title,
        public readonly ?string $body,
        public readonly ?string $metaTitle,
        public readonly ?string $metaDescription,
        /** Composition en JSON, lue par PageComposition ; null pour une page jamais composée. */
        public readonly ?string $blocksJson = null,
    ) {
    }
}
