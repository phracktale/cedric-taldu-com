<?php

declare(strict_types=1);

namespace APress\Core\Composition;

use APress\Core\Content\HtmlSanitizer;
use APress\Core\RandomInterface;

/**
 * Assainit un document de blocs À L'ÉCRITURE (06-securite §2, comme le HTML du
 * blog) : ce qui est stocké est déjà sûr, la lecture ne fait qu'afficher.
 *
 * Le JSON vient d'un formulaire : on ne lui fait AUCUNE confiance. On ne retient
 * que les TYPES connus du registre et, pour chacun, que les PROPS déclarées ;
 * chaque prop est ramenée à son type (HTML riche assaini, select en liste
 * blanche, URL à schéma sûr, texte brut). Les enfants ne survivent que sous un
 * conteneur, et la profondeur comme le nombre de blocs sont bornés.
 */
final class BlockSanitizer
{
    /** Garde-fous : un document raisonnable, pas une bombe de récursion. */
    private const MAX_BLOCKS_PER_LEVEL = 200;
    /** Niveaux de structure ; editeur.js porte la même valeur. */
    private const MAX_DEPTH = 3;

    public function __construct(
        private readonly HtmlSanitizer $html,
        private readonly RandomInterface $random,
        private readonly BlockRegistry $registry,
    ) {
    }

    /**
     * Reçoit le JSON brut du formulaire, rend un JSON propre de BlockData[].
     */
    public function sanitizeJson(?string $json): string
    {
        $decoded = json_decode((string) $json, true);
        $blocks = is_array($decoded) ? $this->cleanList($decoded, 0, null, null) : [];

        return (string) json_encode($blocks, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /**
     * Arbre de blocs où $special rend, à tout niveau, les nœuds que le registre
     * ne connaît pas (sections et bibliothèque d'une composition), ou null.
     *
     * @param  array<mixed> $nodes
     * @param  callable(array<mixed>): (array<string, mixed>|null) $special
     * @return list<array<string, mixed>>
     */
    public function sanitizeTree(array $nodes, callable $special): array
    {
        return $this->cleanList($nodes, 0, null, $special);
    }

    /**
     * @param  array<mixed> $items
     * @param  (callable(array<mixed>): (array<string, mixed>|null))|null $special
     * @return list<array<string, mixed>>
     */
    private function cleanList(array $items, int $depth, ?string $parent, ?callable $special): array
    {
        $clean = [];

        foreach ($items as $item) {
            if (count($clean) >= self::MAX_BLOCKS_PER_LEVEL) {
                break;
            }

            $block = $this->cleanBlock($item, $depth, $parent, $special);

            if ($block !== null) {
                $clean[] = $block;
            }
        }

        return $clean;
    }

    /**
     * @param  (callable(array<mixed>): (array<string, mixed>|null))|null $special
     * @return array<string, mixed>|null
     */
    private function cleanBlock(mixed $item, int $depth, ?string $parent, ?callable $special): ?array
    {
        if (!is_array($item)) {
            return null;
        }

        $type = $item['type'] ?? null;
        $definition = is_string($type) ? $this->registry->definition($type) : null;

        // Type inconnu : rejeté (jamais rendu, jamais stocké), sauf nœud spécial.
        if (!is_string($type) || $definition === null) {
            return $special === null ? null : $special($item);
        }

        // Une colonne hors de ses colonnes n'a pas de sens.
        if ($definition->parent !== null && $definition->parent !== $parent) {
            return null;
        }

        $rawProps = is_array($item['props'] ?? null) ? $item['props'] : [];
        $props = [];

        foreach ($definition->schema as $key => $schema) {
            $props[$key] = $this->cleanProp($schema, $rawProps[$key] ?? null);
        }

        $block = [
            'id' => $this->id($item['id'] ?? null),
            'type' => $type,
            'version' => 1,
            'props' => $props,
        ];

        // Les enfants ne survivent que sous un conteneur et sous la profondeur max.
        // Une cellule ne compte pas : elle n'est que l'intérieur de sa structure.
        $cellule = $definition->parent !== null;
        if ($definition->allowChildren && ($cellule || $depth < self::MAX_DEPTH)) {
            $children = is_array($item['children'] ?? null) ? $item['children'] : [];
            $block['children'] = $this->cleanList($children, $cellule ? $depth : $depth + 1, $type, $special);
        }

        return $block;
    }

    /**
     * @param array{type: string, options?: list<string>, default?: string} $schema
     */
    private function cleanProp(array $schema, mixed $value): string
    {
        $string = is_scalar($value) ? (string) $value : '';

        return match ($schema['type']) {
            // HTML riche : assaini par la liste blanche de balises/attributs.
            'richtext' => $this->html->sanitize($string),
            // Liste blanche stricte : une valeur hors options retombe au défaut.
            'select' => in_array($string, $schema['options'] ?? [], true)
                ? $string
                : (string) ($schema['default'] ?? ($schema['options'][0] ?? '')),
            // URL : seuls http(s), mailto ou lien interne ; sinon vidée.
            'url', 'image' => $this->safeUrl($string),
            // Identifiant de média : un entier positif, rien d'autre.
            'media' => ctype_digit($string) && (int) $string > 0 ? (string) (int) $string : '',
            default => trim($string),
        };
    }

    private function safeUrl(string $url): string
    {
        $url = trim($url);

        // « //hote » commencerait par « / » mais mènerait hors du site.
        return preg_match('#^(https?:|mailto:|/(?!/))#i', $url) === 1 ? $url : '';
    }

    private function id(mixed $id): string
    {
        // On conserve l'identifiant du client s'il est sobre, sinon on en forge un.
        if (is_string($id) && preg_match('/^[A-Za-z0-9._-]{1,64}$/D', $id) === 1) {
            return $id;
        }

        return $this->random->hex(8);
    }
}
