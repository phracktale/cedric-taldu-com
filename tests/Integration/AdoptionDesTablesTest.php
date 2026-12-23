<?php

declare(strict_types=1);

namespace Tests\Integration;

use APress\Core\CoreMigrations;
use APress\Core\Exception\AdoptionRefused;
use APress\Core\Extension\ExtensionManager;
use APress\Core\Migrator;
use APress\Core\Site\ExtensionServices;
use PDO;
use Tests\Support\Doubles\FrozenClock;
use Tests\Support\Doubles\RecordingLogger;
use Tests\Support\SchemaTestCase;

/**
 * Les tables du socle (comptes, réglages, médias, redirections) vivent dans
 * a-press/core et servent deux sortes de sites : celui-ci, dont les migrations
 * les ont créées, et les sites neufs. Le même code ne les sert tous les deux que
 * si les schémas sont IDENTIQUES. Ce test construit les deux, les compare, puis
 * vérifie que ce site adopte les siennes sans y toucher (spec 13 §4.2).
 */
final class AdoptionDesTablesTest extends SchemaTestCase
{
    private const TABLES = [
        'users', 'user_backup_codes', 'audit_log', 'rate_limits', 'admin_password_resets',
        'settings', 'media', 'media_translations', 'redirects',
        'pages', 'page_translations', 'content_blocks', 'revisions', 'contact_messages',
    ];

    /** Tables de l'extension Galerie (spec 13, lot A3). */
    private const GALERIE = [
        'categories', 'category_translations', 'series', 'series_translations',
        'artworks', 'artwork_translations', 'artwork_media',
    ];

    private const ADOPTEES = ['core-admin/0001_admin.sql', 'core-socle/0001_socle.sql', 'core-editorial/0001_editorial.sql'];

    protected function tearDown(): void
    {
        // Une base à moitié construite tromperait DatabaseTestCase::ensureSchema().
        $this->dropAllTables();
    }

    public function test_le_coeur_construit_le_meme_schema_que_les_migrations_du_site(): void
    {
        $this->migrerLeSite();
        $site = $this->schema();

        $this->dropAllTables();
        $bilan = CoreMigrations::adoptShared($this->pdo, new FrozenClock());

        $this->assertSame(['adopted' => [], 'applied' => self::ADOPTEES], $bilan);
        $this->assertSame($site, $this->schema());
    }

    public function test_ce_site_adopte_ses_tables_sans_y_toucher(): void
    {
        $this->migrerLeSite();
        $this->pdo->exec("INSERT INTO settings (`key`, value, updated_at) VALUES ('essai', '{\"a\":1}', NOW())");
        $avant = [$this->schema(), $this->pdo->query('SELECT * FROM settings ORDER BY `key`')->fetchAll()];

        $bilan = CoreMigrations::adoptShared($this->pdo, new FrozenClock());

        $this->assertSame(['adopted' => self::ADOPTEES, 'applied' => []], $bilan);
        $this->assertSame($avant, [$this->schema(), $this->pdo->query('SELECT * FROM settings ORDER BY `key`')->fetchAll()]);
        $this->assertSame([], preg_grep('/^apress_ref_/', $this->tables()));
    }

    public function test_une_base_en_retard_sur_les_migrations_est_refusee(): void
    {
        // Le cas d'une production qui n'aurait pas reçu la migration 0015.
        $this->migrerLeSite();
        $this->pdo->exec('ALTER TABLE media DROP COLUMN source_storage_path');

        $this->expectException(AdoptionRefused::class);
        $this->expectExceptionMessage('media.source_storage_path');

        CoreMigrations::adoptShared($this->pdo, new FrozenClock());
    }

    public function test_l_extension_galerie_adopte_les_tables_du_catalogue_sans_y_toucher(): void
    {
        $this->migrerLeSite();
        CoreMigrations::adoptShared($this->pdo, new FrozenClock());
        $site = $this->schema(self::GALERIE);

        $this->assertContains('galerie', $this->extensions()->migrateActive());

        $this->assertSame($site, $this->schema(self::GALERIE));
        $this->assertSame([], preg_grep('/^apress_ref_/', $this->tables()));

        // Sur une base neuve, l'extension construit ces mêmes tables.
        $this->dropAllTables();
        CoreMigrations::migrator($this->pdo, new FrozenClock())->migrate();
        CoreMigrations::adoptShared($this->pdo, new FrozenClock());
        $this->extensions()->activate('galerie');

        $this->assertSame($site, $this->schema(self::GALERIE));
    }

    private function extensions(): ExtensionManager
    {
        return ExtensionServices::manager(
            $this->pdo,
            ExtensionServices::directories(dirname(__DIR__, 2)),
            new FrozenClock(),
            new RecordingLogger(),
        );
    }

    private function migrerLeSite(): void
    {
        CoreMigrations::migrator($this->pdo, new FrozenClock())->migrate();
        (new Migrator($this->pdo, dirname(__DIR__, 2) . '/migrations', new FrozenClock()))->migrate();
    }

    /**
     * @param  list<string> $tables
     * @return array<string, string> table => SHOW CREATE TABLE sans compteur
     */
    private function schema(array $tables = self::TABLES): array
    {
        $schema = [];
        foreach ($tables as $table) {
            $ligne = $this->pdo->query('SHOW CREATE TABLE `' . $table . '`')?->fetch(PDO::FETCH_NUM);
            $this->assertIsArray($ligne, "Table $table absente.");
            $schema[$table] = (string) preg_replace('/ AUTO_INCREMENT=\d+/', '', (string) $ligne[1]);
        }

        return $schema;
    }
}
