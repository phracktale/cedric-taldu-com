<?php

declare(strict_types=1);

namespace APress\Core\Composition;

use InvalidArgumentException;

/**
 * Définition d'un type de bloc, déclarable par le cœur, le site ou une extension.
 *
 * Le schéma des props sert à la fois à l'éditeur, qui en tire le formulaire, et
 * à l'assainisseur, qui ne garde que les props déclarées. Le design n'est fait
 * que de listes fermées (choice()) : la première option est le défaut.
 *
 * @phpstan-type Schema array{type: string, label: string, options?: list<string>, labels?: array<string, string>, default?: string}
 */
final class BlockType
{
    /** Types de props que l'assainisseur sait ramener à une valeur sûre. */
    public const PROP_TYPES = ['string', 'richtext', 'select', 'url', 'image', 'media'];

    /**
     * @param string                $category rubrique de la palette
     * @param array<string, Schema> $schema   props, par nom
     * @param string|null           $parent   seul type où ce bloc se pose (une colonne dans des colonnes) ; absent alors de la palette
     * @param string|null           $illustration vignette (BlockIllustrations::NAMES), celle du nom à défaut
     */
    public function __construct(
        public readonly string $name,
        public readonly string $label,
        public readonly string $icon,
        public readonly string $category,
        public readonly array $schema,
        public readonly bool $allowChildren = false,
        public readonly BlockFamily $family = BlockFamily::Baked,
        public readonly ?string $parent = null,
        public readonly ?string $illustration = null,
    ) {
        if (preg_match('/^[a-z][a-z0-9]*(?:-[a-z0-9]+)*$/D', $name) !== 1) {
            throw new InvalidArgumentException(sprintf('Nom de type de bloc invalide : « %s ».', $name));
        }

        foreach ($schema as $prop => $definition) {
            if (!in_array($definition['type'], self::PROP_TYPES, true)) {
                throw new InvalidArgumentException(sprintf('Bloc « %s », prop « %s » : type inconnu.', $name, $prop));
            }
        }
    }

    /**
     * Liste fermée : la première option est le défaut.
     *
     * @param array<int|string, string> $labels valeur → libellé (une clef « 2 » devient un entier en PHP)
     * @return Schema
     */
    public static function choice(string $label, array $labels): array
    {
        $options = array_map('strval', array_keys($labels));

        return [
            'type' => 'select',
            'label' => $label,
            'options' => $options,
            'labels' => array_combine($options, array_values($labels)),
            'default' => $options[0] ?? '',
        ];
    }

    /**
     * Forme attendue par l'éditeur.
     *
     * @return array{label: string, icon: string, category: string, illustration: string, parent: string|null, allowChildren: bool, schema: array<string, Schema>}
     */
    public function toArray(): array
    {
        return [
            'label' => $this->label,
            'icon' => $this->icon,
            'category' => $this->category,
            'illustration' => BlockIllustrations::idFor($this->illustration ?? $this->name),
            'parent' => $this->parent,
            'allowChildren' => $this->allowChildren,
            'schema' => $this->schema,
        ];
    }
}
