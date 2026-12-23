<?php

declare(strict_types=1);

namespace APress\Galerie\Domain;

use APress\Core\I18n\Locale;
use APress\Core\Slug;
use APress\Core\I18n\Translations;

/**
 * Rubrique : famille technique d'œuvres — Encres, Peintures, et d'autres a
 * venir (00-perimetre §2).
 *
 * Extensible sans developpement : c'est ce qui rend le menu Galerie et le
 * module 4 de l'accueil dynamiques (02-front-public §1 et §2). Aucune rubrique
 * n'est ecrite en dur nulle part.
 */
final class Category
{
    /**
     * @param Translations<CategoryTranslation> $translations
     */
    public function __construct(
        public readonly int $id,
        public readonly ?int $coverMediaId,
        public readonly int $position,
        public readonly Translations $translations,
    ) {
    }

    public function title(Locale $locale): string
    {
        return $this->translations->for($locale)->title;
    }

    public function slug(Locale $locale): Slug
    {
        return $this->translations->for($locale)->slug;
    }

    public function eyebrow(Locale $locale): ?string
    {
        return $this->translations->for($locale)->eyebrow;
    }

    public function description(Locale $locale): ?string
    {
        return $this->translations->for($locale)->description;
    }

    /**
     * 02-front-public §5 : bande « methode » en bas de la page rubrique, texte
     * libre et facultatif. HTML deja assaini a l'ecriture.
     */
    public function methodText(Locale $locale): ?string
    {
        return $this->translations->for($locale)->methodText;
    }

    public function isTranslatedIn(Locale $locale): bool
    {
        return $this->translations->isAvailableIn($locale);
    }

    /**
     * 02-front-public §3 : le bandeau de couverture s'affiche selon la presence
     * du media.
     */
    public function hasCover(): bool
    {
        return $this->coverMediaId !== null;
    }

    /**
     * @param string $siteName nom de l'artiste (Paramètres › Global)
     */
    public function metaTitle(Locale $locale, string $siteName): string
    {
        $translation = $this->translations->for($locale);

        return $translation->metaTitle ?? $translation->title . ($siteName === '' ? '' : ' — ' . $siteName);
    }
}
