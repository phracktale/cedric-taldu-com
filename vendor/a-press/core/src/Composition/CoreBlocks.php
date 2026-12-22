<?php

declare(strict_types=1);

namespace APress\Core\Composition;

/**
 * Blocs universels livrés avec A-Press : ceux dont tout site a besoin, sans rien
 * supposer de ses contenus. Un bloc propre à un site se déclare dans ce site.
 */
final class CoreBlocks
{
    private const HAUTEURS = ['medium' => 'Moyenne', 'small' => 'Basse', 'large' => 'Haute', 'full' => 'Plein écran'];
    private const ALIGNEMENTS = ['center' => 'Centré', 'left' => 'À gauche', 'right' => 'À droite'];
    private const VOILES = ['dark' => 'Voile sombre', 'light' => 'Voile clair', 'none' => 'Aucun voile'];
    private const TONS_TEXTE = ['light' => 'Texte clair', 'dark' => 'Texte foncé'];

    public static function registry(): BlockRegistry
    {
        $registry = new BlockRegistry();

        foreach (self::types() as $type) {
            $registry->register($type);
        }
        foreach (self::presets() as $key => $preset) {
            $registry->addPreset($key, $preset['label'], $preset['blocks']);
        }

        return $registry;
    }

    /**
     * @return list<BlockType>
     */
    private static function types(): array
    {
        return [
            new BlockType('text', 'Texte', 'T', 'base', ['content' => ['type' => 'richtext', 'label' => 'Contenu']]),
            new BlockType('heading', 'Titre', 'H', 'base', [
                'text' => ['type' => 'string', 'label' => 'Texte', 'default' => 'Titre de section'],
                'level' => BlockType::choice('Niveau', ['2' => 'Titre (h2)', '3' => 'Sous-titre (h3)', '4' => 'Intertitre (h4)']),
            ]),
            new BlockType('image', 'Image', 'I', 'base', [
                // Image de la médiathèque, rendue en <picture> responsive.
                'media' => ['type' => 'media', 'label' => 'Image de la médiathèque'],
                // Adresse directe : repli historique, sans dérivés.
                'src' => ['type' => 'image', 'label' => 'ou adresse d’une image'],
                'alt' => ['type' => 'string', 'label' => 'Texte alternatif'],
                'caption' => ['type' => 'string', 'label' => 'Légende'],
            ]),
            new BlockType('media-text', 'Texte + image', '▣', 'base', [
                'media' => ['type' => 'media', 'label' => 'Image de la médiathèque'],
                'content' => ['type' => 'richtext', 'label' => 'Texte'],
                'position' => BlockType::choice('Image', ['left' => 'Image à gauche', 'right' => 'Image à droite']),
                'ratio' => BlockType::choice('Proportions', ['1-1' => 'Moitié / moitié', '1-2' => 'Image 1/3, texte 2/3', '2-1' => 'Image 2/3, texte 1/3']),
            ]),
            new BlockType('hero', 'Bannière (hero)', '▭', 'base', [
                'media' => ['type' => 'media', 'label' => 'Image de fond'],
                'title' => ['type' => 'string', 'label' => 'Titre', 'default' => 'Titre de la bannière'],
                'titleLevel' => BlockType::choice('Niveau du titre', ['2' => 'Titre de section (h2)', '1' => 'Titre principal de la page (h1)']),
                'text' => ['type' => 'richtext', 'label' => 'Texte'],
                'buttonLabel' => ['type' => 'string', 'label' => 'Texte du bouton'],
                'buttonUrl' => ['type' => 'url', 'label' => 'Lien du bouton'],
                'height' => BlockType::choice('Hauteur', self::HAUTEURS),
                'align' => BlockType::choice('Alignement', self::ALIGNEMENTS),
                'overlay' => BlockType::choice('Voile sur l’image', self::VOILES),
                'tone' => BlockType::choice('Couleur du texte', self::TONS_TEXTE),
            ]),
            new BlockType('quote', 'Citation', 'Q', 'base', [
                'text' => ['type' => 'string', 'label' => 'Citation'],
                'author' => ['type' => 'string', 'label' => 'Auteur'],
                'source' => ['type' => 'string', 'label' => 'Source'],
            ]),
            new BlockType('divider', 'Séparateur', '—', 'base', [
                'style' => BlockType::choice('Style', ['line' => 'Filet', 'dots' => 'Pointillés', 'space' => 'Espace vide']),
            ]),
            new BlockType('button', 'Bouton', 'B', 'base', [
                'label' => ['type' => 'string', 'label' => 'Texte', 'default' => 'En savoir plus'],
                'url' => ['type' => 'url', 'label' => 'Lien'],
                'variant' => BlockType::choice('Style', ['primary' => 'Plein', 'secondary' => 'Secondaire', 'outline' => 'Contour']),
                'align' => BlockType::choice('Alignement', self::ALIGNEMENTS),
            ]),
            new BlockType('columns', 'Colonnes', 'C', 'structure', [
                'count' => BlockType::choice('Colonnes', ['2' => '2 colonnes', '3' => '3 colonnes', '4' => '4 colonnes']),
                'ratio' => BlockType::choice('Proportions (2 colonnes)', ['equal' => 'Égales', '2-1' => '2/3 – 1/3', '1-2' => '1/3 – 2/3']),
                'gap' => BlockType::choice('Espacement', ['md' => 'Moyen', 'sm' => 'Serré', 'lg' => 'Large']),
            ], allowChildren: true),
            // Cellule de « Colonnes » : elle accueille autant d'éléments qu'on veut.
            new BlockType('column', 'Colonne', '|', 'structure', [], allowChildren: true, parent: 'columns'),
            new BlockType('section', 'Section', 'S', 'structure', [
                'padding' => BlockType::choice('Marges intérieures', ['md' => 'Moyennes', 'none' => 'Aucune', 'sm' => 'Petites', 'lg' => 'Grandes', 'xl' => 'Très grandes']),
                'maxWidth' => BlockType::choice('Largeur', ['prose' => 'Texte (étroite)', 'content' => 'Contenu', 'wide' => 'Large', 'full' => 'Pleine largeur']),
                'background' => BlockType::choice('Fond', ['none' => 'Aucun', 'paper' => 'Papier chaud', 'light' => 'Mur clair', 'dark' => 'Encre (sombre)', 'accent' => 'Couleur d’accent']),
                'backgroundMedia' => ['type' => 'media', 'label' => 'Image de fond'],
                'overlay' => BlockType::choice('Voile sur l’image', ['none' => 'Aucun voile', 'dark' => 'Voile sombre', 'light' => 'Voile clair']),
                'tone' => BlockType::choice('Couleur du texte', ['auto' => 'Selon le fond', 'light' => 'Texte clair', 'dark' => 'Texte foncé']),
                'align' => BlockType::choice('Alignement du texte', ['left' => 'À gauche', 'center' => 'Centré']),
            ], allowChildren: true),
        ];
    }

    /**
     * Modèles de section prêts à insérer, faits des blocs ci-dessus.
     *
     * @return array<string, array{label: string, blocks: list<array<string, mixed>>}>
     */
    private static function presets(): array
    {
        $texte = static fn (string $html): array => ['type' => 'text', 'props' => ['content' => $html]];
        $titre = static fn (string $t): array => ['type' => 'heading', 'props' => ['text' => $t, 'level' => '2']];
        $section = static fn (array $props, array $enfants): array => [
            'type' => 'section',
            'props' => [...['padding' => 'md', 'maxWidth' => 'content'], ...$props],
            'children' => $enfants,
        ];
        $colonnes = static fn (string $nb, array $enfants): array => [
            'type' => 'columns', 'props' => ['count' => $nb, 'ratio' => 'equal', 'gap' => 'md'],
            'children' => array_map(static fn (array $enfant): array => ['type' => 'column', 'props' => [], 'children' => [$enfant]], $enfants),
        ];

        return [
            'hero' => ['label' => 'Bannière avec image', 'blocks' => [[
                'type' => 'hero',
                'props' => ['title' => 'Titre de la bannière', 'text' => '<p>Une phrase d’accroche.</p>', 'height' => 'medium', 'align' => 'center', 'overlay' => 'dark', 'tone' => 'light'],
            ]]],
            'section-1' => ['label' => 'Section 1 colonne', 'blocks' => [
                $section([], [$titre('Titre de section'), $texte('<p>Votre texte.</p>')]),
            ]],
            'section-2' => ['label' => 'Section 2 colonnes', 'blocks' => [
                $section([], [$colonnes('2', [$texte('<p>Colonne de gauche.</p>'), $texte('<p>Colonne de droite.</p>')])]),
            ]],
            'section-3' => ['label' => 'Section 3 colonnes', 'blocks' => [
                $section([], [$colonnes('3', [$texte('<p>Première colonne.</p>'), $texte('<p>Deuxième colonne.</p>'), $texte('<p>Troisième colonne.</p>')])]),
            ]],
            'media-text' => ['label' => 'Texte + image', 'blocks' => [[
                'type' => 'media-text',
                'props' => ['content' => '<p>Votre texte, à côté de l’image.</p>', 'position' => 'left', 'ratio' => '1-1'],
            ]]],
            'cta' => ['label' => 'Appel à l’action', 'blocks' => [
                $section(['background' => 'paper', 'align' => 'center'], [
                    $titre('Un titre qui donne envie'),
                    $texte('<p>Une phrase pour convaincre.</p>'),
                    ['type' => 'button', 'props' => ['label' => 'Découvrir', 'url' => '', 'variant' => 'primary', 'align' => 'center']],
                ]),
            ]],
        ];
    }
}
