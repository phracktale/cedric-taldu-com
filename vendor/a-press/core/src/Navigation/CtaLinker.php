<?php

declare(strict_types=1);

namespace APress\Core\Navigation;

use APress\Core\Editorial\HomeSectionForm;
use APress\Core\I18n\Locale;
use APress\Core\I18n\UrlGenerator;

/**
 * Traduit la cible d'un {@see Cta} en URL, préfixe de chemin compris.
 *
 * Aucune URL n'est écrite en dur : les cibles passent par les routes, et un
 * chemin interne saisi à la main reçoit le préfixe comme le reste du site.
 */
final class CtaLinker
{
    public function __construct(
        private readonly UrlGenerator $url,
        private readonly LinkDirectory $links,
        private readonly HomeSectionForm $form,
    ) {
    }

    /**
     * Bouton décrit par un réglage (`fr`/`en` : libellé, `common.cta` : cible…),
     * prêt à rendre, ou null s'il est désactivé.
     *
     * @param array<string, mixed> $document réglage complet
     * @return array{cta: Cta, href: string}|null
     */
    public function fromSetting(string $section, array $document, Locale $locale, string $fallbackLabel): ?array
    {
        $reglage = $this->form->ctaCommon($section, $document);

        if (!$reglage['enabled']) {
            return null;
        }

        $partie = $document[$locale->value] ?? $document[Locale::reference()->value] ?? [];
        $libelle = is_array($partie) && is_string($partie['cta'] ?? null) ? trim($partie['cta']) : '';
        $cta = Cta::fromStored($reglage, $libelle !== '' ? $libelle : $fallbackLabel, $this->links->buttons());

        return $cta === null ? null : ['cta' => $cta, 'href' => $this->href($cta, $locale)];
    }

    public function href(Cta $cta, Locale $locale): string
    {
        if ($cta->target === Cta::URL && $cta->url !== null) {
            return str_starts_with($cta->url, '/') ? $this->url->path($cta->url) : $cta->url;
        }

        $cible = $cta->target === Cta::ITEM
            ? $this->links->find(Cta::ITEM . ':' . $cta->categoryId)
            : $this->links->button($cta->target);

        // Élément dépublié depuis, ou adresse refusée : la première destination.
        $cible ??= $this->links->button((string) array_key_first($this->links->buttons()));

        return $cible === null
            ? $this->url->route('home', ['locale' => $locale->value])
            : LinkDirectory::href($cible, $this->url, $locale);
    }
}
