<?php

declare(strict_types=1);

namespace Tests\Functional\Admin;

use Tests\Support\ActusAdmin;
use Tests\Support\AdminTestCase;
use Tests\Support\Factory\PageFactory;
use Tests\Support\Factory\PostFactory;
use Tests\Support\Factory\UserFactory;

/**
 * Accueil, Contact et Actus ont quitté le menu (spec 12, lot T5) : leurs
 * adresses d'administration mènent à la page qui les remplace. Et une page créée
 * en back-office se pose dans le menu du site.
 */
final class AnciensEcransTest extends AdminTestCase
{
    use ActusAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        (new UserFactory($this->pdo))->withEmail('artiste@example.test')->create();
        $this->seConnecter('artiste@example.test');
    }

    public function test_les_anciens_ecrans_menent_a_leur_page(): void
    {
        foreach (['accueil' => 'home', 'contact' => 'contact', 'actus' => 'news'] as $ecran => $code) {
            $this->assertRedirige('/admin/' . $ecran, '/admin/pages/' . $this->idDePage($code));
        }
        $this->assertRedirige('/admin/actus/nouvel-article', '/admin/pages/nouvelle?parent=' . $this->idDePage('news'));
    }

    public function test_l_ancienne_fiche_d_une_actu_mene_a_sa_page(): void
    {
        $id = (new PostFactory($this->pdo))->translated('fr', 'vernissage', 'Vernissage')->create();
        $this->pdo->exec("UPDATE pages SET legacy_post_id = 3 WHERE id = {$id}");

        $this->assertRedirige('/admin/actus/3', '/admin/pages/' . $id);
        $this->assertSame(404, $this->get('/cedric-taldu/admin/actus/999999')->status);
    }

    public function test_une_page_creee_se_pose_dans_le_menu_du_site(): void
    {
        $id = (new PageFactory($this->pdo))->translated('fr', 'presse', 'Dossier de presse')->create();
        $brouillon = (new PageFactory($this->pdo))->translated('fr', 'secret', 'Page secrète')->create(false);

        $this->assertStringContainsString('Dossier de presse', $this->get('/cedric-taldu/admin/menu')->body);

        $this->postAvecJeton('/cedric-taldu/admin/menu', ['menu_principal' => json_encode([
            ['type' => 'page', 'ref' => (string) $id], ['type' => 'page', 'ref' => (string) $brouillon], ['type' => 'contact'],
        ], JSON_THROW_ON_ERROR)]);

        $corps = $this->get('/cedric-taldu/fr/')->body;
        $this->assertMatchesRegularExpression('~<a href="/cedric-taldu/fr/presse">Dossier de presse</a>~', $corps);
        $this->assertStringNotContainsString('Page secrète', $corps);
        $this->assertMatchesRegularExpression(
            '~<a href="/cedric-taldu/fr/presse" aria-current="page">~',
            $this->get('/cedric-taldu/fr/presse')->body,
        );
    }

    private function assertRedirige(string $de, string $vers): void
    {
        $reponse = $this->get('/cedric-taldu' . $de);

        $this->assertSame(302, $reponse->status, $de);
        $this->assertSame('/cedric-taldu' . $vers, $reponse->header('Location'), $de);
    }
}
