<?php

declare(strict_types=1);

namespace APress\Core\Editorial;

use APress\Core\Composition\BlockRegistry;
use APress\Core\Composition\BlockType;
use APress\Core\Composition\CoreBlocks;
use APress\Core\Extension\Hooks;
use APress\Core\LoggerInterface;

/**
 * Blocs disponibles sur ce site : ceux du cœur, les modules de l'accueil, puis
 * ceux des extensions actives.
 */
final class SiteBlocks
{
    public static function registry(Hooks $hooks, LoggerInterface $logger): BlockRegistry
    {
        $registry = CoreBlocks::registry();

        // Réglée dans Modules › Carte interactive (retours du 2026-09-25).
        $registry->register(new BlockType('map', 'Carte interactive', '⌖', 'dynamique', [
            'height' => BlockType::choice('Hauteur', ['medium' => 'Moyenne', 'small' => 'Basse', 'large' => 'Haute']),
        ]));

        // Modules de l'accueil (spec 12, lot T5) : aucun champ dans la composition,
        // leur contenu se règle une fois pour tout le site.
        foreach (HomeSections::fromHooks($hooks)->all() as $section) {
            $registry->register(new BlockType($section->blockType, $section->label, '▤', 'dynamique', [], illustration: $section->illustration));
        }

        foreach ($hooks->blockPresets() as $name => $preset) {
            $registry->addPreset($name, $preset['label'], $preset['blocks']);
        }

        $registry->adopt($hooks->blockTypes(), $logger);

        return $registry;
    }
}
