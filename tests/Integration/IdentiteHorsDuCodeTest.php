<?php

declare(strict_types=1);

namespace Tests\Integration;

use Tests\Support\DatabaseTestCase;
use Tests\Support\Factory\UserFactory;
use Tests\Support\SiteDeTest;

/**
 * Migration 0038 (lot A0) : ce que le code affirmait devient un réglage sur un
 * site en service ; un site neuf, lui, ne reçoit rien d'un autre artiste.
 */
final class IdentiteHorsDuCodeTest extends DatabaseTestCase
{
    private const MIGRATION = '0038_identite_hors_du_code.sql';

    public function test_une_installation_neuve_ne_porte_le_nom_de_personne(): void
    {
        // Ce que les migrations 0009 et 0019 avaient posé.
        SiteDeTest::vider($this->pdo);
        SiteDeTest::jouer($this->pdo, '0019_vendeur_factures.sql');
        SiteDeTest::installerLesCgv($this->pdo);

        SiteDeTest::jouer($this->pdo, self::MIGRATION);

        $this->assertSame([], $this->colonne("SELECT `key` FROM settings WHERE value LIKE '%Taldu%' OR value LIKE '%Amiens%'"));
        $this->assertSame([], $this->colonne("SELECT locale FROM page_translations WHERE body LIKE '%Taldu%' OR body LIKE '%T174380%'"));
        $this->assertCount(2, $this->colonne("SELECT t.body FROM page_translations t JOIN pages p ON p.id = t.page_id WHERE p.code = 'terms' AND t.body <> ''"));
    }

    public function test_un_site_en_service_garde_ce_que_le_code_affirmait(): void
    {
        (new UserFactory($this->pdo))->create();
        SiteDeTest::vider($this->pdo);
        SiteDeTest::installerLesCgv($this->pdo);

        SiteDeTest::jouer($this->pdo, self::MIGRATION);

        $this->assertEquals(SiteDeTest::REGLAGES['site.identity'], $this->reglage('site.identity'));
        $this->assertEquals(SiteDeTest::REGLAGES['shipping.hand_delivery'], $this->reglage('shipping.hand_delivery'));
        $this->assertEquals(SiteDeTest::REGLAGES['shop.terms_pdf'], $this->reglage('shop.terms_pdf'));
        $this->assertEquals(['lat' => 49.8941, 'lng' => 2.2958, 'zoom' => 12, 'markers' => []], $this->reglage('map'));
        $this->assertCount(2, $this->colonne("SELECT locale FROM page_translations WHERE body LIKE '%T174380%'"));
    }

    public function test_un_reglage_deja_saisi_n_est_jamais_ecrase(): void
    {
        (new UserFactory($this->pdo))->create();
        SiteDeTest::vider($this->pdo);
        $this->pdo->exec("INSERT INTO settings (`key`, value, updated_at) VALUES ('site.identity', '{\"name\":\"Marie Dupont\"}', NOW())");

        SiteDeTest::jouer($this->pdo, self::MIGRATION);

        $this->assertSame(['name' => 'Marie Dupont'], $this->reglage('site.identity'));
    }

    /**
     * @return array<string, mixed>
     */
    private function reglage(string $cle): array
    {
        $valeur = $this->colonne("SELECT value FROM settings WHERE `key` = '" . $cle . "'")[0] ?? '[]';

        /** @var array<string, mixed> $document */
        $document = json_decode($valeur, true, 16, JSON_THROW_ON_ERROR);

        return $document;
    }

    /**
     * @return list<string>
     */
    private function colonne(string $sql): array
    {
        $resultat = $this->pdo->query($sql);
        $this->assertNotFalse($resultat);

        /** @var list<string> $valeurs */
        $valeurs = $resultat->fetchAll(\PDO::FETCH_COLUMN);

        return $valeurs;
    }
}
