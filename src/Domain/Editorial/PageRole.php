<?php

declare(strict_types=1);

namespace App\Domain\Editorial;

use APress\Core\Composition\Composition;

/**
 * Ce qu'une page est pour le site (spec 12, lot T5). Accueil, Actus et Contact
 * ont leur route et leur mise en page ; une page rangée sous Actus est une actu ;
 * toutes les autres sont ordinaires.
 */
enum PageRole
{
    case Standard;
    case Home;
    case News;
    case Contact;
    case Article;

    public static function of(?string $code, ?string $parentCode): self
    {
        return match (true) {
            $code === 'home' => self::Home,
            $code === 'news' => self::News,
            $code === 'contact' => self::Contact,
            $code === null && $parentCode === 'news' => self::Article,
            default => self::Standard,
        };
    }

    public function routeName(?string $code): string
    {
        return match ($this) {
            self::Home => 'home',
            self::News => 'blog.index',
            self::Contact => 'contact.form',
            self::Article => 'blog.show',
            self::Standard => $code === null ? 'page.show' : 'page.' . $code,
        };
    }

    /**
     * Mise en page d'origine, autour des blocs d'une composition sans section.
     *
     * @param  list<array<string, mixed>> $blocks
     * @return list<array<string, mixed>>
     */
    public function layout(array $blocks): array
    {
        $sections = static fn (string ...$noms): array => array_map(Composition::field(...), array_values($noms));

        return match ($this) {
            self::Home => $blocks !== [] ? $blocks : array_map(
                static fn (string $type): array => ['type' => $type, 'props' => []],
                array_keys(HomeBlock::TYPES),
            ),
            self::News => [...$sections('header', 'children'), ...$blocks],
            self::Contact => [...$sections('header', 'body'), ...$blocks, ...$sections('form', 'map', 'rgpd')],
            self::Article => [...$sections('breadcrumb', 'header', 'cover', 'body'), ...$blocks, ...$sections('pdf', 'cta', 'back')],
            self::Standard => [...$sections('header', 'cover', 'body'), ...$blocks, ...$sections('pdf')],
        };
    }
}
