<?php

declare(strict_types=1);

namespace APress\Core\Composition;

/**
 * Bloc réutilisable de la bibliothèque : un nom pour le back-office et un
 * contenu par langue, au format editor-core. Placé dans une composition sous la
 * clef `block:{id}`.
 */
final class ContentBlock
{
    /** Préfixe des clefs de placement. */
    public const KEY_PREFIX = 'block:';

    /**
     * @param array<string, string|null> $blocksJson     JSON par code de langue
     * @param int|null                   $illustrationId média qui le fait reconnaître dans la palette
     */
    public function __construct(
        public readonly int $id,
        public readonly string $name,
        private readonly array $blocksJson,
        private readonly string $referenceLocale = 'fr',
        public readonly ?int $illustrationId = null,
    ) {
    }

    /**
     * Blocs de la langue, ou de la langue de référence à défaut de traduction.
     *
     * @return list<Block>
     */
    public function blocks(string $locale): array
    {
        $blocs = Block::listFromJson($this->blocksJson[$locale] ?? null);

        return $blocs === [] ? Block::listFromJson($this->blocksJson[$this->referenceLocale] ?? null) : $blocs;
    }

    public function rawJson(string $locale): string
    {
        return $this->blocksJson[$locale] ?? '';
    }

    public function key(): string
    {
        return self::KEY_PREFIX . $this->id;
    }

    /**
     * Identifiant d'une clef `block:{id}`, ou null pour toute autre clef.
     */
    public static function idFromKey(mixed $key): ?int
    {
        return is_string($key) && preg_match('/^block:([1-9][0-9]{0,9})$/D', $key, $m) === 1 ? (int) $m[1] : null;
    }
}
