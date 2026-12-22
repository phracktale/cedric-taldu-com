<?php

declare(strict_types=1);

namespace APress\Core\Editorial;

use APress\Core\Extension\Hooks;

/**
 * Modules de l'accueil disponibles : ceux du cœur et ceux des extensions, dans
 * l'ordre d'origine de l'accueil.
 */
final class HomeSections
{
    /** @var array<string, HomeSection> par nom */
    private readonly array $sections;

    /**
     * @param list<HomeSection> $extensions
     */
    public function __construct(array $extensions = [])
    {
        $sections = [];
        foreach ([...self::core(), ...$extensions] as $section) {
            $sections[$section->key] ??= $section;
        }
        uasort($sections, static fn (HomeSection $a, HomeSection $b): int => $a->position <=> $b->position);
        $this->sections = $sections;
    }

    public static function fromHooks(Hooks $hooks): self
    {
        return new self($hooks->homeSections());
    }

    /**
     * @return array<string, HomeSection> par nom
     */
    public function all(): array
    {
        return $this->sections;
    }

    public function find(string $key): ?HomeSection
    {
        return $this->sections[$key] ?? null;
    }

    public function ofBlock(string $type): ?HomeSection
    {
        foreach ($this->sections as $section) {
            if ($section->blockType === $type) {
                return $section;
            }
        }

        return null;
    }

    public function ofSetting(string $setting): ?HomeSection
    {
        foreach ($this->sections as $section) {
            if ($section->setting === $setting) {
                return $section;
            }
        }

        return null;
    }

    /**
     * @return list<string> types de blocs, qui prennent chacun toute la largeur
     */
    public function blockTypes(): array
    {
        return array_values(array_map(static fn (HomeSection $s): string => $s->blockType, $this->sections));
    }

    /**
     * Un accueil jamais composé montre tous les modules, dans leur ordre d'origine.
     *
     * @param  list<array<string, mixed>> $nodes
     * @return list<array<string, mixed>>
     */
    public function complete(array $nodes, PageRole $role): array
    {
        return $role !== PageRole::Home || $nodes !== [] ? $nodes : array_map(
            static fn (string $type): array => ['type' => $type, 'props' => []],
            $this->blockTypes(),
        );
    }

    /**
     * @return list<HomeSection>
     */
    private static function core(): array
    {
        $surtitre = ['Surtitre', 'text', HomeSection::SHORT];
        $titre = ['Titre', 'text', HomeSection::SHORT];
        $texte = ['Texte', 'textarea', HomeSection::LONG];

        return [
            new HomeSection('hero', 'accueil-banniere', 'Bannière d’accueil', 'home.hero', 10, [
                'eyebrow' => $surtitre,
                'title' => ['Titre principal (H1)', 'text', HomeSection::SHORT],
                'baseline' => ['Accroche', 'textarea', HomeSection::LONG],
            ], ['target' => null, 'style' => 'plein', 'label' => 'home.hero_cta'], illustration: 'hero'),
            // Retour client du 2026-09-29 : lanceur vers le livret sous le triptyque.
            new HomeSection('triptyque', 'triptyque', 'Triptyque', 'home.triptych', 30, [
                'eyebrow' => $surtitre,
                'title' => $titre,
                'intro' => ['Introduction', 'textarea', HomeSection::LONG],
            ], ['target' => 'booklet', 'style' => 'vide', 'label' => 'home.triptych_cta'], illustration: 'section-3'),
            new HomeSection('atelier', 'atelier', 'Atelier (portrait, bio)', 'home.studio', 60, [
                'eyebrow' => $surtitre,
                'title' => $titre,
                'lead' => ['Chapeau', 'textarea', HomeSection::LONG],
                'paragraphs' => ['Paragraphes (séparés par une ligne vide)', 'textarea', HomeSection::LONG * 3],
            ], ['target' => 'about', 'style' => 'vide', 'label' => 'home.studio_cta'], illustration: 'media-text'),
            new HomeSection('actus', 'derniers-articles', 'Dernières actus', 'home.news', 70, ['title' => $titre]),
            new HomeSection('contact', 'accueil-contact', 'Invitation à écrire', 'home.contact', 80, [
                'eyebrow' => $surtitre,
                'title' => $titre,
                'text' => $texte,
            ], ['target' => 'contact', 'style' => 'vide', 'label' => 'home.contact_cta'], illustration: 'cta'),
        ];
    }
}
