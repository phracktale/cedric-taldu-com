<?php

declare(strict_types=1);

namespace APress\Core\Front;

/**
 * Une page publique, dans les langues où elle existe : de quoi l'écrire en
 * statique et l'inscrire au sitemap.
 */
final class PublicPage
{
    /**
     * @param array<string, array<string, string|int>> $parameters paramètres de la route par langue ; une langue
     *                                                             absente n'a pas cette page
     * @param bool                                     $static     écrite par le générateur (jamais une page à formulaire)
     */
    public function __construct(
        public readonly string $route,
        public readonly array $parameters,
        public readonly bool $static = true,
    ) {
    }
}
