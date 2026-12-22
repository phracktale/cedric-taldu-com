<?php

declare(strict_types=1);

namespace APress\Core\Composition;

use InvalidArgumentException;

/**
 * Section liée à un champ de la page : titre, contenu, formulaire…
 */
final class SectionType
{
    /**
     * @param list<TemplateKind> $kinds       types de page qui proposent la section
     * @param list<TemplateKind> $requiredFor types de page où elle ne peut pas disparaître
     * @param string|null        $illustration vignette (BlockIllustrations::NAMES), celle du nom à défaut
     */
    public function __construct(
        public readonly string $name,
        public readonly string $label,
        public readonly array $kinds,
        public readonly array $requiredFor = [],
        public readonly ?string $illustration = null,
    ) {
        if (preg_match('/^[a-z][a-z0-9]*(?:-[a-z0-9]+)*$/D', $name) !== 1) {
            throw new InvalidArgumentException(sprintf('Nom de section invalide : « %s ».', $name));
        }
    }
}
