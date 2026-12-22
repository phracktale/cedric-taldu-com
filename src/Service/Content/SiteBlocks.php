<?php

declare(strict_types=1);

namespace App\Service\Content;

use APress\Core\Composition\BlockRegistry;
use APress\Core\Composition\BlockType;
use APress\Core\Composition\CoreBlocks;
use APress\Core\Extension\Hooks;
use APress\Core\LoggerInterface;
use App\Domain\Editorial\HomeBlock;

/**
 * Blocs disponibles sur ce site : ceux du cœur A-Press, ceux que le site
 * déclare, puis ceux de ses extensions actives.
 */
final class SiteBlocks
{
    /** Vignettes du cœur les plus proches de chaque module. */
    private const ILLUSTRATIONS = [
        'hero' => 'hero',
        'vitrine' => 'columns',
        'triptyque' => 'section-3',
        'galeries' => 'children',
        'boutique' => 'cta',
        'atelier' => 'media-text',
        'actus' => 'children',
        'contact' => 'cta',
    ];

    public static function registry(Hooks $hooks, LoggerInterface $logger): BlockRegistry
    {
        $registry = CoreBlocks::registry();

        // Réglée dans Modules › Carte interactive (retours du 2026-09-25).
        $registry->register(new BlockType('map', 'Carte interactive', '⌖', 'dynamique', [
            'height' => BlockType::choice('Hauteur', ['medium' => 'Moyenne', 'small' => 'Basse', 'large' => 'Haute']),
        ]));

        // Modules de l'accueil (spec 12, lot T5) : aucun champ dans la composition,
        // leur contenu se règle une fois pour tout le site.
        foreach (HomeBlock::TYPES as $type => $section) {
            $registry->register(new BlockType($type, HomeBlock::LABELS[$section], '▤', 'dynamique', [], illustration: self::ILLUSTRATIONS[$section]));
        }

        // L'appel à l'action du cœur, dont le bouton mène ici à la galerie.
        $cta = $registry->presets()['cta'];
        $registry->addPreset('cta', $cta['label'], self::withButtonUrl($cta['blocks'], '/fr/galerie'));

        $registry->adopt($hooks->blockTypes(), $logger);

        return $registry;
    }

    /**
     * @param list<array<string, mixed>> $blocks
     * @return list<array<string, mixed>>
     */
    private static function withButtonUrl(array $blocks, string $url): array
    {
        return array_map(static function (array $block) use ($url): array {
            if ($block['type'] === 'button' && is_array($block['props'] ?? null)) {
                $block['props']['url'] = $url;
            }
            if (is_array($block['children'] ?? null)) {
                /** @var list<array<string, mixed>> $children */
                $children = $block['children'];
                $block['children'] = self::withButtonUrl($children, $url);
            }

            return $block;
        }, $blocks);
    }
}
