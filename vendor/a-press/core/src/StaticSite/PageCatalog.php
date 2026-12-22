<?php

declare(strict_types=1);

namespace APress\Core\StaticSite;

/**
 * Pages publiques à rendre en statique. Seul le site connaît ses contenus : il
 * fournit cette liste, le cœur les rend.
 *
 * N'y figure jamais une page propre au visiteur (panier, compte, formulaire à
 * jeton horodaté) : elle reste servie par PHP.
 */
interface PageCatalog
{
    /**
     * @param string $basePath préfixe sous lequel tourne le site, ou chaîne vide
     * @return list<string> chemins SANS ce préfixe, dans l'ordre de rendu
     */
    public function paths(string $basePath): array;
}
