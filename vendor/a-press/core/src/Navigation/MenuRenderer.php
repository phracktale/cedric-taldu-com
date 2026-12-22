<?php

declare(strict_types=1);

namespace APress\Core\Navigation;

use APress\Core\I18n\Locale;
use APress\Core\I18n\Translator;
use APress\Core\I18n\UrlGenerator;

/**
 * Traduit un menu composé (NavMenu) en liens prêts à rendre (retours du
 * 2026-09-25) : adresse (préfixe compris), libellé dans la langue, et repère de
 * la partie du site pour signaler l'entrée active.
 *
 * Une entrée dont la cible a disparu (page dépubliée, aucune actu) est omise.
 */
final class MenuRenderer
{
    public function __construct(
        private readonly UrlGenerator $url,
        private readonly Translator $translator,
        private readonly LinkDirectory $links,
    ) {
    }

    /**
     * @return list<array{key: string, href: string, label: string, section: string|null, dropdown: bool}>
     */
    public function resolve(NavMenu $menu, Locale $locale): array
    {
        $liens = [];

        foreach ($menu->items() as $item) {
            $perso = $item['labels'][$locale->value] !== '' ? $item['labels'][$locale->value] : $item['labels']['fr'];

            if ($item['type'] === NavMenu::LINK) {
                $url = (string) $item['url'];
                $liens[] = [
                    'key' => $item['key'],
                    'href' => str_starts_with($url, '/') ? $this->url->path($url) : $url,
                    'label' => $perso,
                    'section' => null,
                    'dropdown' => false,
                ];
                continue;
            }

            $cible = $this->links->find($item['key']);
            if ($cible === null || !$cible->visible) {
                continue;
            }

            $liens[] = [
                'key' => $cible->key,
                'href' => LinkDirectory::href($cible, $this->url, $locale),
                'label' => $perso !== '' ? $perso : $this->title($cible, $locale),
                'section' => $cible->section,
                'dropdown' => $cible->dropdown,
            ];
        }

        return $liens;
    }

    private function title(LinkTarget $target, Locale $locale): string
    {
        return is_string($target->title) ? $this->translator->tRaw($target->title, $locale) : ($target->title)($locale);
    }
}
