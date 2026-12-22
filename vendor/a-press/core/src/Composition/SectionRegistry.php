<?php

declare(strict_types=1);

namespace APress\Core\Composition;

use LogicException;

/**
 * Sections proposées par type de page. CoreSections y inscrit les sections
 * universelles, le site ajoute les siennes.
 */
final class SectionRegistry
{
    /** @var array<string, SectionType> */
    private array $sections = [];

    public function register(SectionType $section): void
    {
        if (isset($this->sections[$section->name])) {
            throw new LogicException(sprintf('Section « %s » déclarée deux fois.', $section->name));
        }

        $this->sections[$section->name] = $section;
    }

    /**
     * @return array<string, SectionType> dans l'ordre de déclaration
     */
    public function forKind(TemplateKind $kind): array
    {
        return array_filter($this->sections, static fn (SectionType $s): bool => in_array($kind, $s->kinds, true));
    }

    public function isRequired(TemplateKind $kind, string $name): bool
    {
        return in_array($kind, $this->sections[$name]->requiredFor ?? [], true);
    }

    /**
     * Sections posables, telles que l'éditeur les attend.
     *
     * @return list<array{nom: string, libelle: string, obligatoire: bool, illustration: string}>
     */
    public function toArray(TemplateKind $kind): array
    {
        return array_values(array_map(fn (SectionType $section): array => [
            'nom' => $section->name,
            'libelle' => $section->label,
            'obligatoire' => $this->isRequired($kind, $section->name),
            'illustration' => BlockIllustrations::idFor($section->illustration ?? $section->name),
        ], $this->forKind($kind)));
    }
}
