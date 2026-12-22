<?php

declare(strict_types=1);

namespace APress\Core\Http\Controller;

use APress\Core\Exception\NotFoundException;
use APress\Core\RedirectResponse;
use APress\Core\Request;
use APress\Core\Response;
use APress\Core\Editorial\HomeBlockData;
use APress\Core\Editorial\HomeSection;
use APress\Core\Editorial\HomeSectionForm;
use APress\Core\Editorial\HomeSections;
use APress\Core\Navigation\LinkDirectory;
use APress\Core\Repository\PageAdminRepository;
use APress\Core\Repository\SettingsAdminRepository;
use APress\Core\Repository\SettingRepository;
use APress\Core\Media\CoverUpload;
use APress\Core\Exception\UploadRejected;
use APress\Core\Ui\AdminPages;

/**
 * Contenu des blocs de l'accueil (revue du 2026-09-24).
 *
 * La page Accueil se compose dans sa fiche, comme les autres (spec 12, lot T5) ;
 * chaque bloc à contenu a son écran, qui édite son réglage `home.*` (textes par
 * langue, CTA, fond du hero, portrait, éléments d'un module d'extension).
 */
final class HomeSectionController
{
    /**
     * @param iterable<HomeBlockData> $extensions
     */
    public function __construct(
        private readonly AdminPages $chrome,
        private readonly SettingRepository $settings,
        private readonly SettingsAdminRepository $save,
        private readonly CoverUpload $covers,
        private readonly PageAdminRepository $pages,
        private readonly HomeSections $sections,
        private readonly HomeSectionForm $form,
        private readonly LinkDirectory $links,
        private readonly iterable $extensions = [],
    ) {
    }

    /**
     * Contenu d'une section (revue du 2026-09-24).
     */
    public function editSection(Request $request): Response
    {
        $section = $this->section($request);

        return $this->sectionForm($request, $section, $this->form->toForm($section->key, $this->document($section)));
    }

    public function updateSection(Request $request): Response
    {
        $section = $this->section($request);
        $document = $this->document($section);

        // Champs SCALAIRES : on lit exactement ceux que le formulaire expose.
        $input = [];
        foreach ([...array_keys($this->form->toForm($section->key, [])), 'fond_retirer', 'portrait_retirer'] as $champ) {
            $input[$champ] = $request->input($champ);
        }

        try {
            $mediaId = match ($section->key) {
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

        $key = $section->setting;
        $this->save->save($key, $this->form->apply($section->key, $document, $input, $mediaId), $this->chrome->now());
        $this->chrome->audit()->record($this->chrome->currentUserId(), $key, $request, 'setting', null);

        return RedirectResponse::to($request->basePath . '/admin/accueil/' . $section->key);
    }

    /**
     * @param array<string, string> $valeurs
     */
    private function sectionForm(
        Request $request,
        HomeSection $section,
        array $valeurs,
        ?string $erreur = null,
        int $status = 200,
    ): Response {
        $choix = [];
        foreach ($section->picks === null ? [] : $this->extensions as $extension) {
            $choix += $extension->options($section->key);
        }

        return $this->chrome->page($request, 'admin/accueil/section', [
            'titre' => 'Accueil — ' . $section->label,
            'section' => $section,
            'page' => $this->pages->idOfCode('home'),
            'valeurs' => $valeurs,
            'choix' => $choix,
            'cibles' => $this->links->buttons(),
            'elements' => $this->links->buttonItems(),
            'erreur' => $erreur,
        ], $status);
    }

    private function section(Request $request): HomeSection
    {
        return $this->sections->find((string) $request->attribute('section'))
            ?? throw new NotFoundException('Section sans contenu éditable.');
    }

    /**
     * @return array<string, mixed>
     */
    private function document(HomeSection $section): array
    {
        return $this->settings->json($section->setting);
    }
}
