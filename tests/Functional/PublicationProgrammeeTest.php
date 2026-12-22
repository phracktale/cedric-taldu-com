<?php

declare(strict_types=1);

namespace Tests\Functional;

use Tests\Support\AdminTestCase;
use Tests\Support\Factory\PostFactory;
use Tests\Support\Factory\UserFactory;

/**
 * Publication programmée et site statique (spec 12, lot T5). Aucune tâche de
 * fond ici : la première visite après l'heure dite retire les pages générées,
 * que PHP sert alors à jour.
 */
final class PublicationProgrammeeTest extends AdminTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        (new UserFactory($this->pdo))->withEmail('artiste@example.test')->create();
        $this->seConnecter('artiste@example.test');
        $this->postAvecJeton('/cedric-taldu/admin/generation');
        $this->assertFileExists($this->accueil());
    }

    public function test_une_page_dont_l_heure_est_venue_perime_le_site_statique(): void
    {
        $id = (new PostFactory($this->pdo))->publishedAt('2030-01-01 09:00:00')->translated('fr', 'a-venir', 'À venir')->create();
        $this->get('/cedric-taldu/api/etat');
        $this->assertFileExists($this->accueil());

        // L'heure de publication tombe entre la génération et la visite.
        $etat = $this->pdo->query("SELECT value FROM settings WHERE `key` = 'static.generation'")->fetchColumn();
        $genere = json_decode((string) $etat, true);
        $this->assertIsArray($genere);
        $genere['at'] = '2026-01-01T00:00:00.000+00:00';
        $this->pdo->prepare("UPDATE settings SET value = :v WHERE `key` = 'static.generation'")->execute(['v' => json_encode($genere)]);
        $this->pdo->exec("UPDATE pages SET published_at = '2026-01-02 00:00:00' WHERE id = {$id}");

        $this->assertSame(200, $this->get('/cedric-taldu/api/etat')->status);

        $this->assertFileDoesNotExist($this->accueil());
    }

    private function accueil(): string
    {
        return $this->dossierStatique() . '/fr/index.html';
    }
}
