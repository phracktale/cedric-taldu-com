<?php

declare(strict_types=1);

namespace Tests\Functional\Admin;

use Tests\Support\AdminTestCase;
use Tests\Support\Factory\UserFactory;

/**
 * Navigation du back-office en rubriques (retours du 2026-09-25).
 */
final class MenuAdminGroupesTest extends AdminTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        (new UserFactory($this->pdo))->withEmail('artiste@example.test')->create();
        $this->seConnecter('artiste@example.test');
    }

    public function test_les_entrees_sont_regroupees_par_rubrique(): void
    {
        // Menu latéral façon WordPress (lot T0) : une entrée par rubrique, et
        // aucun <details> qui s'ouvrirait par-dessus la page (2026-10-29).
        $corps = $this->requete('GET', '/cedric-taldu/admin/commandes')->body;

        $this->assertStringNotContainsString('<details class="admin-groupe', $corps);
        $this->assertMatchesRegularExpression('~<li class="menu-top">\s*<a class="menu-top-lien"[^>]*>\s*<span class="picto"[^>]*>[^<]*</span> Contenus~', $corps);
        $this->assertStringContainsString('href="/cedric-taldu/admin/commandes"', $corps);
        $this->assertStringContainsString('<li class="wp-submenu-separateur" role="separator"></li>', $corps);
    }

    public function test_la_rubrique_courante_est_signalee(): void
    {
        $corps = $this->requete('GET', '/cedric-taldu/admin/commandes')->body;

        $this->assertMatchesRegularExpression(
            '~<li class="menu-top wp-has-current-submenu">\s*<a class="menu-top-lien"[^>]* aria-current="true">\s*<span class="picto"[^>]*>[^<]*</span> Boutique~',
            $corps,
        );
    }
}
