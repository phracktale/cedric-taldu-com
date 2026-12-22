<?php

declare(strict_types=1);

namespace App\Http\Controller\Admin;

use APress\Core\Composition\SectionRegistry;
use APress\Core\Composition\Template;
use APress\Core\Composition\TemplateKind;
use APress\Core\Exception\NotFoundException;
use APress\Core\RedirectResponse;
use APress\Core\Request;
use APress\Core\Response;
use App\Domain\Editorial\Page;
use App\Domain\Editorial\PageTree;
use App\Domain\Locale;
use App\Repository\Admin\PageAdminRepository;
use App\Service\Content\BlockShelf;
use App\Service\Content\PageComposer;
use App\Service\Content\PageSlugs;
use App\Service\Content\TranslationInput;
use App\Service\Media\CoverUpload;
use App\Service\Media\DocumentStore;
use App\Service\Media\Exception\UploadRejected;
use App\Service\Seo\SlugHistory;
use App\Service\View\AdminChrome;

/**
 * Contenus › Pages (04-back-office §9, spec 12, lot T4).
 *
 * Une page a un type et une composition, COPIÉE d'une template à la création :
 * modifier ensuite la template ne la change pas. Changer de type ou de template
 * réécrit la composition, après un avertissement que le serveur exige.
 *
 * Les cinq pages à code fixe gardent leur adresse et ne se suppriment pas ;
 * `legal`, `privacy` et `terms` ne se dépublient jamais.
 */
final class PageController
{
    private const FIELDS = [
        'title' => 'titre',
        'body' => 'corps',
        'meta_title' => 'meta_titre',
        'meta_description' => 'meta_description',
    ];

    private const KINDS = [
        'body' => TranslationInput::HTML,
    ];

    private const CHOIX_INVALIDE = 'Choisissez un type de page et une template de ce type.';
    private const PARENT_INVALIDE = 'Cette page parente n’est pas possible : une page ne se range ni sous elle-même, ni sous l’une de ses pages.';

    public function __construct(
        private readonly AdminChrome $chrome,
        private readonly PageAdminRepository $pages,
        private readonly TranslationInput $translations,
        private readonly CoverUpload $covers,
        private readonly DocumentStore $documents,
        private readonly PageComposer $composer,
        private readonly PageSlugs $slugs,
        private readonly SlugHistory $history,
        private readonly SectionRegistry $sections,
        private readonly BlockShelf $shelf,
    ) {
    }

    public function index(Request $request): Response
    {
        return $this->liste($request);
    }

    public function new(Request $request): Response
    {
        return $this->creation($request);
    }

    public function create(Request $request): Response
    {
        $textes = $this->translations->collect($request->post, ['title' => 'titre'], [], 'title');
        if (!isset($textes[Locale::reference()->value])) {
            return $this->creation($request, 'Le titre en français est obligatoire.', 422);
        }

        [$type, $template] = $this->choice($request);
        if ($type === null || $template === null) {
            return $this->creation($request, self::CHOIX_INVALIDE, 422);
        }

        $parent = $this->parent($request, null);
        if ($parent === false) {
            return $this->creation($request, self::PARENT_INVALIDE, 422);
        }

        foreach ($textes as $locale => $champs) {
            $textes[$locale]['slug'] = $this->slugs->available(Locale::from($locale), null, (string) $champs['title']);
            $textes[$locale]['blocks'] = $this->composer->fromTemplate($template, $locale);
        }

        $id = $this->pages->insert($type->value, $template->id, $parent, $textes, $this->chrome->now());
        $this->audit($request, 'page.create', $id, ['type' => $type->value, 'template' => $template->id]);

        return RedirectResponse::to($request->basePath . '/admin/pages/' . $id);
    }

    public function edit(Request $request): Response
    {
        return $this->form($request, $this->page($request));
    }

    public function update(Request $request): Response
    {
        $existing = $this->page($request);
        $id = (int) $existing['id'];
        $type = self::kindOf($existing);
        $translations = $this->translations->collect($request->post, self::FIELDS, self::KINDS, 'title');

        if ($translations === []) {
            return $this->form($request, $existing, 'Le titre en français est obligatoire.', 422);
        }

        $parent = $request->input('parent') === null ? $existing['parent_id'] : $this->parent($request, $id);
        if ($parent === false) {
            return $this->form($request, $existing, self::PARENT_INVALIDE, 422);
        }

        $avant = self::translationsOf($existing);
        foreach ($translations as $locale => $champs) {
            // Composition assainie ICI, à l'écriture.
            $translations[$locale]['blocks'] = $this->composer->fromForm(
                $type,
                $request->input('blocs_' . $locale),
                $avant[$locale]['blocks'] ?? null,
            );
            $translations[$locale]['slug'] = $this->slug($request, $existing, $locale, (string) $champs['title']);
        }

        try {
            $cover = $this->covers->resolve($request, 'couverture_fichier', 'couverture');
        } catch (UploadRejected $exception) {
            return $this->form($request, $existing, $exception->reason()->message(), 422);
        }

        // Document PDF (retour client du 2026-09-29) : un nouveau fichier remplace
        // l'ancien ; la case « retirer » le supprime. Refusé : rien n'est écrit.
        $ancien = is_string($existing['attachment_path'] ?? null) ? $existing['attachment_path'] : null;
        $document = $request->file('document');
        $nouveau = null;
        if ($document !== null && !$document->isMissing()) {
            try {
                $nouveau = $this->documents->store($document);
            } catch (\InvalidArgumentException $exception) {
                return $this->form($request, $existing, $exception->getMessage(), 422);
            }
        }

        $this->pages->update(
            $id,
            $translations,
            $cover,
            $this->chrome->now(),
        );
        $this->pages->place($id, is_int($parent) ? $parent : null, self::position($request, $existing), $this->chrome->now());

        if ($existing['code'] === null) {
            $this->history->capture('page.show', $avant, $translations, $request->basePath, $this->chrome->now());
        }

        if ($nouveau !== null || $request->input('document_retirer') !== null) {
            $this->pages->updateAttachment($id, $nouveau, $this->chrome->now());
            $this->documents->remove($ancien);
        }

        $this->audit($request, 'page.update', $id, ['code' => $existing['code'] ?? null]);

        return RedirectResponse::to($request->basePath . '/admin/pages/' . $id);
    }

    /** L'avertissement : ce que le changement efface, ce qu'il garde. */
    public function confirmTemplate(Request $request): Response
    {
        return $this->confirmation($request, $this->page($request));
    }

    public function applyTemplate(Request $request): Response
    {
        $page = $this->page($request);
        [$type, $template] = $this->choice($request);

        if ($type === null || $template === null) {
            return $this->form($request, $page, self::CHOIX_INVALIDE, 422);
        }

        if ($request->input('confirmation') !== '1') {
            return $this->confirmation($request, $page, 409);
        }

        $id = (int) $page['id'];
        $compositions = [];
        foreach (array_keys(self::translationsOf($page)) as $locale) {
            $compositions[$locale] = $this->composer->fromTemplate($template, $locale);
        }
        $this->pages->applyTemplate($id, $type->value, $template->id, $compositions, $this->chrome->now());
        $this->audit($request, 'page.template', $id, ['type' => $type->value, 'template' => $template->id]);

        return RedirectResponse::to($request->basePath . '/admin/pages/' . $id);
    }

    public function delete(Request $request): Response
    {
        $page = $this->page($request);

        if ($page['code'] !== null) {
            return $this->liste($request, 'Cette page fait partie du site : elle ne se supprime pas.', 409);
        }

        $this->pages->delete((int) $page['id'], $this->chrome->now());
        $this->audit($request, 'page.delete', (int) $page['id']);

        return RedirectResponse::to($request->basePath . '/admin/pages');
    }

    public function togglePublication(Request $request): Response
    {
        $page = $this->page($request);
        $id = (int) $page['id'];

        $published = $this->pages->togglePublication(
            $id,
            is_string($page['code']) ? $page['code'] : null,
            $this->chrome->now(),
        );
        $this->audit($request, $published ? 'page.publish' : 'page.unpublish', $id);

        return RedirectResponse::to($request->basePath . '/admin/pages');
    }

    // -------------------------------------------------------------- interne

    private function liste(Request $request, ?string $erreur = null, int $status = 200): Response
    {
        return $this->chrome->page($request, 'admin/pages/index', [
            'titre' => 'Pages',
            'pages' => PageTree::flatten($this->pages->findAll()),
            'erreur' => $erreur,
        ], $status);
    }

    private function creation(Request $request, ?string $erreur = null, int $status = 200): Response
    {
        return $this->chrome->page($request, 'admin/pages/nouvelle', [
            'titre' => 'Nouvelle page',
            'saisie' => $request->post,
            'templates' => $this->composer->choices(),
            'parents' => PageTree::parentsFor(null, $this->pages->findAll()),
            'erreur' => $erreur,
        ], $status);
    }

    /**
     * @param array<string, mixed> $page
     */
    private function form(Request $request, array $page, ?string $erreur = null, int $status = 200): Response
    {
        $type = self::kindOf($page);
        $textes = self::translationsOf($page);
        $reference = Locale::reference()->value;

        $compositions = [];
        foreach (Locale::cases() as $locale) {
            // Langue pas encore traduite : on part de la composition française.
            $stocke = ($textes[$locale->value] ?? $textes[$reference] ?? [])['blocks'] ?? null;
            $compositions[$locale->value] = $request->input('blocs_' . $locale->value) ?? $this->composer->forEditor($type, $stocke);
        }

        $titre = $textes[$reference]['title'] ?? null;

        return $this->chrome->page($request, 'admin/pages/formulaire', [
            'titre' => $titre ?? 'Modifier la page',
            'page' => $page,
            'type' => $type,
            'compositions' => $compositions,
            'documentCode' => Page::documentKeyOf((int) $page['id'], is_string($page['code']) ? $page['code'] : null),
            'sections' => $this->sections->toArray($type),
            'bibliotheque' => $this->shelf->all($request->basePath),
            'templates' => $this->composer->choices(),
            'templateTitre' => $this->composer->titleOf(is_int($page['template_id']) ? $page['template_id'] : null),
            'parents' => PageTree::parentsFor((int) $page['id'], $this->pages->findAll()),
            'erreur' => $erreur,
            'saisie' => $request->post,
        ], $status);
    }

    /**
     * @param array<string, mixed> $page
     */
    private function confirmation(Request $request, array $page, int $status = 200): Response
    {
        [$type, $template] = $this->choice($request);

        if ($type === null || $template === null) {
            return $this->form($request, $page, self::CHOIX_INVALIDE, 422);
        }

        return $this->chrome->page($request, 'admin/pages/remplacement', [
            'titre' => 'Remplacer la composition',
            'page' => $page,
            'type' => $type,
            'template' => $template,
        ], $status);
    }

    /**
     * Type et template demandés, du formulaire ou de l'adresse. Une template d'un
     * autre type, inconnue ou archivée donne null.
     *
     * @return array{0: TemplateKind|null, 1: Template|null}
     */
    private function choice(Request $request): array
    {
        $type = TemplateKind::tryFrom((string) ($request->input('type') ?? $request->query('type')));

        return [$type, $type === null ? null : $this->composer->choose($type, $request->input('template') ?? $request->query('template'))];
    }

    /**
     * Page parente demandée, null pour la racine, false si elle est impossible.
     */
    private function parent(Request $request, ?int $id): int|false|null
    {
        $demande = (string) $request->input('parent');
        if ($demande === '') {
            return null;
        }

        $possibles = array_column(PageTree::parentsFor($id, $this->pages->findAll()), 'id');

        return ctype_digit($demande) && in_array((int) $demande, $possibles, true) ? (int) $demande : false;
    }

    /**
     * L'adresse d'une page à code fixe est celle de sa route : elle ne change pas.
     *
     * @param array<string, mixed> $page
     */
    private function slug(Request $request, array $page, string $locale, string $title): string
    {
        $actuel = self::translationsOf($page)[$locale]['slug'] ?? '';

        if (is_string($page['code'])) {
            return $actuel !== '' ? $actuel : $page['code'];
        }

        // Champ absent ou vidé : l'adresse en place, sinon celle du titre.
        $demande = trim((string) $request->input('slug_' . $locale));

        return $this->slugs->available(Locale::from($locale), $demande !== '' ? $demande : $actuel, $title, (int) $page['id']);
    }

    /**
     * @param array<string, mixed> $page
     */
    private static function position(Request $request, array $page): int
    {
        $rang = $request->input('position');

        return $rang !== null && ctype_digit($rang) ? min((int) $rang, 9999) : (int) $page['position'];
    }

    /**
     * @param array<string, mixed> $page
     */
    private static function kindOf(array $page): TemplateKind
    {
        return TemplateKind::tryFrom((string) $page['page_type']) ?? TemplateKind::Page;
    }

    /**
     * @param  array<string, mixed> $page
     * @return array<string, array<string, string|null>>
     */
    private static function translationsOf(array $page): array
    {
        /** @var array<string, array<string, string|null>> $textes */
        $textes = is_array($page['translations'] ?? null) ? $page['translations'] : [];

        return $textes;
    }

    /**
     * @param array<string, mixed> $details
     */
    private function audit(Request $request, string $action, int $id, array $details = []): void
    {
        $this->chrome->audit()->record($this->chrome->currentUserId(), $action, $request, 'page', $id, $details);
    }

    /**
     * @return array<string, mixed>
     */
    private function page(Request $request): array
    {
        $id = $request->attribute('id');

        $page = ctype_digit((string) $id) ? $this->pages->findById((int) $id) : null;

        return $page ?? throw new NotFoundException('Page introuvable.');
    }
}
