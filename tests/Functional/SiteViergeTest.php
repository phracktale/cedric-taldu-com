<?php

declare(strict_types=1);

namespace Tests\Functional;

use APress\Core\Contact\SiteContact;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\FunctionalTestCase;
use Tests\Support\SiteDeTest;

/**
 * Un site tout juste installé (lot A0) : rien n'est réglé, et aucune page ne
 * porte le nom d'un artiste.
 */
final class SiteViergeTest extends FunctionalTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        SiteDeTest::vider($this->pdo);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function pages(): iterable
    {
        yield 'accueil' => ['/fr/'];
        yield 'accueil anglais' => ['/en/'];
        yield 'contact' => ['/fr/contact'];
        yield 'actus' => ['/fr/actus'];
        yield 'CGV' => ['/fr/conditions-generales-de-vente'];
        yield 'mentions' => ['/fr/mentions-legales'];
        yield 'connexion' => ['/admin/connexion'];
        yield 'introuvable' => ['/fr/nulle-part'];
    }

    #[DataProvider('pages')]
    public function test_aucune_page_ne_porte_le_nom_d_un_artiste(string $chemin): void
    {
        $corps = $this->requete('GET', '/cedric-taldu' . $chemin)->body;

        // Le préfixe et la feuille du thème portent le nom du dépôt, pas du site.
        $visible = str_replace(['/cedric-taldu', 'themes/cedrictaldu.css'], '', $corps);
        $this->assertDoesNotMatchRegularExpression('/taldu|amiens/i', $visible);
        $this->assertDoesNotMatchRegularExpression('#<title>\s*</title>|—\s*</title>|"name":""#u', $corps);
    }

    public function test_le_lien_de_l_en_tete_garde_un_intitule(): void
    {
        $corps = $this->requete('GET', '/cedric-taldu/fr/contact')->body;

        $this->assertMatchesRegularExpression('#<a class="brand"[^>]*>Accueil<#', $corps);
    }

    public function test_les_messages_vont_a_l_adresse_reglee_et_a_personne_d_autre(): void
    {
        $this->requete('GET', '/cedric-taldu/fr/contact');
        $this->assertSame('', $this->container->get(SiteContact::class)->email());
    }

    public function test_l_environnement_puis_le_vendeur_donnent_l_adresse(): void
    {
        SiteDeTest::installer($this->pdo);
        $this->requete('GET', '/cedric-taldu/fr/contact');
        $contact = $this->container->get(SiteContact::class);

        $this->assertSame('contact@cedrictaldu.com', $contact->email());
        $this->assertSame('Cédric Taldu', $contact->name());
        $this->assertSame('contact@cedrictaldu.com', $contact->senderAddress());

        $this->withEnv(['ARTIST_EMAIL' => 'marie@example.test', 'MAIL_FROM_ADDRESS' => 'envoi@example.test', 'MAIL_FROM_NAME' => 'Atelier']);
        $this->requete('GET', '/cedric-taldu/fr/contact');
        $contact = $this->container->get(SiteContact::class);

        $this->assertSame('marie@example.test', $contact->email());
        $this->assertSame('envoi@example.test', $contact->senderAddress());
        $this->assertSame('Atelier', $contact->senderName());
    }
}
