<?php

declare(strict_types=1);

namespace APress\Core\Editorial;

/**
 * Module au contenu unique : réglé une fois pour tout le site (réglage
 * `home.*`), il se pose par son bloc où l'on veut et dit partout la même chose.
 *
 * Son gabarit est `partials/home/{key}`.
 */
final class HomeSection
{
    /** Longueurs maximales des champs. */
    public const SHORT = 300;
    public const LONG = 2000;

    /**
     * @param string $key          nom du module, dans l'adresse de son écran et de son gabarit
     * @param string $blockType    type du bloc dans une composition
     * @param string $setting      clef du réglage (« home.hero »)
     * @param int    $position     rang sur l'accueil d'origine
     * @param array<string, array{0: string, 1: string, 2: int}> $texts champs traduits : nom → [libellé, text|textarea, longueur]
     * @param array{target: string|null, style: string, label: string}|null $cta bouton par défaut ; cible null : la première proposée
     * @param string|null $picks   légende du choix de trois éléments, que l'extension fournit (HomeBlockData::options)
     * @param string $illustration vignette de la palette
     */
    public function __construct(
        public readonly string $key,
        public readonly string $blockType,
        public readonly string $label,
        public readonly string $setting,
        public readonly int $position,
        public readonly array $texts = [],
        public readonly ?array $cta = null,
        public readonly ?string $picks = null,
        public readonly string $illustration = 'children',
    ) {
    }

    /** Nom du contenu dans les données du gabarit : « hero » pour `home.hero`. */
    public function dataKey(): string
    {
        return str_replace('home.', '', $this->setting);
    }
}
