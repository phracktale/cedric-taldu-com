<?php

declare(strict_types=1);

namespace APress\Core\Navigation;

use JsonException;

/**
 * Menu du site composé par glisser-déposer (retours du 2026-09-25).
 *
 * Deux menus : principal (`nav.menu`) et pied de page (`nav.footer`). Une entrée
 * est une destination du site ({@see LinkDirectory}) ou un lien direct. L'ORDRE est
 * celui de la liste : aucune position numérique. Tout ce qui vient du formulaire
 * est validé ici : destination existante, lien interne ou https.
 */
final class NavMenu
{
    public const MAIN_SETTING = 'nav.menu';
    public const FOOTER_SETTING = 'nav.footer';
    public const MAX_ITEMS = 30;

    /** Type d'une entrée à adresse libre. */
    public const LINK = 'link';

    private const MAX_LABEL = 60;

    /** Entrées de l'ancien format (MainMenu) qui sont des pages. */
    private const LEGACY_PAGES = ['about', 'booklet'];

    /**
     * @param list<array{key: string, type: string, ref: string|null, url: string|null, labels: array{fr: string, en: string}}> $items
     */
    private function __construct(private readonly array $items)
    {
    }

    /**
     * @param array<mixed> $entries entrées {type, ref, url, labels}
     * @param list<string> $keys    clefs des destinations du site (LinkDirectory::all)
     */
    public static function of(array $entries, array $keys): self
    {
        $items = [];

        foreach ($entries as $entree) {
            if (count($items) >= self::MAX_ITEMS) {
                break;
            }

            $item = is_array($entree) ? self::item($entree, $keys) : null;

            if ($item !== null) {
                $items[] = $item;
            }
        }

        return new self($items);
    }

    /**
     * Composition postée par l'éditeur (JSON), validée.
     *
     * @param list<string> $keys clefs des destinations du site
     */
    public static function fromJson(string $json, array $keys): self
    {
        try {
            $data = json_decode($json, true, 8, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return new self([]);
        }

        return self::of(is_array($data) ? $data : [], $keys);
    }

    /**
     * Réglage stocké ; l'ancien format (entrées fixes) est repris, et l'absence
     * de réglage donne le menu par défaut.
     *
     * @param array<mixed> $stored
     * @param list<string> $keys   clefs des destinations du site
     */
    public static function fromStored(array $stored, self $default, array $keys): self
    {
        if ($stored === []) {
            return $default;
        }

        $first = reset($stored);

        if (is_array($first) && array_key_exists('item', $first)) {
            $converti = [];
            foreach ($stored as $entree) {
                $item = is_array($entree) ? ($entree['item'] ?? null) : null;
                if (is_string($item) && ($entree['enabled'] ?? false) === true) {
                    $converti[] = [
                        ...(in_array($item, self::LEGACY_PAGES, true) ? ['type' => 'page', 'ref' => $item] : ['type' => $item]),
                        'labels' => $entree['labels'] ?? [],
                    ];
                }
            }

            return self::of($converti, $keys);
        }

        return self::of($stored, $keys);
    }

    /**
     * @param array<mixed> $entree
     * @param list<string> $keys
     * @return array{key: string, type: string, ref: string|null, url: string|null, labels: array{fr: string, en: string}}|null
     */
    private static function item(array $entree, array $keys): ?array
    {
        $type = $entree['type'] ?? null;
        $ref = isset($entree['ref']) && is_scalar($entree['ref']) ? (string) $entree['ref'] : null;
        $labels = is_array($entree['labels'] ?? null) ? $entree['labels'] : [];
        $labels = ['fr' => self::clean($labels['fr'] ?? null), 'en' => self::clean($labels['en'] ?? null)];

        if (!is_string($type)) {
            return null;
        }

        if ($type === self::LINK) {
            $url = self::safeUrl($entree['url'] ?? null);

            return $url === null || $labels['fr'] === ''
                ? null
                : ['key' => $type, 'type' => $type, 'ref' => null, 'url' => $url, 'labels' => $labels];
        }

        // Une destination sans précision (« contact ») ignore celle qu'on lui donne.
        $ref = in_array($type, $keys, true) ? null : $ref;
        $key = $ref === null ? $type : $type . ':' . $ref;

        return in_array($key, $keys, true)
            ? ['key' => $key, 'type' => $type, 'ref' => $ref, 'url' => null, 'labels' => $labels]
            : null;
    }

    /**
     * @return list<array{key: string, type: string, ref: string|null, url: string|null, labels: array{fr: string, en: string}}>
     */
    public function items(): array
    {
        return $this->items;
    }

    /**
     * Forme stockée : l'entrée sans sa clef calculée.
     *
     * @return list<array{type: string, ref: string|null, url: string|null, labels: array{fr: string, en: string}}>
     */
    public function toArray(): array
    {
        return array_map(static fn (array $item): array => [
            'type' => $item['type'],
            'ref' => $item['ref'],
            'url' => $item['url'],
            'labels' => $item['labels'],
        ], $this->items);
    }

    private static function clean(mixed $value): string
    {
        $value = is_string($value) ? (string) preg_replace('/[\x00-\x1F\x7F]/u', '', $value) : '';

        return mb_substr(trim($value), 0, self::MAX_LABEL);
    }

    private static function safeUrl(mixed $value): ?string
    {
        if (!is_string($value) || preg_match('/[\x00-\x20\x7F"<>]/', $value) === 1) {
            return null;
        }

        $interne = str_starts_with($value, '/') && !str_starts_with($value, '//');
        $https = preg_match('~^https://[^/\s]+~i', $value) === 1;

        return $interne || $https ? mb_substr($value, 0, 500) : null;
    }
}
