<?php

declare(strict_types=1);

namespace APress\Core\StaticSite;

use APress\Core\Front\PublicPages;
use APress\Core\I18n\UrlGenerator;

/**
 * Pages publiques à rendre en statique. Chemins SANS le préfixe de base, dans
 * l'ordre de rendu.
 *
 * N'y figurent jamais : les pages à formulaire, le panier, le tunnel, le compte
 * client, ni une page à chaîne de requête — toutes restent servies par PHP.
 */
final class SitePageCatalog implements PageCatalog
{
    public function __construct(
        private readonly UrlGenerator $url,
        private readonly PublicPages $pages,
    ) {
    }

    /**
     * @return list<string>
     */
    public function paths(string $basePath): array
    {
        $chemins = [];
        foreach ($this->pages->pages() as $page) {
            if (!$page->static) {
                continue;
            }

            foreach ($page->parameters as $locale => $parametres) {
                $url = $this->url->route($page->route, [...$parametres, 'locale' => $locale]);
                $chemins[] = $basePath !== '' && str_starts_with($url, $basePath) ? substr($url, strlen($basePath)) : $url;
            }
        }

        return array_values(array_unique($chemins));
    }
}
