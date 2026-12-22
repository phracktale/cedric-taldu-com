<?php

declare(strict_types=1);

namespace App\Domain\Editorial;

use App\Domain\Locale;
use App\Domain\Slug;
use APress\Core\Composition\Block;

/**
 * Textes d'un article pour une langue.
 *
 * `body` contient du HTML déjà assaini à l'écriture (06-securite §2) : la
 * lecture ne fait plus qu'afficher, via richText(). `excerpt` est du texte brut.
 */
final class PostTranslation
{
    public function __construct(
        public readonly Locale $locale,
        public readonly Slug $slug,
        public readonly string $title,
        public readonly ?string $excerpt,
        public readonly ?string $body,
        public readonly ?string $metaTitle,
        public readonly ?string $metaDescription,
        // Blocs éditoriaux (editor-core), rendus APRÈS le corps ; null = aucun.
        public readonly ?string $blocksJson = null,
        // Description de l'exposition, texte brut (demande du 2026-09-30).
        public readonly ?string $eventDescription = null,
    ) {
    }

    /**
     * @return list<Block>
     */
    public function blocks(): array
    {
        return Block::listFromJson($this->blocksJson);
    }
}
