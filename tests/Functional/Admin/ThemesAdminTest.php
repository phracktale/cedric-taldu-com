<?php

declare(strict_types=1);

namespace Tests\Functional\Admin;

use APress\Core\Theme\ThemeRegistry;
use Tests\Support\AdminTestCase;
use Tests\Support\Factory\UserFactory;

/**
 * Paramètres › Thèmes : choisir l'habillage du SITE PUBLIC (lot T0,
 * 12-refonte-templates-et-pages §6). Le back-office, lui, n'a qu'une
 * présentation, celle de WordPress.
 */
final class ThemesAdminTest extends AdminTestCase
{
    private const PAGE = '/cedric-taldu/admin/themes';
    private const ACCUEIL = '/cedric-taldu/fr/';

    protected function setUp(): void
    {
        parent::setUp();

        (new UserFactory($this->pdo))->withEmail('admin@example.test')->create();
        (new UserFactory($this->pdo))->withEmail('redaction@example.test')->asEditor()->create();
    }

    /** Un second thème, « essai », à côté de celui du site. */
    private function avecThemeDEssai(): void
    {
        $this->withService(
            ThemeRegistry::class,
            static fn (): ThemeRegistry => new ThemeRegistry(dirname(__DIR__, 2) . '/Support/fixtures/themes', '0.16.0'),
        );
    }

    private function enregistrer(string $cle, string $theme): void
    {
        $this->pdo->prepare('INSERT INTO settings (`key`, value, updated_at) VALUES (?, ?, NOW())')
            ->execute([$cle, json_encode(['name' => $theme])]);
    }

    public function test_la_page_liste_le_theme_du_site_et_le_montre_actif(): void
    {
        $this->seConnecter('admin@example.test');

        $reponse = $this->requete('GET', self::PAGE);

        $this->assertSame(200, $reponse->status);
        $this->assertMatchesRegularExpression('#<strong>Cédric Taldu</strong>.*?<td>Actif</td>#s', $reponse->body);
        $this->assertStringNotContainsString('Classique', $reponse->body);
        $this->assertStringNotContainsString('Façon WordPress', $reponse->body);
        $this->assertStringNotContainsString(self::PAGE . '/cedrictaldu/activer', $reponse->body);
    }

    public function test_par_defaut_le_site_public_porte_le_theme_cedrictaldu(): void
    {
        $accueil = $this->requete('GET', self::ACCUEIL);

        $this->assertSame(200, $accueil->status);
        $this->assertStringContainsString('/cedric-taldu/assets/css/themes/cedrictaldu.css', $accueil->body);
        $this->assertStringNotContainsString('css/site.css', $accueil->body);
    }

    public function test_activer_un_theme_change_le_site_public_et_pas_le_back_office(): void
    {
        $this->avecThemeDEssai();
        $this->seConnecter('admin@example.test');

        $this->assertSame(302, $this->postAvecJeton(self::PAGE . '/essai/activer')->status);
        $accueil = $this->requete('GET', self::ACCUEIL);
        $tableau = $this->requete('GET', '/cedric-taldu/admin');

        $this->assertSame(200, $accueil->status);
        $this->assertStringContainsString('data-theme="essai"', $accueil->body);
        // Ce que le thème ne fournit pas vient du thème livré avec le site.
        $this->assertStringContainsString('<section', $accueil->body);
        $this->assertStringContainsString('id="wpadminbar"', $tableau->body);
        $this->assertStringNotContainsString('data-theme="essai"', $tableau->body);
    }

    public function test_revenir_au_theme_du_site(): void
    {
        $this->avecThemeDEssai();
        $this->seConnecter('admin@example.test');
        $this->postAvecJeton(self::PAGE . '/essai/activer');

        $this->postAvecJeton(self::PAGE . '/cedrictaldu/activer');

        $this->assertStringNotContainsString('data-theme="essai"', $this->requete('GET', self::ACCUEIL)->body);
    }

    public function test_un_theme_enregistre_mais_disparu_ne_casse_pas_le_site(): void
    {
        $this->enregistrer('theme.front', 'supprime');
        $this->seConnecter('admin@example.test');

        $this->assertSame(200, $this->requete('GET', self::ACCUEIL)->status);
        $this->assertStringContainsString('<td>Actif</td>', $this->requete('GET', self::PAGE)->body);
    }

    public function test_l_ancien_reglage_du_back_office_est_sans_effet(): void
    {
        $this->enregistrer('theme.admin', 'classique');
        $this->seConnecter('admin@example.test');

        $this->assertStringContainsString('id="wpadminbar"', $this->requete('GET', '/cedric-taldu/admin')->body);
    }

    public function test_un_theme_inconnu_est_refuse_sans_rien_changer(): void
    {
        $this->seConnecter('admin@example.test');

        $this->postAvecJeton(self::PAGE . '/inconnu/activer');

        $this->assertStringContainsString('Thème inconnu', $this->requete('GET', self::PAGE)->body);
        $nombre = $this->pdo->query("SELECT COUNT(*) FROM settings WHERE `key` = 'theme.front'")?->fetchColumn();
        $this->assertSame(0, (int) $nombre);
    }

    public function test_le_changement_de_theme_est_journalise(): void
    {
        $this->avecThemeDEssai();
        $this->seConnecter('admin@example.test');

        $this->postAvecJeton(self::PAGE . '/essai/activer');

        $nombre = $this->pdo->query("SELECT COUNT(*) FROM audit_log WHERE action = 'theme.activate'")?->fetchColumn();
        $this->assertSame(1, (int) $nombre);
    }

    public function test_un_compte_redaction_ne_change_pas_le_theme(): void
    {
        $this->seConnecter('redaction@example.test');

        $this->assertSame(404, $this->requete('GET', self::PAGE)->status);
        $this->assertSame(404, $this->postAvecJeton(self::PAGE . '/cedrictaldu/activer')->status);
    }

    public function test_le_menu_mene_a_la_page_themes(): void
    {
        $this->seConnecter('admin@example.test');

        $this->assertStringContainsString('href="' . self::PAGE . '"', $this->requete('GET', '/cedric-taldu/admin')->body);
    }
}
