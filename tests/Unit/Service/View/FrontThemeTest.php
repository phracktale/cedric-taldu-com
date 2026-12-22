<?php

declare(strict_types=1);

namespace Tests\Unit\Service\View;

use App\Service\View\FrontTheme;
use PHPUnit\Framework\TestCase;

/**
 * Thème de repli du site public : celui qui sait rendre une page entière, sans
 * que le code en connaisse le nom (lot A0).
 */
final class FrontThemeTest extends TestCase
{
    private string $dossier;

    protected function setUp(): void
    {
        $this->dossier = sys_get_temp_dir() . '/ct-themes-' . bin2hex(random_bytes(4));
        mkdir($this->dossier . '/aaa-partiel/templates', recursive: true);
        foreach (['bois', 'craie'] as $theme) {
            mkdir($this->dossier . '/' . $theme . '/templates/layouts', recursive: true);
            touch($this->dossier . '/' . $theme . '/templates/layouts/public.php');
        }
    }

    protected function tearDown(): void
    {
        foreach (['bois', 'craie'] as $theme) {
            unlink($this->dossier . '/' . $theme . '/templates/layouts/public.php');
            rmdir($this->dossier . '/' . $theme . '/templates/layouts');
        }
        foreach (['aaa-partiel', 'bois', 'craie'] as $theme) {
            rmdir($this->dossier . '/' . $theme . '/templates');
            rmdir($this->dossier . '/' . $theme);
        }
        rmdir($this->dossier);
    }

    public function test_le_premier_theme_complet_sert_de_repli(): void
    {
        $this->assertSame('bois', FrontTheme::base($this->dossier, null));
    }

    public function test_l_environnement_choisit_le_repli(): void
    {
        $this->assertSame('craie', FrontTheme::base($this->dossier, 'craie'));
    }

    public function test_un_choix_impossible_est_ignore(): void
    {
        $this->assertSame('bois', FrontTheme::base($this->dossier, 'aaa-partiel'));
        $this->assertSame('bois', FrontTheme::base($this->dossier, '../../etc'));
        $this->assertSame('', FrontTheme::base($this->dossier . '/absent', null));
    }
}
