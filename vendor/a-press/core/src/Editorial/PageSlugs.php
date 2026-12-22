<?php

declare(strict_types=1);

namespace APress\Core\Editorial;

use APress\Core\Router;
use APress\Core\Exception\InvalidSlug;
use APress\Core\I18n\Locale;
use APress\Core\Slug;
use APress\Core\Repository\PageAdminRepository;

/**
 * Adresse d'une page créée en back-office : /{langue}/{slug}, ou sous Actus pour
 * une actu.
 *
 * Unique parmi les pages, et jamais celle d'une route du site ou d'une extension
 * (/fr/contact, /fr/panier…), qui passerait devant et rendrait la page muette.
 */
final class PageSlugs
{
    public function __construct(private readonly Router $router, private readonly PageAdminRepository $pages)
    {
    }

    /**
     * Slug demandé s'il est valide, sinon tiré du titre ; numéroté s'il est pris.
     * Sous Actus, les routes du site ne gênent pas.
     */
    public function available(Locale $locale, ?string $submitted, string $title, ?int $exceptId = null, bool $article = false): string
    {
        $voulu = self::wanted(trim((string) $submitted), $title);
        $slug = $voulu;

        for ($n = 2; $n < 1000 && $this->taken($locale, $slug, $exceptId, $article); $n++) {
            $slug = $voulu->withSuffix($n);
        }

        return $slug->value;
    }

    /**
     * Textes gardés par une version, prêts à être remis : une adresse prise
     * entre-temps par une autre page est numérotée.
     *
     * @param  array<string, mixed> $state
     * @return array<string, array<string, string|null>>
     */
    public function restorable(array $state, int $id): array
    {
        $textes = [];

        foreach (is_array($state['translations'] ?? null) ? $state['translations'] : [] as $code => $champs) {
            $locale = Locale::tryFrom((string) $code);
            if ($locale === null || !is_array($champs)) {
                continue;
            }

            $propres = [];
            foreach ($champs as $colonne => $valeur) {
                $propres[(string) $colonne] = is_string($valeur) ? $valeur : null;
            }
            // L'adresse d'une page à code fixe est celle de sa route : intouchable.
            if (!is_string($state['code'] ?? null)) {
                $propres['slug'] = $this->available($locale, $propres['slug'] ?? null, (string) ($propres['title'] ?? ''), $id, ($state['parent_code'] ?? null) === 'news');
            }
            $textes[$locale->value] = $propres;
        }

        return $textes;
    }

    private function taken(Locale $locale, Slug $slug, ?int $exceptId, bool $article): bool
    {
        if ($this->pages->slugTaken($locale, $slug, $exceptId)) {
            return true;
        }

        if ($article) {
            return false;
        }

        $chemin = '/' . $locale->value . '/' . $slug->value;
        foreach ($this->router->routes() as $route) {
            if ($route->name !== 'page.show' && preg_match($route->pattern(), $chemin) === 1) {
                return true;
            }
        }

        return false;
    }

    private static function wanted(string $submitted, string $title): Slug
    {
        foreach ([static fn (): Slug => Slug::fromString($submitted), static fn (): Slug => Slug::fromTitle($title)] as $essai) {
            try {
                return $essai();
            } catch (InvalidSlug) {
                // On retombe sur le titre, puis sur un mot neutre.
            }
        }

        return Slug::fromString('page');
    }
}
