<?php

declare(strict_types=1);

namespace APress\Core\Editorial;

use APress\Core\Composition\TemplateKind;
use APress\Core\I18n\Locale;
use APress\Core\Slug;
use APress\Core\I18n\Translations;

/**
 * Une page du site (01-modele §6, 04-back-office §9, spec 12).
 *
 * Huit pages ont un code qui ne change jamais — `home`, `news`, `contact`,
 * `about`, `booklet`, `legal`, `privacy`, `terms` — et une route à elles. Les
 * autres, créées en back-office, n'en ont pas : leur slug fait leur adresse, sous
 * Actus pour une actu. Toute page peut porter un PDF
 * (`attachmentPath`), servi par un contrôleur, jamais par un chemin du client.
 */
final class Page
{
    /**
     * @param Translations<PageTranslation> $translations
     */
    public function __construct(
        public readonly int $id,
        public readonly ?string $code,
        public readonly ?int $coverMediaId,
        public readonly ?string $attachmentPath,
        public readonly Translations $translations,
        public readonly TemplateKind $kind = TemplateKind::Page,
        public readonly ?int $parentId = null,
        public readonly ?string $parentCode = null,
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

    public function body(Locale $locale): ?string
    {
        return $this->translations->for($locale)->body;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function composition(Locale $locale): array
    {
        return PageComposition::nodes($this->translations->for($locale)->blocksJson, $this->role());
    }

    public function isTranslatedIn(Locale $locale): bool
    {
        return $this->translations->isAvailableIn($locale);
    }

    public function hasAttachment(): bool
    {
        return $this->attachmentPath !== null && $this->attachmentPath !== '';
    }

    public function role(): PageRole
    {
        return PageRole::of($this->code, $this->parentCode);
    }

    public function metaTitle(Locale $locale): ?string
    {
        return self::filled($this->translations->for($locale)->metaTitle);
    }

    public function metaDescription(Locale $locale): ?string
    {
        return self::filled($this->translations->for($locale)->metaDescription);
    }

    public function routeName(): string
    {
        return $this->role()->routeName($this->code);
    }

    /**
     * Paramètres de sa route, hors langue.
     *
     * @return array<string, string>
     */
    public function routeParameters(Locale $locale): array
    {
        return $this->code === null ? ['slug' => $this->slug($locale)->value] : [];
    }

    /** Nom de son document PDF dans l'adresse : `booklet`, ou `page-12`. */
    public function documentKey(): string
    {
        return self::documentKeyOf($this->id, $this->code);
    }

    public static function documentKeyOf(int $id, ?string $code): string
    {
        return $code ?? 'page-' . $id;
    }

    private static function filled(?string $value): ?string
    {
        return $value === null || trim($value) === '' ? null : $value;
    }
}
