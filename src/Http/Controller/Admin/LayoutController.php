<?php

declare(strict_types=1);

namespace App\Http\Controller\Admin;

use APress\Core\RedirectResponse;
use APress\Core\Request;
use APress\Core\Response;
use APress\Core\Composition\ContentBlock;
use App\Domain\Editorial\ContentTemplate;
use App\Repository\Admin\SettingsAdminRepository;
use App\Repository\ContentBlockRepository;
use App\Repository\SettingRepository;
use APress\Core\Composition\BlockPlacement;
use App\Service\View\AdminChrome;
use APress\Core\Composition\BlockRegistry;

/**
 * Boutique › Mise en page : modèles de contenu composés par glisser-déposer
 * (retours du 2026-09-25). Ceux des galeries et des œuvres y restent ; ceux des
 * pages, actus et de la page contact, jusqu’à ce que ces contenus adoptent les
 * templates de Paramètres › Templates (spec 12, lots T4 et T5).
 *
 * Un compositeur par type (page, actualité, galerie, contact, œuvre) : les
 * sections du type et les blocs génériques à gauche, le modèle à droite.
 * Chaque type poste sa composition en JSON (`template_{type}`) ; un « Nouveau
 * bloc » est créé dans la bibliothèque, ContentTemplate valide le reste et
 * remet les sections obligatoires.
 */
final class LayoutController
{
    public function __construct(
        private readonly AdminChrome $chrome,
        private readonly SettingRepository $settings,
        private readonly SettingsAdminRepository $save,
        private readonly ContentBlockRepository $library,
        private readonly BlockPlacement $placement,
        private readonly BlockRegistry $blockTypes,
    ) {
    }

    public function edit(Request $request): Response
    {
        $bibliotheque = [];
        foreach ($this->library->all() as $bloc) {
            $bibliotheque[$bloc->id] = $bloc->name;
        }

        $modeles = [];
        foreach (ContentTemplate::TYPES as $type => [, $definition]) {
            $sections = ContentTemplate::fromStored($type, $this->settings->json(ContentTemplate::settingKey($type)))->sections();

            $entrees = [];
            foreach ($sections as $cle) {
                $id = ContentBlock::idFromKey($cle);
                if ($id === null) {
                    $entrees[] = [
                        'item' => ['type' => $cle],
                        'label' => $definition[$cle][0] ?? $cle,
                        'required' => ContentTemplate::isRequired($type, $cle),
                    ];
                } elseif (isset($bibliotheque[$id])) {
                    $entrees[] = [
                        'item' => ['type' => 'block', 'ref' => (string) $id],
                        'label' => 'Bloc : ' . $bibliotheque[$id],
                        'editUrl' => $request->basePath . '/admin/blocs/' . $id,
                    ];
                }
            }
            $modeles[$type] = $entrees;
        }

        return $this->chrome->page($request, 'admin/mise-en-page/index', [
            'titre' => 'Mise en page',
            'modeles' => $modeles,
            'bibliotheque' => $bibliotheque,
            'presets' => $this->blockTypes->presets(),
        ]);
    }

    public function update(Request $request): Response
    {
        $now = $this->chrome->now();

        foreach (ContentTemplate::TYPES as $type => [$libelle]) {
            $json = $request->input('template_' . $type);
            if ($json === null) {
                continue;
            }

            $cles = $this->placement->keysFromJson($json, 'mise en page ' . mb_strtolower($libelle));
            $cle = ContentTemplate::settingKey($type);
            $this->save->save($cle, ContentTemplate::fromList($type, $cles)->sections(), $now);
            $this->chrome->audit()->record($this->chrome->currentUserId(), $cle, $request, 'setting', null);
        }

        return RedirectResponse::to($request->basePath . '/admin/mise-en-page');
    }
}
