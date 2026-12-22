<?php

declare(strict_types=1);

namespace Tests\Functional\Admin;

use APress\Core\Composition\Composition;
use APress\Core\Composition\TemplateKind;
use APress\Core\Repository\PdoTemplateRepository;
use Tests\Support\AdminTestCase;
use Tests\Support\Factory\MediaFactory;
use Tests\Support\Factory\UserFactory;

/**
 * Paramètres › Templates (spec 12, lot T2) : la liste des titres, « Nouvelle
 * template », et par ligne Éditer, Archiver, Restaurer ou Supprimer.
 */
final class TemplatesAdminTest extends AdminTestCase
{
    private const ADMIN = '/cedric-taldu/admin/templates';

    private PdoTemplateRepository $templates;

    protected function setUp(): void
    {
        parent::setUp();

        (new UserFactory($this->pdo))->withEmail('artiste@example.test')->create();
        $this->seConnecter('artiste@example.test');
        $this->templates = new PdoTemplateRepository($this->pdo);
    }

    public function test_l_ecran_ne_montre_que_les_titres_et_la_creation(): void
    {
        $corps = $this->requete('GET', self::ADMIN)->body;

        foreach (['Page générique', 'Rubrique générique', 'Actus', 'Contact'] as $titre) {
            $this->assertStringContainsString($titre, $corps);
        }
        $this->assertStringContainsString('href="' . self::ADMIN . '/nouvelle"', $corps);
        $this->assertStringNotContainsString('data-block-editor', $corps);
    }

    public function test_une_template_livree_ne_propose_qu_editer(): void
    {
        $livree = $this->templates->defaultFor(TemplateKind::Page)->id;
        $corps = $this->requete('GET', self::ADMIN)->body;

        $this->assertStringContainsString('href="' . self::ADMIN . '/' . $livree . '"', $corps);
        $this->assertStringNotContainsString('/' . $livree . '/archivage"', $corps);

        $this->assertSame(409, $this->postAvecJeton(self::ADMIN . '/' . $livree . '/archivage')->status);
        $this->assertFalse($this->templates->find($livree)?->isArchived());
    }

    public function test_une_nouvelle_template_se_cree_puis_se_compose(): void
    {
        $reponse = $this->postAvecJeton(self::ADMIN, ['titre' => ' Portfolio ', 'type' => 'rubrique']);

        $this->assertSame(302, $reponse->status);
        $id = $this->derniere();
        $this->assertSame(self::ADMIN . '/' . $id, $reponse->header('Location'));
        $template = $this->templates->find($id);
        $this->assertSame('Portfolio', $template?->title);
        $this->assertSame(TemplateKind::Rubrique, $template->kind);
        $this->assertSame($this->templates->defaultFor(TemplateKind::Rubrique)->composition, $template->composition);

        $corps = $this->requete('GET', self::ADMIN . '/' . $id)->body;
        $this->assertStringContainsString('data-block-editor', $corps);
        $this->assertStringContainsString('name="composition"', $corps);
        $this->assertStringContainsString('value="Portfolio"', $corps);
        $this->assertStringContainsString('Pages de la rubrique', $corps);
    }

    public function test_une_saisie_invalide_ne_cree_rien(): void
    {
        $avant = count($this->templates->active());

        $this->assertSame(422, $this->postAvecJeton(self::ADMIN, ['titre' => '  ', 'type' => 'page'])->status);
        $this->assertSame(422, $this->postAvecJeton(self::ADMIN, ['titre' => 'Essai', 'type' => 'evil'])->status);

        $this->assertCount($avant, $this->templates->active());
    }

    public function test_la_composition_enregistree_est_validee_par_le_serveur(): void
    {
        $id = $this->creer();
        $this->postAvecJeton('/cedric-taldu/admin/blocs', ['nom' => 'Encart', 'modele' => 'cta']);
        $bloc = (int) $this->pdo->query('SELECT MAX(id) FROM content_blocks')->fetchColumn();
        $pose = ['type' => 'library', 'props' => ['ref' => (string) $bloc]];
        $corps = ['type' => 'field:body'];
        $colonnes = ['id' => 'c', 'type' => 'columns', 'props' => ['count' => '2'], 'children' => [
            ['id' => 'g', 'type' => 'column', 'children' => [$corps, $pose]],
            ['id' => 'd', 'type' => 'column', 'children' => [$pose, ['type' => 'evil']]],
        ]];

        $this->assertSame(302, $this->postAvecJeton(self::ADMIN . '/' . $id, [
            'titre' => 'Dossier',
            'composition' => json_encode([$pose, $colonnes, $corps, ['type' => 'field:evil']], JSON_THROW_ON_ERROR),
        ])->status);

        $template = $this->templates->find($id);
        $this->assertSame('Dossier', $template?->title);
        // Bloc posé trois fois, inconnus retirés, titre obligatoire remis avant le contenu.
        $this->assertSame(['library', 'field:header', 'columns'], array_column($template->composition, 'type'));
        $this->assertSame(['header', 'body'], Composition::fields($template->composition));
        $this->assertSame([$pose], $template->composition[2]['children'][1]['children']);
    }

    public function test_l_editeur_recoit_la_bibliotheque_avec_ses_illustrations(): void
    {
        $media = (new MediaFactory($this->pdo))->named('encart-vignette')->create();
        $this->pdo->prepare(
            "INSERT INTO content_blocks (name, blocks_fr, illustration_media_id, created_at, updated_at) VALUES ('Encart', '[]', :m, NOW(), NOW())"
        )->execute(['m' => $media]);

        $corps = html_entity_decode($this->requete('GET', self::ADMIN . '/' . $this->creer())->body, ENT_QUOTES | ENT_HTML5);

        $this->assertStringContainsString('"nom":"Encart"', $corps);
        $this->assertStringContainsString('encart-vignette-320.jpg', $corps);
        $this->assertStringContainsString('"nom":"header","libelle":"Titre","obligatoire":true,"illustration":"ill-header"', $corps);
        $this->assertStringContainsString('<symbol id="ill-hero"', $corps);
    }

    public function test_archiver_masque_restaurer_remet_et_supprimer_efface(): void
    {
        $id = $this->creer();

        $this->assertStringNotContainsString('/' . $id . '/suppression"', $this->requete('GET', self::ADMIN)->body);
        $this->assertSame(409, $this->postAvecJeton(self::ADMIN . '/' . $id . '/suppression')->status);

        $this->assertSame(302, $this->postAvecJeton(self::ADMIN . '/' . $id . '/archivage')->status);
        $this->assertStringNotContainsString('Dossier de presse', $this->requete('GET', self::ADMIN)->body);

        $archives = $this->requete('GET', self::ADMIN, query: ['etat' => 'archivees'])->body;
        $this->assertStringContainsString('Dossier de presse', $archives);
        $this->assertStringContainsString('/' . $id . '/restauration"', $archives);
        $this->assertStringContainsString('/' . $id . '/suppression"', $archives);
        $this->assertStringNotContainsString('href="' . self::ADMIN . '/' . $id . '"', $archives);

        $this->assertSame(302, $this->postAvecJeton(self::ADMIN . '/' . $id . '/restauration')->status);
        $this->assertStringContainsString('Dossier de presse', $this->requete('GET', self::ADMIN)->body);

        $this->postAvecJeton(self::ADMIN . '/' . $id . '/archivage');
        $this->assertSame(302, $this->postAvecJeton(self::ADMIN . '/' . $id . '/suppression')->status);
        $this->assertNull($this->templates->find($id));
    }

    public function test_une_template_archivee_ne_se_modifie_plus(): void
    {
        $id = $this->creer();
        $this->postAvecJeton(self::ADMIN . '/' . $id . '/archivage');

        $this->assertSame(302, $this->requete('GET', self::ADMIN . '/' . $id)->status);
        $this->assertSame(409, $this->postAvecJeton(self::ADMIN . '/' . $id, ['titre' => 'Autre', 'composition' => '[]'])->status);
        $this->assertSame('Dossier de presse', $this->templates->find($id)?->title);
    }

    public function test_une_modification_entre_dans_l_historique_et_se_restaure(): void
    {
        $id = $this->creer();
        $origine = $this->templates->find($id)?->composition;
        $this->postAvecJeton(self::ADMIN . '/' . $id, ['titre' => 'Autre', 'composition' => '[{"type":"field:body"},{"type":"field:header"}]']);

        $this->assertStringContainsString('Template « Dossier de presse »', $this->requete('GET', '/cedric-taldu/admin/historique')->body);
        $version = (int) $this->pdo->query("SELECT MAX(id) FROM revisions WHERE subject_type = 'template'")->fetchColumn();

        $this->assertSame(302, $this->postAvecJeton('/cedric-taldu/admin/historique/' . $version . '/restaurer')->status);
        $this->assertSame('Dossier de presse', $this->templates->find($id)?->title);
        $this->assertSame($origine, $this->templates->find($id)?->composition);
    }

    public function test_les_templates_livrees_portent_les_sections_propres_au_site(): void
    {
        $this->assertSame(['header', 'cover', 'body', 'pdf'], Composition::fields($this->templates->defaultFor(TemplateKind::Page)->composition));
        $this->assertSame(['header', 'body', 'form', 'map', 'rgpd'], Composition::fields($this->templates->defaultFor(TemplateKind::Contact)->composition));
    }

    public function test_un_titre_hostile_est_affiche_inerte(): void
    {
        $this->templates->create('"><script>alert(1)</script>', TemplateKind::Page, [Composition::field('header')], $this->horloge->now());

        $corps = $this->requete('GET', self::ADMIN)->body;

        $this->assertStringNotContainsString('<script>alert(1)', $corps);
        $this->assertStringContainsString('&lt;script&gt;alert(1)', $corps);
    }

    public function test_une_template_inconnue_repond_404_et_un_post_sans_jeton_est_refuse(): void
    {
        $this->assertSame(404, $this->requete('GET', self::ADMIN . '/999999')->status);
        $this->assertSame(404, $this->postAvecJeton(self::ADMIN . '/999999/archivage')->status);
        $this->assertContains($this->requete('POST', self::ADMIN, post: ['titre' => 'X', 'type' => 'page'])->status, [403, 419]);
    }

    private function creer(): int
    {
        $this->postAvecJeton(self::ADMIN, ['titre' => 'Dossier de presse', 'type' => 'page']);

        return $this->derniere();
    }

    private function derniere(): int
    {
        return (int) $this->pdo->query('SELECT MAX(id) FROM core_templates')->fetchColumn();
    }
}
