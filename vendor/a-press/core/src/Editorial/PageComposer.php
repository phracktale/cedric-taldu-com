<?php

declare(strict_types=1);

namespace APress\Core\Editorial;

use APress\Core\Composition\Composition;
use APress\Core\Composition\CompositionSanitizer;
use APress\Core\Composition\Template;
use APress\Core\Composition\TemplateApplication;
use APress\Core\Composition\TemplateKind;
use APress\Core\Composition\TemplateRepository;

/**
 * Composition d'une page en back-office : copiée d'une template, puis éditée
 * librement. Tout ce qui s'enregistre passe par l'assainisseur du cœur.
 */
final class PageComposer
{
    public function __construct(
        private readonly TemplateRepository $templates,
        private readonly TemplateApplication $application,
        private readonly CompositionSanitizer $sanitizer,
        private readonly HomeSections $homeSections,
    ) {
    }

    /**
     * Templates proposées au choix, par type de page. Les archivées n'y sont pas.
     *
     * @return array<string, list<Template>>
     */
    public function choices(): array
    {
        $choix = array_fill_keys(array_column(TemplateKind::cases(), 'value'), []);
        foreach ($this->templates->active() as $template) {
            $choix[$template->kind->value][] = $template;
        }

        return $choix;
    }

    /**
     * Template demandée, ou celle livrée pour le type si rien n'est demandé.
     * Null si elle est inconnue, archivée ou d'un autre type.
     */
    public function choose(TemplateKind $kind, ?string $id): ?Template
    {
        if ($id === null || $id === '') {
            return $this->templates->defaultFor($kind);
        }

        $template = ctype_digit($id) ? $this->templates->find((int) $id) : null;

        return $template === null || $template->isArchived() || $template->kind !== $kind ? null : $template;
    }

    public function titleOf(?int $templateId): ?string
    {
        return $templateId === null ? null : $this->templates->find($templateId)?->title;
    }

    /** Copie complète de la template, à enregistrer dans la page. */
    public function fromTemplate(Template $template, string $locale): string
    {
        return self::json($this->sanitizer->sanitize($template->kind, $this->application->copy($template, $locale)));
    }

    /**
     * Composition reçue du formulaire. Champ absent ou illisible : celle en place
     * est gardée.
     */
    public function fromForm(TemplateKind $kind, PageRole $role, ?string $posted, ?string $current): ?string
    {
        $noeuds = $posted === null ? null : json_decode($posted, true);

        return is_array($noeuds)
            ? self::json($this->sanitize($kind, $role, $this->homeSections->complete(PageComposition::complete($noeuds, $role), $role)))
            : $current;
    }

    /** Valeur du champ de l'éditeur, sections comprises. */
    public function forEditor(TemplateKind $kind, PageRole $role, ?string $stored): string
    {
        return self::json($this->sanitize($kind, $role, $this->homeSections->complete(PageComposition::nodes($stored, $role), $role)));
    }

    /**
     * L'accueil n'a que des blocs : les sections obligatoires des autres pages ne
     * s'y ajoutent pas d'elles-mêmes, il porte déjà son titre.
     *
     * @param  list<array<string, mixed>> $nodes
     * @return list<array<string, mixed>>
     */
    private function sanitize(TemplateKind $kind, PageRole $role, array $nodes): array
    {
        $propres = $this->sanitizer->sanitize($kind, $nodes);
        if ($role !== PageRole::Home) {
            return $propres;
        }

        $voulues = Composition::fields($nodes);

        return array_values(array_filter($propres, static function (array $noeud) use ($voulues): bool {
            $section = Composition::fieldOf($noeud);

            return $section === null || in_array($section, $voulues, true);
        }));
    }

    /**
     * @param list<array<string, mixed>> $nodes
     */
    private static function json(array $nodes): string
    {
        return json_encode($nodes, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}
