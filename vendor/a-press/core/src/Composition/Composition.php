<?php

declare(strict_types=1);

namespace APress\Core\Composition;

/**
 * Lecture d'une composition : un arbre de blocs au format de l'éditeur, où
 * figurent aussi deux nœuds propres aux templates —
 *   { type: "field:{section}" }               section liée à un champ de la page
 *   { type: "library", props: { ref: "9" } }  bloc de la bibliothèque
 *
 * Le « : » n'entre pas dans un nom de type de bloc : aucune confusion possible.
 */
final class Composition
{
    public const FIELD_PREFIX = 'field:';
    public const LIBRARY = 'library';

    /**
     * Nœuds stockés. Les compositions d'A-Press 0.20 étaient des listes de clefs
     * (`header`, `block:9`) : elles se relisent en arbre.
     *
     * @param  array<mixed> $stored
     * @return list<array<string, mixed>>
     */
    public static function fromStored(array $stored): array
    {
        $noeuds = [];

        foreach ($stored as $noeud) {
            if (is_string($noeud)) {
                $id = ContentBlock::idFromKey($noeud);
                $noeuds[] = $id === null ? self::field($noeud) : self::library($id);
            } elseif (is_array($noeud) && is_string($noeud['type'] ?? null)) {
                /** @var array<string, mixed> $noeud */
                $noeuds[] = $noeud;
            }
        }

        return $noeuds;
    }

    /**
     * @return array{type: string}
     */
    public static function field(string $section): array
    {
        return ['type' => self::FIELD_PREFIX . $section];
    }

    /**
     * @return array{type: string, props: array{ref: string}}
     */
    public static function library(int $id): array
    {
        return ['type' => self::LIBRARY, 'props' => ['ref' => (string) $id]];
    }

    /** Section d'un nœud, ou null si ce n'en est pas une. */
    public static function fieldOf(mixed $node): ?string
    {
        $type = is_array($node) ? ($node['type'] ?? null) : null;

        return is_string($type) && str_starts_with($type, self::FIELD_PREFIX)
            ? substr($type, strlen(self::FIELD_PREFIX))
            : null;
    }

    /** Bloc de bibliothèque d'un nœud, ou null si ce n'en est pas un. */
    public static function libraryIdOf(mixed $node): ?int
    {
        if (!is_array($node) || ($node['type'] ?? null) !== self::LIBRARY || !is_array($node['props'] ?? null)) {
            return null;
        }

        $ref = $node['props']['ref'] ?? null;

        return is_string($ref) || is_int($ref) ? ContentBlock::idFromKey(ContentBlock::KEY_PREFIX . $ref) : null;
    }

    /**
     * Sections posées, structures comprises, dans l'ordre de lecture.
     *
     * @param  array<mixed> $nodes
     * @return list<string>
     */
    public static function fields(array $nodes): array
    {
        $sections = [];
        foreach ($nodes as $noeud) {
            $section = self::fieldOf($noeud);
            $sections = [...$sections, ...($section === null ? self::fields(self::childrenOf($noeud)) : [$section])];
        }

        return $sections;
    }

    /**
     * Blocs de la bibliothèque posés, structures comprises, sans doublon.
     *
     * @param  array<mixed> $nodes
     * @return list<int>
     */
    public static function libraryIds(array $nodes): array
    {
        $ids = [];
        foreach ($nodes as $noeud) {
            $id = self::libraryIdOf($noeud);
            $ids = [...$ids, ...($id === null ? self::libraryIds(self::childrenOf($noeud)) : [$id])];
        }

        return array_values(array_unique($ids));
    }

    /**
     * @return array<mixed>
     */
    private static function childrenOf(mixed $node): array
    {
        return is_array($node) && is_array($node['children'] ?? null) ? $node['children'] : [];
    }
}
