<?php

declare(strict_types=1);

namespace App\Http\Controller\Admin;

use APress\Core\Exception\NotFoundException;
use APress\Core\RedirectResponse;
use APress\Core\Request;
use APress\Core\Response;
use App\Domain\Editorial\HomeBlock;
use App\Domain\Editorial\HomeSectionForm;
use APress\Core\I18n\Locale;
use App\Repository\Admin\ArtworkAdminRepository;
use App\Repository\Admin\PageAdminRepository;
use APress\Core\Repository\SettingsAdminRepository;
use App\Repository\CategoryRepository;
use APress\Core\Repository\SettingRepository;
use APress\Core\Media\CoverUpload;
use APress\Core\Exception\UploadRejected;
use App\Service\View\AdminChrome;

/**
 * Contenu des blocs de l'accueil (revue du 2026-09-24).
 *
 * La page Accueil se compose dans sa fiche, comme les autres (spec 12, lot T5) ;
 * chaque bloc à contenu a son écran, qui édite son réglage `home.*` (textes par
 * langue, CTA, fond du hero, portrait, œuvres de la vitrine).
 */
final class HomeController
{
    public function __construct(
        private readonly AdminChrome $chrome,
        private readonly SettingRepository $settings,
        private readonly SettingsAdminRepository $save,
        private readonly CoverUpload $covers,
        private readonly ArtworkAdminRepository $artworks,
        private readonly CategoryRepository $categories,
        private readonly PageAdminRepository $pages,
    ) {
    }

    /**
     * Contenu d'une section (revue du 2026-09-24).
     */
    public function editSection(Request $request): Response
    {
        $section = $this->section($request);

        return $this->sectionForm($request, $section, HomeSectionForm::toForm($section, $this->document($section)));
    }

    public function updateSection(Request $request): Response
    {
        $section = $this->section($request);
        $document = $this->document($section);

        // Champs SCALAIRES : on lit exactement ceux que le formulaire expose.
        $input = [];
        foreach ([...array_keys(HomeSectionForm::toForm($section, [])), 'fond_retirer', 'portrait_retirer'] as $champ) {
            $input[$champ] = $request->input($champ);
        }

        try {
            $mediaId = match ($section) {
                'hero' => $this->covers->resolve($request, 'fond_fichier', 'fond'),
                'atelier' => $this->covers->resolve($request, 'portrait_fichier', 'portrait'),
                default => null,
            };
        } catch (UploadRejected $exception) {
            return $this->sectionForm(
                $request,
                $section,
                array_map(static fn (?string $v): string => (string) $v, $input),
                $exception->reason()->message(),
                422,
            );
        }

        $key = HomeSectionForm::settingKey($section);
        $this->save->save($key, HomeSectionForm::apply($section, $document, $input, $mediaId), $this->chrome->now());
        $this->chrome->audit()->record($this->chrome->currentUserId(), $key, $request, 'setting', null);

        return RedirectResponse::to($request->basePath . '/admin/accueil/' . $section);
    }

    /**
     * @param array<string, string> $valeurs
     */
    private function sectionForm(
        Request $request,
        string $section,
        array $valeurs,
        ?string $erreur = null,
        int $status = 200,
    ): Response {
        $oeuvres = [];
        if ($section === 'vitrine') {
            foreach ($this->artworks->findFiltered() as $oeuvre) {
                $traductions = is_array($oeuvre['translations'] ?? null) ? $oeuvre['translations'] : [];
                $titre = $traductions['fr']['title'] ?? null;
                $oeuvres[(int) $oeuvre['id']] = (is_string($titre) ? $titre : '') . ' (' . $oeuvre['reference'] . ')';
            }
        }

        $rubriques = [];
        foreach ($this->categories->findPublished() as $rubrique) {
            $rubriques[$rubrique->id] = $rubrique->title(Locale::Fr);
        }

        return $this->chrome->page($request, 'admin/accueil/section', [
            'titre' => 'Accueil — ' . HomeBlock::LABELS[$section],
            'section' => $section,
            'page' => $this->pages->idOfCode('home'),
            'valeurs' => $valeurs,
            'oeuvres' => $oeuvres,
            'rubriques' => $rubriques,
            'erreur' => $erreur,
        ], $status);
    }

    private function section(Request $request): string
    {
        $section = (string) $request->attribute('section');

        if (!HomeSectionForm::isEditable($section)) {
            throw new NotFoundException('Section sans contenu éditable.');
        }

        return $section;
    }

    /**
     * @return array<string, mixed>
     */
    private function document(string $section): array
    {
        return $this->settings->json(HomeSectionForm::settingKey($section));
    }
}
