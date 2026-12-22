<?php

declare(strict_types=1);

namespace Tests\Functional\Admin;

use APress\Core\Composition\Composition;
use Tests\Support\AdminTestCase;
use Tests\Support\Factory\UserFactory;

/**
 * Contenus › Pages (spec 12, lot T4) : création, type, template copiée,
 * hiérarchie, adresse libre et suppression.
 */
final class PagesTypeesTest extends AdminTestCase
{
    private const PAGES = '/cedric-taldu/admin/pages';
    private const TEMPLATES = '/cedric-taldu/admin/templates';

    protected function setUp(): void
    {
        parent::setUp();

        (new UserFactory($this->pdo))->withEmail('artiste@example.test')->create();
        $this->seConnecter('artiste@example.test');
    }

    // ------------------------------------------------------------- création

    public function test_l_ecran_de_creation_propose_les_types_et_les_templates_actives(): void
    {
        $active = $this->template('Dossier de presse', 'page', [self::texte('Presse')]);
        $archivee = $this->template('Vieille template', 'page', []);
        $this->postAvecJeton(self::TEMPLATES . '/' . $archivee . '/archivage');

        $corps = $this->get(self::PAGES . '/nouvelle')->body;

        foreach (['page', 'rubrique', 'contact'] as $type) {
            $this->assertStringContainsString('<option value="' . $type . '"', $corps);
        }
        $this->assertStringContainsString('<option value="' . $active . '"', $corps);
        $this->assertStringNotContainsString('Vieille template', $corps);
        $this->assertStringContainsString('href="' . self::PAGES . '/nouvelle"', $this->get(self::PAGES)->body);
    }

    public function test_creer_une_page_applique_page_generique(): void
    {
        $id = $this->creer(['titre_fr' => 'Atelier', 'type' => 'page']);

        $this->assertSame('page', $this->valeur("SELECT page_type FROM pages WHERE id = {$id}"));
        $this->assertSame($this->idTemplate('page'), (int) $this->valeur("SELECT template_id FROM pages WHERE id = {$id}"));
        $this->assertSame(['header', 'cover', 'body', 'pdf'], Composition::fields($this->composition($id)));
    }

    public function test_creer_une_rubrique_applique_rubrique_generique(): void
    {
        $id = $this->creer(['titre_fr' => 'Expositions', 'titre_en' => 'Exhibitions', 'type' => 'rubrique']);

        $this->assertSame($this->idTemplate('rubrique'), (int) $this->valeur("SELECT template_id FROM pages WHERE id = {$id}"));
        $this->assertContains('children', Composition::fields($this->composition($id)));
        $this->assertContains('children', Composition::fields($this->composition($id, 'en')));
    }

    public function test_une_page_nait_non_publiee(): void
    {
        $id = $this->creer(['titre_fr' => 'Atelier', 'type' => 'page']);

        $this->assertSame(404, $this->get('/cedric-taldu/fr/atelier')->status);
        $this->publier($id);
        $this->assertSame(200, $this->get('/cedric-taldu/fr/atelier')->status);
    }

    public function test_une_creation_invalide_est_refusee_sans_rien_ecrire(): void
    {
        $avant = $this->valeur('SELECT COUNT(*) FROM pages');
        $archivee = $this->template('Archivée', 'page', []);
        $this->postAvecJeton(self::TEMPLATES . '/' . $archivee . '/archivage');

        foreach (
            [
                ['titre_fr' => ' ', 'type' => 'page'],
                ['titre_fr' => 'X', 'type' => 'evil'],
                ['titre_fr' => 'X', 'type' => 'page', 'template' => (string) $archivee],
                ['titre_fr' => 'X', 'type' => 'page', 'template' => (string) $this->idTemplate('contact')],
                ['titre_fr' => 'X', 'type' => 'page', 'template' => '1 OR 1=1'],
                ['titre_fr' => 'X', 'type' => 'page', 'parent' => '999999'],
            ] as $saisie
        ) {
            $this->assertSame(422, $this->postAvecJeton(self::PAGES, $saisie)->status, (string) json_encode($saisie));
        }

        $this->assertSame($avant, $this->valeur('SELECT COUNT(*) FROM pages'));
    }

    // ------------------------------------------------- copie de la template

    public function test_modifier_une_template_ne_change_aucune_page(): void
    {
        $template = $this->template('Dossier', 'page', [self::texte('Texte d’origine')]);
        $id = $this->creer(['titre_fr' => 'Presse', 'type' => 'page', 'template' => (string) $template]);
        $this->publier($id);

        $this->postAvecJeton(self::TEMPLATES . '/' . $template, [
            'titre' => 'Dossier', 'composition' => self::json([self::texte('Texte changé')]),
        ]);

        $corps = $this->get('/cedric-taldu/fr/presse')->body;
        $this->assertStringContainsString('Texte d’origine', $corps);
        $this->assertStringNotContainsString('Texte changé', $corps);
    }

    public function test_un_bloc_de_bibliotheque_de_la_template_est_recopie_dans_la_page(): void
    {
        $bloc = $this->bloc('Premier texte');
        $template = $this->template('Avec bloc', 'page', [Composition::library($bloc)]);
        $id = $this->creer(['titre_fr' => 'Presse', 'type' => 'page', 'template' => (string) $template]);

        $this->assertSame([], Composition::libraryIds($this->composition($id)));
        $this->assertStringContainsString('Premier texte', (string) json_encode($this->composition($id), JSON_UNESCAPED_UNICODE));
    }

    public function test_changer_de_template_avertit_avant_d_ecraser(): void
    {
        $id = $this->creer(['titre_fr' => 'Presse', 'type' => 'page']);
        $template = $this->template('Dossier', 'page', [self::texte('Nouveau texte')]);
        $avant = $this->composition($id);
        $choix = ['type' => 'page', 'template' => (string) $template];

        $avertissement = $this->requete('GET', self::PAGES . '/' . $id . '/template', query: $choix);
        $this->assertSame(200, $avertissement->status);
        $this->assertStringContainsString('name="confirmation"', $avertissement->body);
        $this->assertStringContainsString('Dossier', $avertissement->body);

        // Sans la confirmation, le serveur n'écrit rien, quel que soit l'appelant.
        $this->assertSame(409, $this->postAvecJeton(self::PAGES . '/' . $id . '/template', $choix)->status);
        $this->assertSame($avant, $this->composition($id));

        $this->assertSame(302, $this->postAvecJeton(self::PAGES . '/' . $id . '/template', [...$choix, 'confirmation' => '1'])->status);
        $this->assertStringContainsString('Nouveau texte', (string) json_encode($this->composition($id)));
        $this->assertSame($template, (int) $this->valeur("SELECT template_id FROM pages WHERE id = {$id}"));
    }

    public function test_changer_de_type_garde_les_textes_de_la_page_et_se_restaure(): void
    {
        $id = $this->idDe('about');
        $this->postAvecJeton(self::PAGES . '/' . $id, ['titre_fr' => 'À propos', 'corps_fr' => '<p>Ma bio.</p>', 'blocs_fr' => self::json([self::texte('Mon bloc')])]);

        $this->postAvecJeton(self::PAGES . '/' . $id . '/template', ['type' => 'rubrique', 'template' => '', 'confirmation' => '1']);

        $this->assertSame('rubrique', $this->valeur("SELECT page_type FROM pages WHERE id = {$id}"));
        $this->assertStringContainsString('Ma bio.', (string) $this->valeur("SELECT body FROM page_translations WHERE page_id = {$id} AND locale = 'fr'"));
        $this->assertStringNotContainsString('Mon bloc', (string) json_encode($this->composition($id)));

        $version = $this->valeur("SELECT MAX(id) FROM revisions WHERE subject_type = 'page' AND subject_key = '{$id}'");
        $this->postAvecJeton('/cedric-taldu/admin/historique/' . $version . '/restaurer');

        $this->assertSame('page', $this->valeur("SELECT page_type FROM pages WHERE id = {$id}"));
        $this->assertStringContainsString('Mon bloc', (string) json_encode($this->composition($id)));
    }

    // ------------------------------------------------- composeur de la page

    public function test_l_editeur_de_page_offre_sections_et_bibliotheque(): void
    {
        $this->bloc('Texte');
        $corps = $this->get(self::PAGES . '/' . $this->idDe('about'))->body;

        $this->assertStringContainsString('Image de couverture', $corps);
        $this->assertStringContainsString('Bloc de test', $corps);
        // La page d'avant ce lot s'ouvre avec sa mise en page, sections comprises.
        $this->assertStringContainsString('field:header', $corps);
        $this->assertStringContainsString('field:pdf', $corps);
    }

    public function test_les_sections_se_deplacent_sur_la_page(): void
    {
        $id = $this->idDe('about');
        $this->postAvecJeton(self::PAGES . '/' . $id, [
            'titre_fr' => 'À propos', 'corps_fr' => '<p>Le corps.</p>',
            'blocs_fr' => self::json([self::texte('En tête'), Composition::field('body'), Composition::field('header'), Composition::field('form')]),
        ]);

        $corps = $this->get('/cedric-taldu/fr/a-propos')->body;
        $this->assertLessThan(strpos($corps, 'Le corps.'), strpos($corps, 'En tête'));
        $this->assertLessThan(strpos($corps, '<h1>À propos'), strpos($corps, 'Le corps.'));
        // Une section d'un autre type de page n'entre pas.
        $this->assertNotContains('form', Composition::fields($this->composition($id)));
    }

    public function test_une_section_rangee_dans_une_colonne_et_un_bloc_de_bibliotheque_se_rendent(): void
    {
        $bloc = $this->bloc('Depuis la bibliothèque');
        $this->postAvecJeton(self::PAGES . '/' . $this->idDe('about'), [
            'titre_fr' => 'À propos', 'corps_fr' => '<p>Dans la colonne.</p>',
            'blocs_fr' => self::json([Composition::field('header'), ['type' => 'columns', 'props' => ['count' => '2'], 'children' => [
                ['type' => 'column', 'children' => [Composition::field('body')]],
                ['type' => 'column', 'children' => [Composition::library($bloc)]],
            ]]]),
        ]);

        $corps = $this->get('/cedric-taldu/fr/a-propos')->body;
        $this->assertSame(1, substr_count($corps, 'Dans la colonne.'));
        $this->assertStringContainsString('Depuis la bibliothèque', $corps);
        $this->assertLessThan(strpos($corps, 'Dans la colonne.'), strpos($corps, 'bloc-colonnes--2'));
    }

    public function test_un_enregistrement_sans_le_champ_garde_la_composition(): void
    {
        $id = $this->creer(['titre_fr' => 'Presse', 'type' => 'rubrique']);
        $avant = $this->composition($id);

        $this->postAvecJeton(self::PAGES . '/' . $id, ['titre_fr' => 'Presse']);

        $this->assertSame($avant, $this->composition($id));
    }

    // ------------------------------------------------ adresse et hiérarchie

    public function test_l_adresse_est_libre_unique_et_n_occupe_jamais_une_route(): void
    {
        $contact = $this->creer(['titre_fr' => 'Contact', 'type' => 'page']);
        $premiere = $this->creer(['titre_fr' => 'Presse', 'type' => 'page']);
        $seconde = $this->creer(['titre_fr' => 'Presse', 'type' => 'page']);

        $this->assertSame('contact-2', $this->slug($contact));
        $this->assertSame('presse', $this->slug($premiere));
        $this->assertSame('presse-2', $this->slug($seconde));
        $this->assertSame('panier-2', $this->slug($this->creer(['titre_fr' => 'Panier', 'type' => 'page'])));
    }

    public function test_changer_l_adresse_redirige_l_ancienne(): void
    {
        $id = $this->creer(['titre_fr' => 'Presse', 'type' => 'page']);
        $this->publier($id);

        $this->postAvecJeton(self::PAGES . '/' . $id, ['titre_fr' => 'Presse', 'slug_fr' => 'revue-de-presse']);

        $this->assertSame(200, $this->get('/cedric-taldu/fr/revue-de-presse')->status);
        $ancienne = $this->get('/cedric-taldu/fr/presse');
        $this->assertSame(301, $ancienne->status);
        $this->assertSame('/cedric-taldu/fr/revue-de-presse', $ancienne->header('Location'));
    }

    public function test_l_adresse_d_une_page_fixe_ne_change_pas(): void
    {
        $id = $this->idDe('about');
        $this->postAvecJeton(self::PAGES . '/' . $id, ['titre_fr' => 'À propos', 'slug_fr' => 'autre']);

        $this->assertSame('a-propos', $this->slug($id));
    }

    public function test_une_page_se_range_sous_une_autre_mais_jamais_en_boucle(): void
    {
        $rubrique = $this->creer(['titre_fr' => 'Expositions', 'type' => 'rubrique']);
        $page = $this->creer(['titre_fr' => 'Amiens', 'type' => 'page', 'parent' => (string) $rubrique]);
        $this->assertSame($rubrique, (int) $this->valeur("SELECT parent_id FROM pages WHERE id = {$page}"));

        $reponse = $this->postAvecJeton(self::PAGES . '/' . $rubrique, ['titre_fr' => 'Expositions', 'parent' => (string) $page]);

        $this->assertSame(422, $reponse->status);
        $this->assertNull($this->valeur("SELECT parent_id FROM pages WHERE id = {$rubrique}"));
        $this->assertMatchesRegularExpression('~— <a href="[^"]+/' . $page . '">Amiens</a>~u', $this->get(self::PAGES)->body);
    }

    // ----------------------------------------------------------- suppression

    public function test_une_page_libre_se_supprime_et_se_restaure(): void
    {
        $id = $this->creer(['titre_fr' => 'Presse', 'type' => 'rubrique']);
        $enfant = $this->creer(['titre_fr' => 'Article', 'type' => 'page', 'parent' => (string) $id]);

        $this->assertSame(302, $this->postAvecJeton(self::PAGES . '/' . $id . '/suppression')->status);
        $this->assertSame('0', $this->valeur("SELECT COUNT(*) FROM pages WHERE id = {$id}"));
        $this->assertNull($this->valeur("SELECT parent_id FROM pages WHERE id = {$enfant}"), 'Une page enfant remonte à la racine.');

        $version = $this->valeur("SELECT MAX(id) FROM revisions WHERE subject_type = 'page' AND subject_key = '{$id}'");
        $this->postAvecJeton('/cedric-taldu/admin/historique/' . $version . '/restaurer');

        $this->assertSame('rubrique', $this->valeur("SELECT page_type FROM pages WHERE id = {$id}"));
        $this->assertSame('presse', $this->slug($id));
    }

    public function test_une_page_fixe_ne_se_supprime_pas(): void
    {
        foreach (['about', 'legal'] as $code) {
            $this->assertSame(409, $this->postAvecJeton(self::PAGES . '/' . $this->idDe($code) . '/suppression')->status);
        }
        $this->assertSame('8', $this->valeur('SELECT COUNT(*) FROM pages'));
    }

    // --------------------------------------------------------------- outils

    /**
     * @param array<string, string> $saisie
     */
    private function creer(array $saisie): int
    {
        $reponse = $this->postAvecJeton(self::PAGES, $saisie);
        $this->assertSame(302, $reponse->status);
        $id = (int) $this->valeur('SELECT MAX(id) FROM pages');
        $this->assertSame(self::PAGES . '/' . $id, $reponse->header('Location'));

        return $id;
    }

    private function publier(int $id): void
    {
        $this->postAvecJeton(self::PAGES . '/' . $id . '/publication');
    }

    /**
     * @param list<array<string, mixed>> $composition
     */
    private function template(string $titre, string $type, array $composition): int
    {
        $this->postAvecJeton(self::TEMPLATES, ['titre' => $titre, 'type' => $type]);
        $id = (int) $this->valeur('SELECT MAX(id) FROM core_templates');
        $this->postAvecJeton(self::TEMPLATES . '/' . $id, ['titre' => $titre, 'composition' => self::json($composition)]);

        return $id;
    }

    private function bloc(string $texte): int
    {
        $this->pdo->prepare('INSERT INTO content_blocks (name, blocks_fr, created_at, updated_at) VALUES (:n, :b, NOW(), NOW())')
            ->execute(['n' => 'Bloc de test', 'b' => self::json([self::texte($texte)])]);

        return (int) $this->pdo->lastInsertId();
    }

    /**
     * @return array<mixed>
     */
    private function composition(int $id, string $langue = 'fr'): array
    {
        $json = $this->valeur("SELECT blocks FROM page_translations WHERE page_id = {$id} AND locale = '{$langue}'");

        return (array) json_decode((string) $json, true);
    }

    private function slug(int $id): ?string
    {
        return $this->valeur("SELECT slug FROM page_translations WHERE page_id = {$id} AND locale = 'fr'");
    }

    private function idTemplate(string $code): int
    {
        return (int) $this->valeur("SELECT id FROM core_templates WHERE code = '{$code}'");
    }

    private function idDe(string $code): int
    {
        return (int) $this->valeur("SELECT id FROM pages WHERE code = '{$code}'");
    }

    private function valeur(string $sql): ?string
    {
        $statement = $this->pdo->query($sql);
        $this->assertNotFalse($statement);
        $valeur = $statement->fetchColumn();

        return $valeur === false || $valeur === null ? null : (string) $valeur;
    }

    /**
     * @return array<string, mixed>
     */
    private static function texte(string $texte): array
    {
        return ['type' => 'text', 'props' => ['content' => '<p>' . $texte . '</p>']];
    }

    /**
     * @param array<mixed> $noeuds
     */
    private static function json(array $noeuds): string
    {
        return json_encode($noeuds, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
    }
}
