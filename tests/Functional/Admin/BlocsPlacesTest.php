<?php

declare(strict_types=1);

namespace Tests\Functional\Admin;

use Tests\Support\ActusAdmin;
use Tests\Support\AdminTestCase;
use Tests\Support\Factory\ArtworkFactory;
use Tests\Support\Factory\CategoryFactory;
use Tests\Support\Factory\PostFactory;
use Tests\Support\Factory\UserFactory;

/**
 * Blocs de la bibliothèque placés par référence (retours du 2026-09-25) : sur
 * l'accueil et une actu, depuis leur page (spec 12, lot T5) ; sur une œuvre ou
 * une galerie, depuis Mise en page. La page rend chaque bloc à sa place.
 */
final class BlocsPlacesTest extends AdminTestCase
{
    use ActusAdmin;

    private int $banniere;

    protected function setUp(): void
    {
        parent::setUp();

        (new UserFactory($this->pdo))->withEmail('artiste@example.test')->create();
        $this->seConnecter('artiste@example.test');

        $this->pdo->exec("INSERT INTO content_blocks (name, blocks_fr, blocks_en, created_at, updated_at) VALUES (
            'Bannière d’automne',
            '[{\"id\":\"b1\",\"type\":\"hero\",\"version\":1,\"props\":{\"title\":\"Salon d’automne\",\"height\":\"small\"}}]',
            NULL, NOW(), NOW())");
        $this->banniere = (int) $this->pdo->lastInsertId();
    }

    public function test_l_accueil_rend_le_bloc_a_sa_place(): void
    {
        $this->pdo->exec("INSERT INTO settings (`key`, value, updated_at) VALUES ('home.contact', '{\"fr\":{\"title\":\"Rester en lien\"}}', NOW())");
        $this->assertSame(302, $this->composer('home', [
            ['type' => 'accueil-contact'], $this->reference($this->banniere), $this->reference(999999),
        ], 'Accueil')->status);

        $this->assertStringContainsString('Bannière d’automne', $this->get('/cedric-taldu/admin/pages/' . $this->idDePage('home'))->body);

        $accueil = $this->get('/cedric-taldu/fr/')->body;
        $this->assertMatchesRegularExpression('~<div class="bloc-place">\s*<section class="bloc bloc-hero~', $accueil);
        $this->assertLessThan(strpos($accueil, 'Salon d’automne'), strpos($accueil, 'Rester en lien'));
    }

    public function test_une_actu_place_un_bloc_entre_ses_sections(): void
    {
        $id = (new PostFactory($this->pdo))->publishedAt('2026-06-01 09:00:00')
            ->translated('fr', 'vernissage', 'Vernissage', body: '<p>Le corps.</p>')->create();

        $this->postAvecJeton($this->ficheActu($id), [
            'titre_fr' => 'Vernissage', 'corps_fr' => '<p>Le corps.</p>',
            'blocs_fr' => json_encode([['type' => 'field:header'], $this->reference($this->banniere), ['type' => 'field:body']], JSON_THROW_ON_ERROR),
        ]);

        $article = $this->get('/cedric-taldu/fr/actus/vernissage')->body;
        $this->assertLessThan(strpos($article, 'Salon d’automne'), strpos($article, '<h1'));
        $this->assertLessThan(strpos($article, 'Le corps.'), strpos($article, 'Salon d’automne'));
    }

    public function test_une_mise_en_page_place_un_bloc_et_cree_les_nouveaux(): void
    {
        $galerie = (new CategoryFactory($this->pdo))->translated('fr', 'encres', 'Encres')->create();
        (new ArtworkFactory($this->pdo))->translated('fr', 'pilier', 'Pilier')->create($galerie);
        $avant = (int) $this->pdo->query('SELECT COUNT(*) FROM content_blocks')->fetchColumn();

        $ecran = $this->get('/cedric-taldu/admin/mise-en-page')->body;
        $this->assertStringContainsString('Bannière d’automne', $ecran);
        $this->assertStringContainsString(jsonAttr(['type' => 'new', 'ref' => 'section-2']), $ecran);

        $this->postAvecJeton('/cedric-taldu/admin/mise-en-page', ['template_artwork' => json_encode([
            ['type' => 'block', 'ref' => (string) $this->banniere],
            ['type' => 'main'],
            ['type' => 'new', 'ref' => 'cta'],
            ['type' => 'new', 'ref' => 'inconnu'],
            ['type' => 'block', 'ref' => '999999'],
        ], JSON_THROW_ON_ERROR)]);

        // Un seul bloc créé : le modèle inconnu et le bloc absent sont ignorés.
        $this->assertSame($avant + 1, (int) $this->pdo->query('SELECT COUNT(*) FROM content_blocks')->fetchColumn());
        $oeuvre = $this->get('/cedric-taldu/fr/oeuvre/pilier')->body;
        $this->assertLessThan(strpos($oeuvre, 'Un titre qui donne envie'), strpos($oeuvre, 'Salon d’automne'));
    }

    public function test_un_bloc_supprime_disparait_de_la_page_sans_la_casser(): void
    {
        $this->composer('home', [$this->reference($this->banniere), ['type' => 'accueil-contact']], 'Accueil');
        $this->postAvecJeton('/cedric-taldu/admin/blocs/' . $this->banniere . '/suppression');

        $reponse = $this->requete('GET', '/cedric-taldu/fr/');
        $this->assertSame(200, $reponse->status);
        $this->assertStringNotContainsString('Salon d’automne', $reponse->body);
    }

    /**
     * @return array{type: string, props: array{ref: string}}
     */
    private function reference(int $id): array
    {
        return ['type' => 'library', 'props' => ['ref' => (string) $id]];
    }
}
