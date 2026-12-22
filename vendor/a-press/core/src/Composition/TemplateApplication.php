<?php

declare(strict_types=1);

namespace APress\Core\Composition;

use APress\Core\RandomInterface;

/**
 * Applique une template à une page.
 *
 * La page reçoit une COPIE complète : ses blocs portent leurs propres
 * identifiants et les blocs de bibliothèque y sont recopiés. Modifier ensuite la
 * template, ou l'un de ces blocs, ne change donc rien à la page.
 */
final class TemplateApplication
{
    public function __construct(
        private readonly BlockLibrary $library,
        private readonly BlockRegistry $registry,
        private readonly RandomInterface $random,
    ) {
    }

    /**
     * Composition à enregistrer dans la page, pour une langue.
     *
     * @return list<array<string, mixed>>
     */
    public function copy(Template $template, string $locale): array
    {
        return $this->renew($this->replace($template->composition, $locale, BlockSanitizer::MAX_DEPTH));
    }

    /**
     * Composition à rendre : les blocs de bibliothèque posés par référence sont
     * remplacés par leur contenu du moment ; un bloc disparu ne laisse rien.
     *
     * @param  array<mixed> $nodes
     * @return list<array<string, mixed>>
     */
    public function expand(array $nodes, string $locale): array
    {
        return $this->replace($nodes, $locale, null);
    }

    /**
     * @param  array<mixed> $nodes
     * @param  int|null     $room niveaux de structure encore permis, null sans limite
     * @return list<array<string, mixed>>
     */
    private function replace(array $nodes, string $locale, ?int $room): array
    {
        $blocs = $this->library->findByIds(Composition::libraryIds($nodes));

        return $this->replaceWith($blocs, $nodes, $locale, $room);
    }

    /**
     * @param  array<int, ContentBlock> $blocs
     * @param  array<mixed>             $nodes
     * @return list<array<string, mixed>>
     */
    private function replaceWith(array $blocs, array $nodes, string $locale, ?int $room): array
    {
        $remplaces = [];

        foreach (Composition::fromStored($nodes) as $noeud) {
            $id = Composition::libraryIdOf($noeud);

            if ($id !== null) {
                $contenu = isset($blocs[$id]) ? $blocs[$id]->nodes($locale) : [];
                // Trop profond pour être recopié ici : la page garde la référence
                // plutôt que de perdre le fond du bloc à l'enregistrement suivant.
                $remplaces = [...$remplaces, ...($room !== null && $this->height($contenu) > $room ? [$noeud] : $contenu)];
                continue;
            }

            if (is_array($noeud['children'] ?? null)) {
                $reste = $room === null || $this->isCell($noeud) ? $room : $room - 1;
                $noeud['children'] = $this->replaceWith($blocs, $noeud['children'], $locale, $reste);
            }
            $remplaces[] = $noeud;
        }

        return $remplaces;
    }

    /**
     * Niveaux de structure empilés ; une cellule n'en compte pas un.
     *
     * @param array<mixed> $nodes
     */
    private function height(array $nodes): int
    {
        $hauteur = 0;

        foreach (Composition::fromStored($nodes) as $noeud) {
            if (is_array($noeud['children'] ?? null)) {
                $hauteur = max($hauteur, $this->height($noeud['children']) + ($this->isCell($noeud) ? 0 : 1));
            }
        }

        return $hauteur;
    }

    /**
     * @param array<string, mixed> $node
     */
    private function isCell(array $node): bool
    {
        return is_string($node['type'] ?? null) && $this->registry->definition($node['type'])?->parent !== null;
    }

    /**
     * @param  list<array<string, mixed>> $nodes
     * @return list<array<string, mixed>>
     */
    private function renew(array $nodes): array
    {
        return array_map(function (array $noeud): array {
            if (isset($noeud['id'])) {
                $noeud['id'] = $this->random->hex(8);
            }
            if (is_array($noeud['children'] ?? null)) {
                $noeud['children'] = $this->renew(Composition::fromStored($noeud['children']));
            }

            return $noeud;
        }, $nodes);
    }
}
