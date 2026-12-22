<?php

declare(strict_types=1);

namespace APress\Core\Composition;

use APress\Core\LoggerInterface;
use APress\Core\LogLevel;
use LogicException;

/**
 * Types de blocs et modèles de section disponibles sur ce site.
 *
 * Source unique pour l'éditeur, l'assainisseur et le rendu. CoreBlocks y inscrit
 * les types universels ; le site ajoute les siens par register(), et ceux de ses
 * extensions (Hooks::addBlockType()) par adopt().
 *
 * @phpstan-import-type Schema from BlockType
 */
final class BlockRegistry
{
    /** Rubriques de la palette livrées avec le cœur, dans leur ordre d'affichage. */
    private const CATEGORIES = ['structure' => 'Structure', 'base' => 'Blocs', 'dynamique' => 'Contenus du site'];

    /** @var array<string, BlockType> */
    private array $types = [];

    /** @var array<string, array{label: string, blocks: list<array<string, mixed>>}> */
    private array $presets = [];

    public function register(BlockType $type): void
    {
        if ($this->has($type->name)) {
            throw new LogicException(sprintf('Type de bloc « %s » déclaré deux fois.', $type->name));
        }

        $this->types[$type->name] = $type;
    }

    /**
     * Types venus des extensions. Un nom déjà pris est ignoré et journalisé :
     * une extension ne remplace pas un bloc existant et ne fait pas tomber le site.
     *
     * @param list<BlockType> $types
     */
    public function adopt(array $types, LoggerInterface $logger): void
    {
        foreach ($types as $type) {
            if ($this->has($type->name)) {
                $logger->log(LogLevel::Warning, 'Type de bloc déjà déclaré, ignoré.', ['type' => $type->name]);
                continue;
            }

            $this->register($type);
        }
    }

    public function has(string $type): bool
    {
        return isset($this->types[$type]);
    }

    public function definition(string $type): ?BlockType
    {
        return $this->types[$type] ?? null;
    }

    /**
     * @return array<string, BlockType> dans l'ordre de déclaration
     */
    public function all(): array
    {
        return $this->types;
    }

    /**
     * Définitions au format de l'éditeur.
     *
     * @return array<string, array{label: string, icon: string, category: string, illustration: string, parent: string|null, allowChildren: bool, schema: array<string, Schema>}>
     */
    public function toArray(): array
    {
        return array_map(static fn (BlockType $type): array => $type->toArray(), $this->types);
    }

    /**
     * Rubriques de la palette qui ont au moins un bloc : clef → libellé.
     *
     * @return array<string, string>
     */
    public function categories(): array
    {
        $presentes = [];
        foreach ($this->types as $type) {
            $presentes[$type->category] = self::CATEGORIES[$type->category] ?? mb_convert_case($type->category, MB_CASE_TITLE);
        }

        return [...array_intersect_key(self::CATEGORIES, $presentes), ...$presentes];
    }

    /**
     * Modèle de section prêt à insérer. Un site remplace un modèle du cœur en
     * reprenant sa clef.
     *
     * @param list<array<string, mixed>> $blocks blocs sans identifiant : l'assainisseur en forge un
     */
    public function addPreset(string $key, string $label, array $blocks): void
    {
        $this->presets[$key] = ['label' => $label, 'blocks' => $blocks];
    }

    /**
     * @return array<string, array{label: string, blocks: list<array<string, mixed>>}>
     */
    public function presets(): array
    {
        return $this->presets;
    }

    /**
     * Identifiants des médias cités par les props de type « media », enfants
     * compris : à charger en une requête avant le rendu.
     *
     * @param list<Block> $blocks
     * @return list<int>
     */
    public function mediaIdsIn(array $blocks): array
    {
        $ids = [];

        foreach ($blocks as $block) {
            foreach ($this->definition($block->type)->schema ?? [] as $prop => $schema) {
                $media = $block->text($prop);

                if ($schema['type'] === 'media' && ctype_digit($media) && (int) $media > 0) {
                    $ids[] = (int) $media;
                }
            }

            $ids = [...$ids, ...$this->mediaIdsIn($block->children)];
        }

        return array_values(array_unique($ids));
    }
}
