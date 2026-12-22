<?php

declare(strict_types=1);

namespace APress\Core\Composition;

/**
 * Valide une composition reçue d'un formulaire, pour un type de page.
 *
 * Les blocs suivent les règles de BlockSanitizer. S'y ajoutent celles des nœuds
 * propres aux templates : une section du type, une seule fois dans tout l'arbre ;
 * un bloc de bibliothèque existant, autant de fois qu'on veut ; et les sections
 * obligatoires absentes, remises à la racine, à leur rang d'origine.
 */
final class CompositionSanitizer
{
    public function __construct(
        private readonly BlockSanitizer $blocks,
        private readonly SectionRegistry $sections,
        private readonly BlockLibrary $library,
    ) {
    }

    /**
     * @param  array<mixed> $nodes
     * @return list<array<string, mixed>>
     */
    public function sanitize(TemplateKind $kind, array $nodes): array
    {
        $connues = $this->sections->forKind($kind);
        $bibliotheque = $this->library->findByIds(Composition::libraryIds($nodes));
        $posees = [];

        $propres = $this->blocks->sanitizeTree(
            Composition::fromStored($nodes),
            static function (array $noeud) use ($connues, $bibliotheque, &$posees): ?array {
                $id = Composition::libraryIdOf($noeud);
                if ($id !== null) {
                    return isset($bibliotheque[$id]) ? Composition::library($id) : null;
                }

                $section = Composition::fieldOf($noeud);
                if ($section === null || !isset($connues[$section]) || isset($posees[$section])) {
                    return null;
                }
                $posees[$section] = true;

                return Composition::field($section);
            },
        );

        return $this->withRequired($kind, $propres);
    }

    /**
     * @param  list<array<string, mixed>> $nodes
     * @return list<array<string, mixed>>
     */
    private function withRequired(TemplateKind $kind, array $nodes): array
    {
        $noms = array_keys($this->sections->forKind($kind));
        $rang = array_flip($noms);

        foreach ($noms as $nom) {
            if (!$this->sections->isRequired($kind, $nom) || in_array($nom, Composition::fields($nodes), true)) {
                continue;
            }

            // Avant le premier nœud qui porte une section de rang supérieur.
            $position = count($nodes);
            foreach ($nodes as $i => $noeud) {
                foreach (Composition::fields([$noeud]) as $autre) {
                    if ($rang[$autre] > $rang[$nom]) {
                        $position = $i;
                        break 2;
                    }
                }
            }
            array_splice($nodes, $position, 0, [Composition::field($nom)]);
        }

        return $nodes;
    }
}
