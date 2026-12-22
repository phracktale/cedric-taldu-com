<?php

declare(strict_types=1);

namespace Tests\Integration;

use APress\Core\CoreMigrations;
use APress\Core\Migrator;
use Tests\Support\Doubles\FrozenClock;
use Tests\Support\Factory\ArtworkFactory;
use Tests\Support\Factory\CategoryFactory;
use Tests\Support\SchemaTestCase;

/**
 * Migration 0039 (lot A2) : les questions déjà reçues sur une œuvre gardent
 * leur œuvre quand le lien devient une référence textuelle.
 */
final class SujetDesMessagesTest extends SchemaTestCase
{
    private const MIGRATIONS = __DIR__ . '/../../migrations';

    private string $avant;

    protected function setUp(): void
    {
        parent::setUp();
        $this->avant = sys_get_temp_dir() . '/ct-migrations-' . bin2hex(random_bytes(4));
        mkdir($this->avant);
        foreach (glob(self::MIGRATIONS . '/*.sql') ?: [] as $fichier) {
            if (basename($fichier) < '0039') {
                copy($fichier, $this->avant . '/' . basename($fichier));
            }
        }
    }

    protected function tearDown(): void
    {
        array_map(unlink(...), glob($this->avant . '/*.sql') ?: []);
        rmdir($this->avant);
        $this->dropAllTables();
    }

    public function test_un_message_garde_l_oeuvre_dont_il_parlait(): void
    {
        CoreMigrations::migrator($this->pdo, new FrozenClock())->migrate();
        (new Migrator($this->pdo, $this->avant, new FrozenClock()))->migrate();
        $rubrique = (new CategoryFactory($this->pdo))->published()->translated('fr', 'encres', 'Encres')->create();
        $oeuvre = (new ArtworkFactory($this->pdo))->available()->translated('fr', 'articulation', 'Articulation')->create($rubrique);
        foreach (['Alex' => (string) $oeuvre, 'Camille' => 'NULL'] as $nom => $lien) {
            $this->pdo->exec("INSERT INTO contact_messages (artwork_id, sender_name, sender_email, subject, body, created_at)
                VALUES ($lien, '$nom', 'a@example.com', 'Question', 'Bonjour', NOW())");
        }

        (new Migrator($this->pdo, self::MIGRATIONS, new FrozenClock()))->migrate();

        $this->assertSame(
            ['Alex' => 'artwork:' . $oeuvre, 'Camille' => null],
            $this->pdo->query('SELECT sender_name, context_ref FROM contact_messages ORDER BY sender_name')->fetchAll(\PDO::FETCH_KEY_PAIR),
        );
    }
}
