<?php

declare(strict_types=1);

namespace APress\Core\Front;

use APress\Core\I18n\Locale;
use APress\Core\Request;

/**
 * Accroche : ce qu'une extension apporte à la mise en page de toute page
 * publique (pastille du panier, sous-menu, variables de style).
 */
interface PageContext
{
    /**
     * @param  bool $static la page est rendue une fois pour tous : rien de propre au visiteur
     * @return array<string, mixed> données ajoutées à celles de la mise en page
     */
    public function data(Request $request, Locale $locale, bool $static): array;

    /**
     * Partie du menu à laquelle appartient chaque route de l'extension.
     *
     * @return array<string, string>
     */
    public function menuSections(): array;

    /** Déclarations de variables CSS (« --nom: valeur; »), valeurs déjà validées, ou vide. */
    public function cssVariables(): string;

    /** Règles CSS engendrées, ou vide. */
    public function css(): string;
}
