<?php

declare(strict_types=1);

namespace Tests\Integration;

use APress\Core\Editorial\HomeSections;
use APress\Core\Extension\Hooks;
use App\Service\Site\SiteHooks;
use PHPUnit\Framework\Attributes\CoversNothing;
use Tests\Support\DatabaseTestCase;

/**
 * Migration 0037 (spec 12, lot T5) rejouée sur des contenus réels : rien ne se
 * perd, aucune adresse d'actu ne change. Elle ne contient que des données : la
 * transaction du test l'annule.
 */
#[CoversNothing]
final class RepriseDesContenusTest extends DatabaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // La base d'avant : ni page d'accueil, ni Actus, ni Contact.
        $this->pdo->exec("DELETE FROM pages WHERE code IN ('home', 'news', 'contact')");
    }

    public function test_une_installation_neuve_recoit_ses_trois_pages(): void
    {
        $this->migrer();

        $this->assertSame(
            ['contact:contact', 'home:page', 'news:rubrique'],
            $this->colonne("SELECT CONCAT(code, ':', page_type) FROM pages WHERE code IN ('home', 'news', 'contact') ORDER BY code"),
        );
        $this->assertSame(['News', 'Actus'], $this->colonne("SELECT title FROM page_translations t JOIN pages p ON p.id = t.page_id WHERE p.code = 'news' ORDER BY locale"));
        $this->assertSame([null, null], $this->colonne("SELECT blocks FROM page_translations t JOIN pages p ON p.id = t.page_id WHERE p.code = 'home'"));
    }

    public function test_l_ordre_de_l_accueil_devient_sa_composition(): void
    {
        // Le bloc 8 a été supprimé de la bibliothèque : sa référence ne suit pas.
        $this->pdo->exec("INSERT INTO content_blocks (id, name, created_at, updated_at) VALUES (7, 'Bandeau', NOW(), NOW())");
        $this->reglage('home.layout', [
            ['section' => 'atelier', 'enabled' => true],
            ['section' => 'block:7', 'enabled' => true],
            ['section' => 'block:8', 'enabled' => true],
            ['section' => 'boutique', 'enabled' => false],
            ['section' => 'evil', 'enabled' => true],
            ['section' => 'hero', 'enabled' => true],
        ]);

        $this->migrer();

        foreach ($this->colonne("SELECT blocks FROM page_translations t JOIN pages p ON p.id = t.page_id WHERE p.code = 'home'") as $json) {
            /** @var list<array{type: string, props: array<string, string>}> $noeuds */
            $noeuds = json_decode((string) $json, true, 16, JSON_THROW_ON_ERROR);
            $this->assertSame(['atelier', 'library', 'accueil-banniere'], array_column($noeuds, 'type'));
            $this->assertSame(['ref' => '7'], $noeuds[1]['props']);
        }
    }

    public function test_chaque_section_de_l_accueil_a_son_bloc(): void
    {
        $hooks = new Hooks();
        SiteHooks::register($hooks);
        $modules = HomeSections::fromHooks($hooks);
        $this->reglage('home.layout', array_map(
            static fn (string $s): array => ['section' => $s, 'enabled' => true],
            array_keys($modules->all()),
        ));

        $this->migrer();

        $json = $this->colonne("SELECT blocks FROM page_translations t JOIN pages p ON p.id = t.page_id WHERE p.code = 'home' LIMIT 1")[0];
        $this->assertSame($modules->blockTypes(), array_column((array) json_decode((string) $json, true), 'type'));
    }

    public function test_le_titre_et_l_introduction_de_contact_sont_repris_echappes(): void
    {
        $this->reglage('contact.page', [
            'fr' => ['title' => 'Écrire', 'intro' => 'Encre & <b>papier</b>'],
            'en' => ['title' => '', 'intro' => ''],
            'common' => ['address' => 'Amiens', 'phone' => '', 'email' => ''],
        ]);

        $this->migrer();

        $lignes = $this->colonne("SELECT CONCAT(t.title, '|', t.body) FROM page_translations t JOIN pages p ON p.id = t.page_id WHERE p.code = 'contact'");
        $this->assertSame(array_fill(0, 2, 'Écrire|<p>Encre &amp; &lt;b&gt;papier&lt;/b&gt;</p>'), $lignes);
    }

    public function test_une_actu_garde_tout_sous_son_adresse(): void
    {
        $id = $this->actu('vernissage', '2026-06-01 09:00:00', 1);
        $this->pdo->exec("UPDATE posts SET event_date = '2026-10-02', event_end_date = '2026-10-10', event_city = 'Paris',
            event_country = 'BE', event_status = 'postponed', event_organizer = 'DF', event_price_cents = 550 WHERE id = {$id}");
        $this->pdo->exec("UPDATE post_translations SET excerpt = 'Extrait', body = '<p>Corps</p>', event_description = 'Horaires',
            blocks = '[{\"type\": \"quote\"}]', meta_title = 'Méta' WHERE post_id = {$id}");

        $this->migrer();

        $ligne = $this->pdo->query(
            "SELECT p.page_type, n.code AS parent, p.is_published, p.published_at, p.event_date, p.event_end_date, p.event_city,
                    p.event_country, p.event_status, p.event_organizer, p.event_price_cents,
                    t.slug, t.title, t.excerpt, t.body, t.event_description, t.meta_title, JSON_LENGTH(t.blocks) AS blocs
               FROM pages p JOIN page_translations t ON t.page_id = p.id JOIN pages n ON n.id = p.parent_id
              WHERE p.legacy_post_id = {$id}"
        );
        $this->assertNotFalse($ligne);
        $this->assertEquals([
            'page_type' => 'page', 'parent' => 'news', 'is_published' => 1, 'published_at' => '2026-06-01 09:00:00',
            'event_date' => '2026-10-02', 'event_end_date' => '2026-10-10', 'event_city' => 'Paris', 'event_country' => 'BE',
            'event_status' => 'postponed', 'event_organizer' => 'DF', 'event_price_cents' => 550, 'slug' => 'vernissage',
            'title' => 'Titre', 'excerpt' => 'Extrait', 'body' => '<p>Corps</p>', 'event_description' => 'Horaires',
            'meta_title' => 'Méta', 'blocs' => 1,
        ], $ligne->fetch(\PDO::FETCH_ASSOC));
        $this->assertSame([1], array_map('intval', $this->colonne("SELECT COUNT(*) FROM posts WHERE id = {$id}")));
    }

    public function test_une_actu_publiee_sans_date_reste_invisible(): void
    {
        $id = $this->actu('oubliee', null, 1);

        $this->migrer();

        $this->assertSame([0], array_map('intval', $this->colonne("SELECT is_published FROM pages WHERE legacy_post_id = {$id}")));
    }

    public function test_un_slug_partage_avec_une_page_reste_celui_de_l_actu(): void
    {
        $livret = (string) $this->colonne("SELECT t.slug FROM page_translations t JOIN pages p ON p.id = t.page_id WHERE p.code = 'booklet' AND t.locale = 'fr'")[0];
        $id = $this->actu($livret, '2026-06-01 09:00:00', 1);

        $this->migrer();

        $this->assertSame([$livret], $this->colonne("SELECT t.slug FROM page_translations t JOIN pages p ON p.id = t.page_id WHERE p.legacy_post_id = {$id}"));
        $this->assertSame(['page-booklet'], $this->colonne("SELECT t.slug FROM page_translations t JOIN pages p ON p.id = t.page_id WHERE p.code = 'booklet' AND t.locale = 'fr'"));
    }

    public function test_l_historique_d_une_actu_suit_sa_page(): void
    {
        $id = $this->actu('vernissage', '2026-06-01 09:00:00', 1);
        $this->pdo->exec("INSERT INTO revisions (subject_type, subject_key, label, action, snapshot, created_at)
            VALUES ('post', '{$id}', 'Vernissage', 'update', '{}', NOW()), ('setting', '{$id}', 'Autre', 'update', '{}', NOW())");

        $this->migrer();

        $page = (string) $this->colonne("SELECT id FROM pages WHERE legacy_post_id = {$id}")[0];
        $this->assertSame(['page:' . $page, 'setting:' . $id], $this->colonne("SELECT CONCAT(subject_type, ':', subject_key) FROM revisions ORDER BY subject_type"));
    }

    // ------------------------------------------------------------- outils

    private function migrer(): void
    {
        $sql = file_get_contents(dirname(__DIR__, 2) . '/migrations/0037_contenus_en_pages.sql');
        $this->assertNotFalse($sql);

        // Une instruction à la fois : exec() ne signale que l'erreur de la première.
        foreach (preg_split('/;\s*\n/', (string) preg_replace('/^--.*$/m', '', $sql)) ?: [] as $instruction) {
            if (trim($instruction) !== '') {
                $this->pdo->exec($instruction);
            }
        }
    }

    private function actu(string $slug, ?string $date, int $publiee): int
    {
        $this->pdo->prepare('INSERT INTO posts (is_published, published_at, created_at, updated_at) VALUES (:p, :d, NOW(), NOW())')
            ->execute(['p' => $publiee, 'd' => $date]);
        $id = (int) $this->pdo->lastInsertId();
        $this->pdo->prepare("INSERT INTO post_translations (post_id, locale, slug, title) VALUES (:id, 'fr', :slug, 'Titre')")
            ->execute(['id' => $id, 'slug' => $slug]);

        return $id;
    }

    /**
     * @param array<mixed> $valeur
     */
    private function reglage(string $cle, array $valeur): void
    {
        $this->pdo->prepare('INSERT INTO settings (`key`, value, updated_at) VALUES (:k, :v, NOW())')
            ->execute(['k' => $cle, 'v' => json_encode($valeur, JSON_THROW_ON_ERROR)]);
    }

    /**
     * @return list<string|int|null>
     */
    private function colonne(string $sql): array
    {
        $statement = $this->pdo->query($sql);
        $this->assertNotFalse($statement);

        /** @var list<string|int|null> $valeurs */
        $valeurs = $statement->fetchAll(\PDO::FETCH_COLUMN);

        return $valeurs;
    }
}
