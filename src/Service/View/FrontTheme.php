<?php

declare(strict_types=1);

namespace App\Service\View;

use APress\Core\Theme\ThemeRegistry;
use APress\Core\Theme\ThemeType;
use APress\Core\Repository\SettingRepository;

/**
 * Thème du site public : celui de Paramètres › Thèmes, et derrière lui un thème
 * de repli dont les gabarits servent toujours — un thème disparu, incompatible
 * ou partiel ne casse aucune page.
 */
final class FrontTheme
{
    public const SETTING = 'theme.front';

    /**
     * @param string $base nom du thème de repli, voir base()
     */
    public function __construct(
        private readonly SettingRepository $settings,
        private readonly ThemeRegistry $themes,
        private readonly string $base,
    ) {
    }

    /**
     * Repli : le thème demandé (APP_THEME) s'il rend une page entière, sinon le
     * premier du dossier qui le peut. Vide si aucun ne convient.
     */
    public static function base(string $directory, ?string $preferred): string
    {
        $complet = static fn (string $theme): bool => preg_match('/^[a-z0-9][a-z0-9-]*$/D', $theme) === 1
            && is_file($directory . '/' . $theme . '/templates/layouts/public.php');

        if ($preferred !== null && $complet($preferred)) {
            return $preferred;
        }

        $dossiers = is_dir($directory) ? (scandir($directory) ?: []) : [];

        return array_values(array_filter($dossiers, $complet))[0] ?? '';
    }

    /** Nom du thème actif : celui du réglage s'il est utilisable, sinon le repli. */
    public function active(): string
    {
        $name = $this->settings->json(self::SETTING)['name'] ?? null;

        return is_string($name) && $this->themes->find(ThemeType::Front, $name) !== null ? $name : $this->base;
    }

    public function templatesDirectory(): ?string
    {
        return $this->themes->find(ThemeType::Front, $this->active())?->templatesDirectory();
    }
}
