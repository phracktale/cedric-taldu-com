<?php

declare(strict_types=1);

namespace Tests\Functional;

use Tests\Support\Factory\PageFactory;
use Tests\Support\FunctionalTestCase;

/**
 * Pages créées en back-office, servies à leur adresse (spec 12, lot T4).
 */
final class PagesLibresTest extends FunctionalTestCase
{
    private const SITE = 'https://customer.phracktale.com/cedric-taldu';

    public function test_une_page_libre_repond_dans_ses_langues_avec_ses_hreflang(): void
    {
        $this->page()->translated('fr', 'atelier', 'L’atelier', '<p>Le lieu.</p>')->translated('en', 'studio', 'The studio')->create();

        $fr = $this->get('/cedric-taldu/fr/atelier');
        $this->assertSame(200, $fr->status);
        $this->assertStringContainsString('<h1>L’atelier</h1>', $fr->body);
        $this->assertStringContainsString('Le lieu.', $fr->body);
        $this->assertStringContainsString('<link rel="canonical" href="' . self::SITE . '/fr/atelier">', $fr->body);
        $this->assertStringContainsString('hreflang="en" href="' . self::SITE . '/en/studio"', $fr->body);
        $this->assertStringContainsString('<h1>The studio</h1>', $this->get('/cedric-taldu/en/studio')->body);
    }

    public function test_une_page_seulement_francaise_n_annonce_pas_de_version_anglaise(): void
    {
        $this->page()->translated('fr', 'atelier', 'L’atelier')->create();

        $this->assertStringNotContainsString('hreflang="en" href="' . self::SITE, $this->get('/cedric-taldu/fr/atelier')->body);
        $this->assertSame(200, $this->get('/cedric-taldu/en/atelier')->status);
    }

    public function test_une_page_non_publiee_ou_inconnue_repond_404(): void
    {
        $this->page()->translated('fr', 'brouillon', 'Brouillon')->create(published: false);

        $this->assertSame(404, $this->get('/cedric-taldu/fr/brouillon')->status);
        $this->assertSame(404, $this->get('/cedric-taldu/fr/inconnue')->status);
    }

    public function test_les_adresses_existantes_gardent_la_priorite(): void
    {
        // Même si une ligne posée à la main reprenait l'adresse d'une route.
        $this->page()->translated('fr', 'panier', 'Fausse page')->create();

        $this->assertStringNotContainsString('Fausse page', $this->get('/cedric-taldu/fr/panier')->body);
    }

    public function test_une_rubrique_liste_ses_pages_publiees_dans_l_ordre(): void
    {
        $rubrique = $this->page()->ofKind('rubrique', ['breadcrumb', 'header', 'children'])->translated('fr', 'expositions', 'Expositions')->create();
        $this->page()->under($rubrique, 2)->translated('fr', 'amiens', 'Amiens')->create();
        $this->page()->under($rubrique, 1)->translated('fr', 'lille', 'Lille')->create();
        $this->page()->under($rubrique)->translated('fr', 'secret', 'Pas encore')->create(published: false);

        $corps = $this->get('/cedric-taldu/fr/expositions')->body;

        $this->assertStringContainsString('href="/cedric-taldu/fr/lille"', $corps);
        $this->assertLessThan(strpos($corps, '/fr/amiens"'), strpos($corps, '/fr/lille"'));
        $this->assertStringNotContainsString('Pas encore', $corps);
    }

    public function test_le_fil_d_ariane_remonte_les_pages_parentes(): void
    {
        $rubrique = $this->page()->ofKind('rubrique', ['header', 'children'])->translated('fr', 'expositions', 'Expositions')->create();
        $this->page()->ofKind('page', ['breadcrumb', 'header', 'body'])->under($rubrique)->translated('fr', 'amiens', 'Amiens')->create();

        $corps = $this->get('/cedric-taldu/fr/amiens')->body;

        $this->assertMatchesRegularExpression('~<nav class="fil".*href="/cedric-taldu/fr/expositions">Expositions</a>.*Amiens.*</nav>~s', $corps);
    }

    public function test_une_page_de_type_contact_porte_un_formulaire_qui_marche(): void
    {
        $this->page()->ofKind('contact', ['header', 'form', 'rgpd'])->translated('fr', 'devis', 'Demander un devis')->create();

        $corps = $this->get('/cedric-taldu/fr/devis')->body;

        $this->assertStringContainsString('<h1>Demander un devis</h1>', $corps);
        $this->assertStringContainsString('action="/cedric-taldu/fr/contact"', $corps);
        $this->assertStringContainsString('name="ts"', $corps);
        $this->assertStringContainsString('contact-rgpd', $corps);
    }

    public function test_le_sitemap_annonce_les_pages_libres(): void
    {
        $this->page()->translated('fr', 'atelier', 'L’atelier')->create();
        $this->page()->translated('fr', 'brouillon', 'Brouillon')->create(published: false);

        $sitemap = $this->get('/cedric-taldu/sitemap.xml')->body;

        $this->assertStringContainsString('<loc>' . self::SITE . '/fr/atelier</loc>', $sitemap);
        $this->assertStringNotContainsString('brouillon', $sitemap);
        $this->assertStringContainsString('<loc>' . self::SITE . '/fr/a-propos</loc>', $sitemap);
    }

    private function page(): PageFactory
    {
        return new PageFactory($this->pdo);
    }
}
