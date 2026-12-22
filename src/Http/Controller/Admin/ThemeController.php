<?php

declare(strict_types=1);

namespace App\Http\Controller\Admin;

use APress\Core\Exception\NotFoundException;
use APress\Core\RedirectResponse;
use APress\Core\Request;
use APress\Core\Response;
use APress\Core\SessionInterface;
use APress\Core\Theme\ThemeRegistry;
use APress\Core\Theme\ThemeType;
use App\Repository\Admin\SettingsAdminRepository;
use App\Repository\SettingRepository;
use APress\Core\Auth\AdminSession;
use App\Service\View\AdminChrome;

/**
 * Paramètres › Thèmes (A-Press, lot 4) : habillage du site public.
 *
 * Le back-office n'a pas de thème : il est présenté comme WordPress (lot T0).
 * Le choix est un réglage (`theme.front`), historisé comme les autres. Réservé aux comptes qui gèrent les réglages.
 */
final class ThemeController
{
    public const SETTING = 'theme.front';
    /** Thème livré avec le site, dont les gabarits servent aussi de repli. */
    public const DEFAULT = 'cedrictaldu';
    private const MESSAGE = 'admin.themes.message';

    public function __construct(
        private readonly AdminChrome $chrome,
        private readonly AdminSession $session,
        private readonly ThemeRegistry $themes,
        private readonly SettingRepository $settings,
        private readonly SettingsAdminRepository $settingsAdmin,
        private readonly SessionInterface $flash,
    ) {
    }

    public function index(Request $request): Response
    {
        $this->authorize();

        $message = $this->flash->get(self::MESSAGE);
        $this->flash->remove(self::MESSAGE);

        return $this->chrome->page($request, 'admin/themes/index', [
            'titre' => 'Thèmes',
            'themes' => $this->themes->all(ThemeType::Front),
            'erreurs' => $this->themes->errors(ThemeType::Front),
            'actif' => self::active($this->settings, $this->themes),
            'message' => $message,
        ]);
    }

    public function activate(Request $request): Response
    {
        $this->authorize();

        $name = $request->attribute('name');
        $name = is_string($name) ? $name : '';
        $theme = $this->themes->find(ThemeType::Front, $name);

        if ($theme === null) {
            $this->flash->set(self::MESSAGE, 'Thème inconnu ou incompatible : rien n’a été changé.');

            return RedirectResponse::to($request->basePath . '/admin/themes');
        }

        $this->settingsAdmin->save(self::SETTING, ['name' => $name], $this->chrome->now());
        $this->chrome->audit()->record($this->chrome->currentUserId(), 'theme.activate', $request, 'setting', null, ['theme' => $name]);
        $this->flash->set(self::MESSAGE, sprintf('Thème « %s » appliqué au site.', $theme->label));

        return RedirectResponse::to($request->basePath . '/admin/themes');
    }

    /**
     * Nom du thème de façade actif : celui du réglage s'il est utilisable,
     * sinon celui livré avec le site.
     */
    public static function active(SettingRepository $settings, ThemeRegistry $themes): string
    {
        $name = $settings->json(self::SETTING)['name'] ?? null;

        return is_string($name) && $themes->find(ThemeType::Front, $name) !== null ? $name : self::DEFAULT;
    }

    private function authorize(): void
    {
        $user = $this->session->currentUser();

        if ($user === null || !$user->role->canManageSettings()) {
            throw new NotFoundException();
        }
    }
}
