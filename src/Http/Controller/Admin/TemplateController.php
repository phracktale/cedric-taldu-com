<?php

declare(strict_types=1);

namespace App\Http\Controller\Admin;

use APress\Core\Composition\BlockIllustrations;
use APress\Core\Composition\SectionRegistry;
use APress\Core\Composition\Template;
use APress\Core\Composition\TemplateKind;
use APress\Core\Composition\TemplateLocked;
use APress\Core\Composition\TemplateNotFound;
use APress\Core\Composition\TemplateRepository;
use APress\Core\Exception\NotFoundException;
use APress\Core\RedirectResponse;
use APress\Core\Request;
use APress\Core\Response;
use App\Service\Content\BlockShelf;
use App\Service\Content\TemplateEditor;
use App\Service\View\AdminChrome;

/**
 * Paramètres › Templates (spec 12, lot T2).
 *
 * L'écran d'accueil n'est qu'une liste de titres. Une template se compose dans
 * sa fiche ; archivée, elle passe en lecture seule et peut alors se supprimer.
 */
final class TemplateController
{
    private const TITLE_MAX = 120;

    private const ARCHIVED = 'archivees';

    public function __construct(
        private readonly AdminChrome $chrome,
        private readonly TemplateRepository $templates,
        private readonly TemplateEditor $editor,
        private readonly SectionRegistry $sections,
        private readonly BlockShelf $shelf,
    ) {
    }

    public function index(Request $request): Response
    {
        return $this->liste($request, $request->query('etat') === self::ARCHIVED);
    }

    public function new(Request $request): Response
    {
        return $this->creation($request);
    }

    public function create(Request $request): Response
    {
        $titre = self::title($request);
        $type = TemplateKind::tryFrom((string) $request->input('type'));

        if ($titre === '' || $type === null) {
            return $this->creation($request, $titre === '' ? 'Donnez un titre à la template.' : 'Choisissez un type de page.', 422);
        }

        // Une nouvelle template part de la template livrée du même type.
        $id = $this->templates->create($titre, $type, $this->templates->defaultFor($type)->composition, $this->chrome->now());
        $this->audit($request, 'template.create', $id);

        return RedirectResponse::to($request->basePath . '/admin/templates/' . $id);
    }

    public function edit(Request $request): Response
    {
        $template = $this->template($request);

        if ($template->isArchived()) {
            return RedirectResponse::to($request->basePath . '/admin/templates?etat=' . self::ARCHIVED);
        }

        return $this->fiche($request, $template);
    }

    public function update(Request $request): Response
    {
        $template = $this->template($request);
        $titre = self::title($request);

        if ($titre === '') {
            return $this->fiche($request, $template, 'Donnez un titre à la template.', 422);
        }

        return $this->attempt($request, function () use ($request, $template, $titre): Response {
            $composition = json_decode((string) $request->input('composition'), true);
            $this->editor->save(
                $template->id,
                $titre,
                // Champ absent ou illisible : la composition en place est gardée.
                is_array($composition) ? $composition : $template->composition,
                $this->chrome->currentUserId(),
                $this->chrome->now(),
            );
            $this->audit($request, 'template.update', $template->id);

            return RedirectResponse::to($request->basePath . '/admin/templates/' . $template->id);
        });
    }

    public function archive(Request $request): Response
    {
        return $this->attempt($request, function () use ($request): Response {
            $id = self::id($request);
            $this->templates->archive($id, $this->chrome->now());
            $this->audit($request, 'template.archive', $id);

            return RedirectResponse::to($request->basePath . '/admin/templates');
        });
    }

    public function restore(Request $request): Response
    {
        return $this->attempt($request, function () use ($request): Response {
            $id = self::id($request);
            $this->templates->restore($id, $this->chrome->now());
            $this->audit($request, 'template.restore', $id);

            return RedirectResponse::to($request->basePath . '/admin/templates');
        });
    }

    public function delete(Request $request): Response
    {
        return $this->attempt($request, function () use ($request): Response {
            $id = self::id($request);
            $this->templates->delete($id);
            $this->audit($request, 'template.delete', $id);

            return RedirectResponse::to($request->basePath . '/admin/templates?etat=' . self::ARCHIVED);
        });
    }

    /**
     * Une action que l'état de la template interdit rend la liste et la raison.
     *
     * @param callable(): Response $action
     */
    private function attempt(Request $request, callable $action): Response
    {
        try {
            return $action();
        } catch (TemplateNotFound) {
            throw new NotFoundException('Template inconnue.');
        } catch (TemplateLocked $refus) {
            return $this->liste($request, $this->template($request)->isArchived(), $refus->getMessage(), 409);
        }
    }

    private function liste(Request $request, bool $archivees, ?string $erreur = null, int $status = 200): Response
    {
        $archives = $this->templates->archived();

        return $this->chrome->page($request, 'admin/templates/index', [
            'titre' => 'Templates',
            'templates' => $archivees ? $archives : $this->templates->active(),
            'archivees' => $archivees,
            'nombreArchivees' => count($archives),
            'erreur' => $erreur,
        ], $status);
    }

    private function creation(Request $request, ?string $erreur = null, int $status = 200): Response
    {
        return $this->chrome->page($request, 'admin/templates/nouvelle', [
            'titre' => 'Nouvelle template',
            'saisie' => ['titre' => self::title($request), 'type' => (string) $request->input('type')],
            'erreur' => $erreur,
        ], $status);
    }

    private function fiche(Request $request, Template $template, ?string $erreur = null, int $status = 200): Response
    {
        $sections = [];
        foreach ($this->sections->forKind($template->kind) as $section) {
            $sections[] = [
                'nom' => $section->name,
                'libelle' => $section->label,
                'obligatoire' => $this->sections->isRequired($template->kind, $section->name),
                'illustration' => BlockIllustrations::idFor($section->illustration ?? $section->name),
            ];
        }

        return $this->chrome->page($request, 'admin/templates/edition', [
            'titre' => 'Template',
            'template' => $template,
            'sections' => $sections,
            'bibliotheque' => $this->shelf->all($request->basePath),
            'erreur' => $erreur,
        ], $status);
    }

    private function template(Request $request): Template
    {
        return $this->templates->find(self::id($request)) ?? throw new NotFoundException('Template inconnue.');
    }

    private function audit(Request $request, string $action, int $id): void
    {
        $this->chrome->audit()->record($this->chrome->currentUserId(), $action, $request, 'template', $id);
    }

    private static function id(Request $request): int
    {
        return (int) $request->attribute('id');
    }

    private static function title(Request $request): string
    {
        return mb_substr(trim((string) $request->input('titre')), 0, self::TITLE_MAX);
    }
}
