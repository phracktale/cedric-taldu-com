<?php

declare(strict_types=1);

namespace APress\Core\Http\Controller\Front;

use APress\Core\Front\PublicPages;
use APress\Core\Request;
use APress\Core\Response;
use APress\Core\I18n\Locale;
use APress\Core\I18n\UrlGenerator;

/**
 * `sitemap.xml` généré dynamiquement (05-i18n-seo §5).
 *
 * Toutes les pages publiques du site (EditorialPages), extensions comprises, DANS
 * LES DEUX LANGUES, avec les liens `xhtml:link` alternatifs. Une entité traduite
 * dans une seule langue n'y figure que pour cette langue : on ne fabrique pas de
 * paire hreflang factice (05-i18n-seo §3).
 *
 * Les URL sont ABSOLUES, construites depuis APP_URL et jamais depuis l'en-tête
 * Host (empoisonnement de cache — 09-environnements §3.8). Sont exclus le
 * panier, le tunnel, l'admin et les aperçus. Réponse mise en cache une heure.
 */
final class SitemapController
{
    public function __construct(
        private readonly UrlGenerator $url,
        private readonly PublicPages $pages,
    ) {
    }

    public function show(Request $request): Response
    {
        $entries = [];
        foreach ($this->pages->pages() as $page) {
            $urls = [];
            foreach ($page->parameters as $locale => $parameters) {
                $urls[$locale] = $this->url->absolute($page->route, [...$parameters, 'locale' => $locale]);
            }
            $entries[] = $this->alternates($urls);
        }

        return Response::xml($this->document(array_values(array_filter($entries))))
            ->withHeader('Cache-Control', 'public, max-age=3600');
    }

    /**
     * Un bloc `<url>` par langue, chacun renvoyant vers toutes les langues
     * disponibles par `xhtml:link`, avec un `x-default` sur la référence.
     *
     * @param array<string, string> $urlsByLocale
     */
    private function alternates(array $urlsByLocale): string
    {
        if ($urlsByLocale === []) {
            return '';
        }

        $links = '';
        foreach ($urlsByLocale as $code => $href) {
            $links .= sprintf('<xhtml:link rel="alternate" hreflang="%s" href="%s"/>', $code, self::xml($href));
        }

        $default = $urlsByLocale[Locale::reference()->value] ?? reset($urlsByLocale);
        $links .= sprintf('<xhtml:link rel="alternate" hreflang="x-default" href="%s"/>', self::xml($default));

        $blocks = '';
        foreach ($urlsByLocale as $href) {
            $blocks .= '<url><loc>' . self::xml($href) . '</loc>' . $links . '</url>';
        }

        return $blocks;
    }

    /**
     * @param list<string> $entries
     */
    private function document(array $entries): string
    {
        return '<?xml version="1.0" encoding="UTF-8"?>'
            . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"'
            . ' xmlns:xhtml="http://www.w3.org/1999/xhtml">'
            . implode('', $entries)
            . '</urlset>';
    }

    private static function xml(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_XML1, 'UTF-8');
    }
}
