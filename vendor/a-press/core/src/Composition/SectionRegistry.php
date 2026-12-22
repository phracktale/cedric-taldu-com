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
    /** Garde-fou : une composition raisonnable. */
    private const MAX_ENTRIES = 200;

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
     * Composition valide pour ce type : sections inconnues retirées, chacune une
     * seule fois, blocs répétables, et sections obligatoires manquantes remises
     * à leur rang d'origine.
     *
     * @param array<mixed> $keys
     * @return list<string>
     */
    public function normalize(TemplateKind $kind, array $keys): array
    {
        $connues = $this->forKind($kind);
        $rang = array_flip(array_keys($connues));
        $composition = [];

        foreach (array_slice($keys, 0, self::MAX_ENTRIES) as $key) {
            if (!is_string($key)) {
                continue;
            }
            if (ContentBlock::idFromKey($key) !== null || (isset($connues[$key]) && !in_array($key, $composition, true))) {
                $composition[] = $key;
            }
        }

        foreach (array_keys($connues) as $name) {
            if (!$this->isRequired($kind, $name) || in_array($name, $composition, true)) {
                continue;
            }

            // Avant la première section présente de rang supérieur.
            $position = count($composition);
            foreach ($composition as $i => $autre) {
                if (($rang[$autre] ?? -1) > $rang[$name]) {
                    $position = $i;
                    break;
                }
            }
            array_splice($composition, $position, 0, [$name]);
        }

        return $composition;
    }
}
