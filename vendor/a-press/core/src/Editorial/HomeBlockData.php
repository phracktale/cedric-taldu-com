<?php

declare(strict_types=1);

namespace APress\Core\Editorial;

use APress\Core\I18n\Locale;

/**
 * Accroche : contenu que les modules d'une extension tirent de la base.
 */
interface HomeBlockData
{
    /**
     * Données ajoutées à celles des gabarits `partials/home/*`. Lue seulement
     * quand une page porte un module.
     *
     * @param  array<string, array<string, mixed>> $contents réglage → contenu dans la langue
     * @return array<string, mixed>
     */
    public function data(Locale $locale, array $contents): array;

    /**
     * Éléments au choix d'un module (HomeSection::$picks), ou vide s'il n'est pas
     * à cette extension.
     *
     * @return array<int, string> identifiant → nom
     */
    public function options(string $section): array;
}
