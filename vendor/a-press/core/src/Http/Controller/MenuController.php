<?php

declare(strict_types=1);

namespace APress\Core\Http\Controller;

use APress\Core\Navigation\LinkDirectory;
use APress\Core\Navigation\NavMenu;
use APress\Core\RedirectResponse;
use APress\Core\Repository\SettingRepository;
use APress\Core\Repository\SettingsAdminRepository;
use APress\Core\Request;
use APress\Core\Response;
use APress\Core\Ui\AdminPages;

/**
 * Menus du site composés par glisser-déposer (retours du 2026-09-25).
 *
 * Palette : les destinations du site, celles du cœur et des extensions
 * (LinkDirectory), et un lien direct. Deux zones : menu principal et menu du
 * pied de page. Chaque zone poste sa composition en JSON (champ caché tenu à
 * jour par composer.js) ; NavMenu la valide entrée par entrée.
 */
final class MenuController
{
    public function __construct(
        private readonly AdminPages $chrome,
        private readonly SettingRepository $settings,
        private readonly SettingsAdminRepository $save,
        private readonly LinkDirectory $links,
    ) {
    }

    public function edit(Request $request): Response
    {
        $cles = array_keys($this->links->all());

        return $this->chrome->page($request, 'admin/menu/index', [
            'titre' => 'Menu',
            'palette' => $this->links->groups(),
            'libelles' => array_map(static fn ($cible): string => $cible->label, $this->links->all()),
            'principal' => NavMenu::fromStored($this->settings->json(NavMenu::MAIN_SETTING), $this->links->defaultMain(), $cles),
            'pied' => NavMenu::fromStored($this->settings->json(NavMenu::FOOTER_SETTING), $this->links->defaultFooter(), $cles),
        ]);
    }

    public function update(Request $request): Response
    {
        $cles = array_keys($this->links->all());
        $now = $this->chrome->now();

        foreach (['menu_principal' => NavMenu::MAIN_SETTING, 'menu_pied' => NavMenu::FOOTER_SETTING] as $champ => $reglage) {
            $json = $request->input($champ);

            if ($json !== null) {
                $this->save->save($reglage, NavMenu::fromJson($json, $cles)->toArray(), $now);
            }
        }

        $this->chrome->audit()->record($this->chrome->currentUserId(), NavMenu::MAIN_SETTING, $request, 'setting', null);

        return RedirectResponse::to($request->basePath . '/admin/menu');
    }
}
