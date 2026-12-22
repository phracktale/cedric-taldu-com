<?php

declare(strict_types=1);

namespace APress\Core\Navigation;

use APress\Core\I18n\Locale;
use APress\Core\I18n\UrlGenerator;

/**
 * Toutes les destinations du site : celles des extensions, puis celles du cœur.
 * Lues une fois, au premier menu ou bouton rendu.
 */
final class LinkDirectory
{
    /** @var array<string, LinkTarget>|null par clef */
    private ?array $targets = null;

    /**
     * @param iterable<LinkTargets> $sources
     */
    public function __construct(private readonly iterable $sources)
    {
    }

    /**
     * @return array<string, LinkTarget>
     */
    public function all(): array
    {
        if ($this->targets === null) {
            $this->targets = [];
            foreach ($this->sources as $source) {
                foreach ($source->targets() as $target) {
                    $this->targets[$target->key] ??= $target;
                }
            }
        }

        return $this->targets;
    }

    public function find(string $key): ?LinkTarget
    {
        return $this->all()[$key] ?? null;
    }

    /**
     * Palette des menus : rubrique → destinations.
     *
     * @return array<string, list<LinkTarget>>
     */
    public function groups(): array
    {
        $groupes = [];
        foreach ($this->all() as $target) {
            $groupes[$target->group][] = $target;
        }

        return $groupes;
    }

    /**
     * Cibles proposées à un bouton : nom stocké → libellé. La première est celle
     * d'un bouton sans cible valable.
     *
     * @return array<string, string>
     */
    public function buttons(): array
    {
        $boutons = [];
        $aPreciser = [];
        foreach ($this->all() as $target) {
            if ($target->button !== null && $target->buttonChoice === null) {
                $boutons[$target->button] = $target->buttonLabel ?? $target->label;
            } elseif ($target->button !== null) {
                $aPreciser[$target->button] = $target->buttonChoice;
            }
        }

        return [...$boutons, ...$aPreciser, Cta::URL => 'Adresse libre'];
    }

    /**
     * Éléments qui précisent une cible (« Une galerie précise »).
     *
     * @return array<int, string> identifiant → nom
     */
    public function buttonItems(): array
    {
        $elements = [];
        foreach ($this->all() as $target) {
            if ($target->button === Cta::ITEM && $target->buttonChoice !== null) {
                $elements[(int) $target->ref()] = $target->label;
            }
        }

        return $elements;
    }

    public function button(string $name): ?LinkTarget
    {
        foreach ($this->all() as $target) {
            if ($target->button === $name && $target->buttonChoice === null) {
                return $target;
            }
        }

        return null;
    }

    /** Menu principal d'un site qui n'a pas composé le sien. */
    public function defaultMain(): NavMenu
    {
        return $this->ranked(static fn (LinkTarget $t): ?int => $t->inMain);
    }

    public function defaultFooter(): NavMenu
    {
        return $this->ranked(static fn (LinkTarget $t): ?int => $t->inFooter);
    }

    /**
     * @param callable(LinkTarget): (int|null) $rang
     */
    private function ranked(callable $rang): NavMenu
    {
        $cibles = array_filter($this->all(), static fn (LinkTarget $t): bool => $rang($t) !== null);
        uasort($cibles, static fn (LinkTarget $a, LinkTarget $b): int => $rang($a) <=> $rang($b));

        return NavMenu::of(array_values(array_map(
            static fn (LinkTarget $t): array => ['type' => $t->type(), 'ref' => $t->ref()],
            $cibles,
        )), array_keys($cibles));
    }

    public static function href(LinkTarget $target, UrlGenerator $url, Locale $locale): string
    {
        return $url->route($target->route, [...($target->parameters[$locale->value] ?? []), 'locale' => $locale->value]);
    }
}
