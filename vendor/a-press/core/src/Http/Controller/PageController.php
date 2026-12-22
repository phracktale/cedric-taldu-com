<?php

declare(strict_types=1);

namespace APress\Core\Http\Controller;

use APress\Core\Composition\SectionRegistry;
use APress\Core\Composition\Template;
use APress\Core\Composition\TemplateKind;
use APress\Core\Exception\NotFoundException;
use APress\Core\RedirectResponse;
use APress\Core\Request;
use APress\Core\Response;
use APress\Core\Contact\ContactPage;
use APress\Core\Editorial\HomeSections;
use APress\Core\Editorial\Page;
use APress\Core\Editorial\PageRole;
use APress\Core\Editorial\PageTree;
use APress\Core\I18n\Locale;
use APress\Core\I18n\UrlGenerator;
use APress\Core\Repository\PageAdminRepository;
use APress\Core\Repository\SettingsAdminRepository;
use APress\Core\Repository\SettingRepository;
use APress\Core\Editorial\BlockShelf;
use APress\Core\Editorial\EventForm;
use APress\Core\Editorial\PageComposer;
use APress\Core\Editorial\PageSlugs;
use APress\Core\Editorial\TranslationInput;
use APress\Core\Media\CoverUpload;
use APress\Core\Media\DocumentStore;
use APress\Core\Exception\UploadRejected;
use APress\Core\Seo\SlugHistory;
use APress\Core\Ui\AdminPages;
use DateTimeImmutable;
use DateTimeZone;

/**
 * Contenus › Pages (04-back-office §9, spec 12, lot T4).
 *
 * Une page a un type et une composition, COPIÉE d'une template à la création :
 * modifier ensuite la template ne la change pas. Changer de type ou de template
 * réécrit la composition, après un avertissement que le serveur exige.
 *
 * Les pages à code fixe gardent leur adresse et ne se suppriment pas ; celles
 * dont le site dépend ne se dépublient jamais (PageAdminRepository).
 *
 * Depuis le lot T5, l'accueil, Contact et Actus en sont. Une page rangée sous
 * Actus est une actu : elle a un extrait et une exposition.
 */
final class PageController
{
    private const FIELDS = [
        'title' => 'titre',
        'excerpt' => 'extrait',
        'body' => 'corps',
        'event_description' => 'description_evenement',
        'meta_title' => 'meta_titre',
        'meta_description' => 'meta_description',
    ];

    private const KINDS = [
        'body' => TranslationInput::HTML,
    ];

    /** Champs que seules les actus montrent : absents du formulaire, ils sont gardés. */
    private const ARTICLE_FIELDS = ['excerpt', 'event_description'];

    private const TIMEZONE = 'Europe/Paris';

    private const CHOIX_INVALIDE = 'Choisissez un type de page et une template de ce type.';
    private const PARENT_INVALIDE = 'Cette page parente n’est pas possible : une page ne se range ni sous elle-même, ni sous l’une de ses pages.';

    public function __construct(
        private readonly AdminPages $chrome,
        private readonly PageAdminRepository $pages,
        private readonly TranslationInput $translations,
        private readonly CoverUpload $covers,
        private readonly DocumentStore $documents,
        private readonly PageComposer $composer,
        private readonly PageSlugs $slugs,
        private readonly SlugHistory $history,
        private readonly SectionRegistry $sections,
        private readonly BlockShelf $shelf,
        private readonly SettingRepository $settings,
        private readonly SettingsAdminRepository $settingsSave,
        private readonly HomeSections $homeSections,
        private readonly UrlGenerator $url,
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

        // Sous Actus, sans template demandée : la mise en page des actus, qu'aucune
        // template de page ne porte.
        $actu = $this->role(null, $parent) === PageRole::Article;
        $copie = $actu && $type === TemplateKind::Page && (string) $request->input('template') === '' ? null : $template;

        foreach ($textes as $locale => $champs) {
            $textes[$locale]['slug'] = $this->slugs->available(Locale::from($locale), null, (string) $champs['title'], null, $actu);
            $textes[$locale]['blocks'] = $copie === null ? null : $this->composer->fromTemplate($copie, $locale);
        }

        $id = $this->pages->insert($type->value, $copie?->id, $parent, $textes, $this->chrome->now());
        $this->audit($request, 'page.create', $id, ['type' => $type->value, 'template' => $copie?->id]);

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

        $erreur = EventForm::error($request);
        if ($erreur !== null) {
            return $this->form($request, $existing, $erreur, 422);
        }

        $publication = $this->publicationDate($request, $existing);
        if ($publication === false) {
            return $this->form($request, $existing, 'La date de publication est illisible.', 422);
        }

        $code = is_string($existing['code']) ? $existing['code'] : null;
        $ancienRole = self::roleOf($existing);
        $role = $this->role($code, is_int($parent) ? $parent : null);

        [$coordonnees, $erreurs] = $role === PageRole::Contact ? $this->contactInput($request) : [null, []];
        if ($erreurs !== []) {
            return $this->form($request, $existing, implode(' ', $erreurs), 422);
        }

        $avant = self::translationsOf($existing);
        foreach ($translations as $locale => $champs) {
            // Composition assainie ICI, à l'écriture.
            $translations[$locale]['blocks'] = $this->composer->fromForm(
                $type,
                $role,
                $request->input('blocs_' . $locale),
                $avant[$locale]['blocks'] ?? null,
            );
            $translations[$locale]['slug'] = $this->slug($request, $existing, $locale, (string) $champs['title'], $role === PageRole::Article);
            foreach (self::ARTICLE_FIELDS as $colonne) {
                if ($request->input(self::FIELDS[$colonne] . '_' . $locale) === null) {
                    $translations[$locale][$colonne] = $avant[$locale][$colonne] ?? null;
                }
            }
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
            $request->input('date_evenement') === null ? null : EventForm::fields($request),
        );
        if ($request->input('date_publication') !== null) {
            $this->pages->schedule($id, $publication);
        }
        $this->pages->place($id, is_int($parent) ? $parent : null, self::position($request, $existing), $this->chrome->now());

        // 05-i18n-seo §5 : l'ancienne adresse redirige, y compris quand la page entre
        // dans Actus ou en sort. Une actu encore en brouillon n'a pas d'adresse.
        if ($code === null && ($ancienRole !== PageRole::Article || $existing['is_published'] === true)) {
            $this->history->capture(
                $ancienRole->routeName(null),
                $avant,
                $translations,
                $request->basePath,
                $this->chrome->now(),
                $role->routeName(null),
            );
        }

        if ($coordonnees !== null) {
            $this->settingsSave->save(ContactPage::SETTING, $coordonnees->toArray(), $this->chrome->now());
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
            'actus' => $this->pages->idOfCode('news'),
            'maintenant' => $this->chrome->now()->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s'),
            'erreur' => $erreur,
        ], $status);
    }

    private function creation(Request $request, ?string $erreur = null, int $status = 200): Response
    {
        return $this->chrome->page($request, 'admin/pages/nouvelle', [
            'titre' => 'Nouvelle page',
            'saisie' => $request->post === [] ? ['parent' => (string) $request->query('parent')] : $request->post,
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
        $role = self::roleOf($page);
        $textes = self::translationsOf($page);
        $reference = Locale::reference()->value;

        $compositions = [];
        foreach (Locale::cases() as $locale) {
            // Langue pas encore traduite : on part de la composition française.
            $stocke = ($textes[$locale->value] ?? $textes[$reference] ?? [])['blocks'] ?? null;
            $compositions[$locale->value] = $request->input('blocs_' . $locale->value) ?? $this->composer->forEditor($type, $role, $stocke);
        }

        $titre = $textes[$reference]['title'] ?? null;

        return $this->chrome->page($request, 'admin/pages/formulaire', [
            'titre' => $titre ?? 'Modifier la page',
            'page' => $page,
            'type' => $type,
            'compositions' => $compositions,
            'adresseDocument' => $this->url->route('page.document', [
                'code' => Page::documentKeyOf((int) $page['id'], is_string($page['code']) ? $page['code'] : null),
            ]),
            'adressesTypes' => $page['code'] !== null ? [] : array_map(
                fn (Locale $l): string => $this->url->route($role->routeName(null), ['locale' => $l->value, 'slug' => 'adresse']),
                array_column(Locale::cases(), null, 'value'),
            ),
            'modules' => $role === PageRole::Home ? $this->homeSections->all() : [],
            'role' => $role,
            // L'accueil porte son titre dans sa bannière : aucune section n'y est obligatoire.
            'sections' => array_map(
                static fn (array $s): array => $role === PageRole::Home ? [...$s, 'obligatoire' => false] : $s,
                $this->sections->toArray($type),
            ),
            'contact' => $role === PageRole::Contact ? ContactPage::fromStored($this->settings->json(ContactPage::SETTING)) : null,
            'datePublication' => self::localDate($page['published_at'] ?? null),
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

    private function role(?string $code, ?int $parent): PageRole
    {
        return PageRole::of($code, $parent !== null && $parent === $this->pages->idOfCode('news') ? 'news' : null);
    }

    /**
     * @param array<string, mixed> $page
     */
    private static function roleOf(array $page): PageRole
    {
        return PageRole::of(
            is_string($page['code']) ? $page['code'] : null,
            is_string($page['parent_code'] ?? null) ? $page['parent_code'] : null,
        );
    }

    /**
     * Coordonnées de l'artiste, si le formulaire les porte.
     *
     * @return array{0: ContactPage|null, 1: list<string>}
     */
    private function contactInput(Request $request): array
    {
        if ($request->input('adresse') === null) {
            return [null, []];
        }

        return ContactPage::fromForm([
            'adresse' => $request->input('adresse'),
            'telephone' => $request->input('telephone'),
            'email' => $request->input('email'),
        ]);
    }

    /**
     * Date de publication saisie en heure de Paris ; null si elle est vide, false
     * si elle est illisible.
     *
     * @param array<string, mixed> $page
     */
    private function publicationDate(Request $request, array $page): DateTimeImmutable|false|null
    {
        $saisie = (string) $request->input('date_publication');
        $enPlace = is_string($page['published_at'] ?? null)
            ? new DateTimeImmutable($page['published_at'], new DateTimeZone('UTC'))
            : null;

        // Inchangée : les secondes, que le champ ne montre pas, sont gardées. Vidée
        // sur une actu en ligne : elle garde sa date, la liste en dépend.
        if (
            $saisie === self::localDate($page['published_at'] ?? null)
            || ($saisie === '' && $page['is_published'] === true && self::roleOf($page) === PageRole::Article)
        ) {
            return $enPlace;
        }

        if ($saisie === '') {
            return null;
        }

        $date = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $saisie, new DateTimeZone(self::TIMEZONE));

        // createFromFormat accepte le 45 du mois 13 en le reportant : on compare.
        return $date !== false && $date->format('Y-m-d\TH:i') === $saisie ? $date : false;
    }

    /** Instant stocké en UTC, au format du champ, en heure de Paris. */
    private static function localDate(mixed $utc): string
    {
        return is_string($utc)
            ? (new DateTimeImmutable($utc, new DateTimeZone('UTC')))->setTimezone(new DateTimeZone(self::TIMEZONE))->format('Y-m-d\TH:i')
            : '';
    }

    /**
     * L'adresse d'une page à code fixe est celle de sa route : elle ne change pas.
     *
     * @param array<string, mixed> $page
     */
    private function slug(Request $request, array $page, string $locale, string $title, bool $article): string
    {
        $actuel = self::translationsOf($page)[$locale]['slug'] ?? '';

        if (is_string($page['code'])) {
            return $actuel !== '' ? $actuel : $page['code'];
        }

        // Champ absent ou vidé : l'adresse en place, sinon celle du titre.
        $demande = trim((string) $request->input('slug_' . $locale));

        return $this->slugs->available(Locale::from($locale), $demande !== '' ? $demande : $actuel, $title, (int) $page['id'], $article);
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
