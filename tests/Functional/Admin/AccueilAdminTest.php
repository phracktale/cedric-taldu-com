<?php

declare(strict_types=1);

namespace Tests\Functional\Admin;

use Tests\Support\ActusAdmin;
use Tests\Support\AdminTestCase;
use Tests\Support\Factory\UserFactory;

/**
 * L'accueil est une page (spec 12, lot T5) : ses anciennes sections sont des
 * blocs, qu'on ordonne et retire comme les autres.
 */
final class AccueilAdminTest extends AdminTestCase
{
    use ActusAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        (new UserFactory($this->pdo))->withEmail('artiste@example.test')->create();
        $this->seConnecter('artiste@example.test');
    }

    public function test_la_page_accueil_se_compose_dans_l_editeur(): void
    {
        $reponse = $this->get('/cedric-taldu/admin/pages/' . $this->idDePage('home'));

        $this->assertSame(200, $reponse->status);
        $this->assertStringContainsString('name="blocs_fr"', $reponse->body);
        $this->assertStringContainsString('accueil-banniere', $reponse->body);
        $this->assertStringContainsString('Bannière d’accueil', $reponse->body);
        $this->assertStringContainsString('href="/cedric-taldu/admin/accueil/hero"', $reponse->body);
    }

    public function test_la_page_composee_pilote_l_accueil_public(): void
    {
        // Contenu de deux blocs pour qu'ils puissent s'afficher.
        $this->reglage('home.contact', ['fr' => ['title' => 'Rester en lien']]);
        $this->reglage('home.shop', ['fr' => ['title' => 'Acquérir une œuvre']]);

        // Contact d'abord, bannière ensuite ; la boutique n'est pas dans la page.
        $this->composer('home', [['type' => 'accueil-contact'], ['type' => 'accueil-banniere'], ['type' => 'evil']], 'Accueil');

        $corps = $this->requete('GET', '/cedric-taldu/fr/')->body;

        $this->assertLessThan(strpos($corps, '<h1'), strpos($corps, 'id="contact"'));
        $this->assertStringNotContainsString('Acquérir une œuvre', $corps);
        // Les sections obligatoires d'une page ordinaire ne s'y ajoutent pas.
        $this->assertSame(1, substr_count($corps, '<h1'));
        $this->assertStringNotContainsString('page-corps', $corps);
    }

    public function test_les_blocs_de_l_accueil_servent_aussi_ailleurs(): void
    {
        (new \Tests\Support\Factory\PostFactory($this->pdo))->publishedAt('2026-06-01 09:00:00')
            ->translated('fr', 'vernissage', 'Vernissage')->create();

        $this->composer('about', [['type' => 'field:header'], ['type' => 'field:body'], ['type' => 'derniers-articles']], 'À propos');

        $corps = $this->get('/cedric-taldu/fr/a-propos')->body;
        $this->assertStringContainsString('/cedric-taldu/fr/actus/vernissage', $corps);
        $this->assertStringContainsString('class="actu-liste"', $corps);
    }

    public function test_l_accueil_actus_et_contact_ne_se_depublient_ni_ne_se_suppriment(): void
    {
        foreach (['home' => '/fr/', 'news' => '/fr/actus', 'contact' => '/fr/contact'] as $code => $adresse) {
            $fiche = '/cedric-taldu/admin/pages/' . $this->idDePage($code);
            $this->postAvecJeton($fiche . '/publication');
            $this->assertSame(409, $this->postAvecJeton($fiche . '/suppression')->status);
            $this->assertSame(200, $this->get('/cedric-taldu' . $adresse)->status, $code);
        }
    }

    public function test_l_enregistrement_sans_jeton_csrf_est_refuse(): void
    {
        $reponse = $this->requete('POST', '/cedric-taldu/admin/pages/' . $this->idDePage('home'), post: ['titre_fr' => 'X']);

        $this->assertContains($reponse->status, [403, 419]);
    }

    /**
     * @param array<mixed> $valeur
     */
    private function reglage(string $cle, array $valeur): void
    {
        $this->pdo->prepare('INSERT INTO settings (`key`, value, updated_at) VALUES (:k, :v, NOW())')
            ->execute(['k' => $cle, 'v' => json_encode($valeur, JSON_THROW_ON_ERROR)]);
    }
}
