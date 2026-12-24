<?php

declare(strict_types=1);

namespace Tests\Functional;

use APress\Core\Csrf;
use APress\Core\Response;
use APress\Boutique\Service\Payment\FakeGateway;
use APress\Boutique\Service\Payment\PaymentGateway;
use Tests\Support\Factory\ArtworkFactory;
use Tests\Support\Factory\CategoryFactory;
use Tests\Support\FunctionalTestCase;

/**
 * Tunnel de commande (03-boutique §3).
 *
 * Le formulaire recueille l'identite, le mode de remise et l'adresse ; a la
 * validation, le panier est revalide, les montants recalcules, la commande
 * creee en `pending` et le client redirige vers Stripe. Aucun prix ne transite
 * par le formulaire.
 */
final class CommandeTest extends FunctionalTestCase
{
    private const COOKIE = 'ct_cart';

    private int $categoryId;
    private FakeGateway $gateway;

    protected function setUp(): void
    {
        parent::setUp();

        $this->gateway = new FakeGateway('whsec_test');
        $this->withService(PaymentGateway::class, fn (): PaymentGateway => $this->gateway);
        $this->withEnv(['STRIPE_WEBHOOK_SECRET' => 'whsec_test']);

        $this->categoryId = (new CategoryFactory($this->pdo))->published()
            ->translated('fr', 'encres', 'Encres')->create();
    }

    // ----------------------------------------------------------- affichage

    public function test_le_formulaire_de_commande_s_affiche_avec_un_panier(): void
    {
        $cookie = $this->panierAvecOeuvre();

        $reponse = $this->requete('GET', '/cedric-taldu/fr/commande', cookies: [self::COOKIE => $cookie]);

        $this->assertSame(200, $reponse->status);
        $this->assertStringContainsString('name="email"', $reponse->body);
        // Case CGV obligatoire (03-boutique §3, étape 2).
        $this->assertStringContainsString('name="cgv"', $reponse->body);
    }

    public function test_le_tunnel_affiche_le_port_le_total_la_reception_et_le_paiement(): void
    {
        // 03-boutique §3 : le récapitulatif éclaire l'acheteur avant paiement —
        // frais de port, total, fenêtre de réception estimée, moyen de paiement.
        $cookie = $this->panierAvecEditionRehaussee();

        $corps = $this->requete('GET', '/cedric-taldu/fr/commande', cookies: [self::COOKIE => $cookie])->body;

        $this->assertStringContainsString('Frais de port', $corps);
        $this->assertStringContainsString('Réception estimée entre le', $corps);
        $this->assertStringContainsString('Paiement sécurisé par carte', $corps);
        // Les deux modes portent leur total, pour la mise à jour côté client.
        $this->assertStringContainsString('value="shipping"', $corps);
        // Un original ordinaire s'expédie : pas de choix de mode (retours du 2026-09-25).
        $this->assertStringContainsString('data-total=', $corps);
    }

    public function test_le_tunnel_ne_rend_qu_un_seul_element_main(): void
    {
        // La mise en page ouvre déjà <main id="contenu"> : un second élément
        // dupliquait l'identifiant et le repère de navigation.
        $cookie = $this->panierAvecOeuvre();

        $corps = $this->requete('GET', '/cedric-taldu/fr/commande', cookies: [self::COOKIE => $cookie])->body;

        $this->assertSame(1, substr_count($corps, '<main'));
        $this->assertSame(1, substr_count($corps, 'id="contenu"'));
    }

    public function test_la_remise_en_main_propre_annonce_des_frais_de_deplacement_offerts(): void
    {
        // Revue du 2026-09-24 : pas de « port gratuit » pour un retrait, mais des
        // frais de déplacement offerts dans un rayon de 30 km autour d'Amiens.
        $cookie = $this->panierAvecEditionRehaussee();

        $corps = $this->requete('GET', '/cedric-taldu/fr/commande', cookies: [self::COOKIE => $cookie])->body;

        $this->assertStringContainsString('Frais de déplacement offerts', $corps);
        $this->assertStringContainsString('30 km', $corps);
    }

    public function test_la_case_cgv_pointe_le_pdf_dans_la_langue_du_tunnel(): void
    {
        // La case doit permettre de LIRE les CGV avant de les accepter : un lien
        // vers le PDF, dans la langue courante.
        $cookie = $this->panierAvecOeuvre();

        $fr = $this->requete('GET', '/cedric-taldu/fr/commande', cookies: [self::COOKIE => $cookie])->body;
        $en = $this->requete('GET', '/cedric-taldu/en/checkout', cookies: [self::COOKIE => $cookie])->body;

        $this->assertStringContainsString('documents/cgv-cedric-taldu-fr.pdf', $fr);
        $this->assertStringContainsString('documents/cgv-cedric-taldu-en.pdf', $en);
    }

    public function test_un_panier_vide_renvoie_au_panier(): void
    {
        $reponse = $this->requete('GET', '/cedric-taldu/fr/commande');

        $this->assertSame(303, $reponse->status);
        $this->assertStringContainsString('/panier', $reponse->header('Location') ?? '');
    }

    // ----------------------------------------------------------- validation

    public function test_une_commande_valide_redirige_vers_stripe(): void
    {
        $cookie = $this->panierAvecOeuvre();

        $reponse = $this->commander($cookie);

        $this->assertSame(303, $reponse->status);
        $this->assertStringContainsString('checkout.stripe.test', $reponse->header('Location') ?? '');
        $this->assertSame(1, (int) $this->valeur('SELECT COUNT(*) FROM orders'));
        $this->assertSame('pending', $this->valeur('SELECT status FROM orders'));
    }

    public function test_la_commande_fige_les_bons_montants(): void
    {
        // Un tirage est expedie par Prodigi : son port suit le devis Prodigi.
        // Prodigi n'etant pas configure en test, c'est le FORFAIT de secours qui
        // s'applique (7,90 € par copie), figé sur la commande.
        $cookie = $this->panierAvecReproduction();

        $this->commander($cookie);

        $this->assertSame(6000, (int) $this->valeur('SELECT subtotal_cents FROM orders'));
        $this->assertSame(790, (int) $this->valeur('SELECT shipping_cents FROM orders'));
        $this->assertSame(6790, (int) $this->valeur('SELECT total_cents FROM orders'));
    }

    public function test_un_tirage_sans_retractation_est_annonce_avant_le_paiement(): void
    {
        // 2026-10-28 : le client l'apprend avant de payer, sur le récapitulatif.
        $cookie = $this->panierAvecReproduction(sansRetractation: true);

        $reponse = $this->requete('GET', '/cedric-taldu/fr/commande', cookies: [self::COOKIE => $cookie]);

        $this->assertMatchesRegularExpression('~<p class="commande-retractation"[^>]*>[^<]*droit de rétractation~', $reponse->body);
    }

    public function test_sans_le_reglage_le_paiement_ne_parle_pas_de_retractation(): void
    {
        $cookie = $this->panierAvecReproduction();

        $reponse = $this->requete('GET', '/cedric-taldu/fr/commande', cookies: [self::COOKIE => $cookie]);

        $this->assertStringNotContainsString('commande-retractation', $reponse->body);
    }

    public function test_la_commande_fige_l_absence_de_retractation_du_tirage(): void
    {
        // Figée sur la ligne comme le prix : décocher plus tard le réglage
        // ne change pas ce que le client a accepté.
        $cookie = $this->panierAvecReproduction(sansRetractation: true);

        $this->commander($cookie);

        $this->assertSame('1', $this->valeur('SELECT no_withdrawal FROM order_items'));
    }

    public function test_une_edition_rehaussee_garde_son_droit_de_retractation(): void
    {
        $cookie = $this->panierAvecEditionRehaussee(sansRetractation: true);

        $this->commander($cookie);

        $this->assertSame('0', $this->valeur('SELECT no_withdrawal FROM order_items'));
    }

    public function test_le_retrait_n_est_pas_propose_pour_une_reproduction(): void
    {
        // Une reproduction est expediee par Prodigi : la remise en main propre
        // disparait du formulaire.
        $cookie = $this->panierAvecReproduction();

        $reponse = $this->requete('GET', '/cedric-taldu/fr/commande', cookies: [self::COOKIE => $cookie]);

        $this->assertSame(200, $reponse->status);
        $this->assertStringNotContainsString('value="pickup"', $reponse->body);
    }

    public function test_le_retrait_est_refuse_au_paiement_pour_une_reproduction(): void
    {
        // Meme si le mode « pickup » est forcé cote client, le serveur refuse :
        // aucune commande n'est creee.
        $cookie = $this->panierAvecReproduction();

        $reponse = $this->commander($cookie, ['mode' => 'pickup']);

        $this->assertSame(422, $reponse->status);
        $this->assertSame(0, (int) $this->valeur('SELECT COUNT(*) FROM orders'));
    }

    public function test_l_oeuvre_est_reservee_par_la_commande(): void
    {
        $cookie = $this->panierAvecOeuvre();

        $this->commander($cookie);

        $this->assertSame('reserved', $this->valeur('SELECT status FROM artworks LIMIT 1'));
    }

    public function test_le_montant_envoye_a_stripe_est_celui_recalcule(): void
    {
        // 03-boutique §8.2 : PriceIntegrity. Le formulaire pousse un faux total,
        // ignore.
        $cookie = $this->panierAvecOeuvre();

        $this->commander($cookie, ['total' => '1', 'prix' => '1']);

        $demande = $this->gateway->lastCheckout();
        $this->assertNotNull($demande);
        $this->assertSame(45000, $demande['total']);
    }

    public function test_les_conditions_generales_non_acceptees_bloquent_la_commande(): void
    {
        $cookie = $this->panierAvecOeuvre();

        $reponse = $this->commander($cookie, ['cgv' => null]);

        $this->assertContains($reponse->status, [422, 200]);
        $this->assertSame(0, (int) $this->valeur('SELECT COUNT(*) FROM orders'));
    }

    public function test_une_adresse_incomplete_en_expedition_bloque_la_commande(): void
    {
        $cookie = $this->panierAvecOeuvre();

        $reponse = $this->commander($cookie, ['ville' => '', 'code_postal' => '']);

        $this->assertContains($reponse->status, [422, 200]);
        $this->assertSame(0, (int) $this->valeur('SELECT COUNT(*) FROM orders'));
    }

    // ------------------------- livraison selon le produit (retours 2026-09-25)

    public function test_un_original_ordinaire_s_expedie_sans_choix_de_mode(): void
    {
        $cookie = $this->panierAvecOeuvre();

        $corps = $this->requete('GET', '/cedric-taldu/fr/commande', cookies: [self::COOKIE => $cookie])->body;

        $this->assertStringContainsString('<input type="hidden" name="mode" value="shipping">', $corps);
        $this->assertStringNotContainsString('value="pickup"', $corps);
        $this->assertStringNotContainsString('class="commande-modes"', $corps);
        $this->assertStringContainsString('name="adresse"', $corps);
    }

    public function test_une_edition_rehaussee_propose_expedition_ou_remise_en_main_propre(): void
    {
        $cookie = $this->panierAvecEditionRehaussee();

        $corps = $this->requete('GET', '/cedric-taldu/fr/commande', cookies: [self::COOKIE => $cookie])->body;

        $this->assertStringContainsString('class="commande-modes"', $corps);
        $this->assertStringContainsString('type="radio" name="mode" value="shipping"', $corps);
        $this->assertStringContainsString('value="pickup"', $corps);
    }

    public function test_un_original_ordinaire_ne_se_remet_pas_en_main_propre(): void
    {
        $cookie = $this->panierAvecOeuvre();

        $this->commander($cookie, ['mode' => 'pickup']);

        $this->assertSame(0, (int) $this->valeur('SELECT COUNT(*) FROM orders'));
    }

    public function test_une_remise_en_main_propre_dans_le_rayon_est_offerte(): void
    {
        // Revue du 2026-09-24 : l'artiste se déplace jusqu'à l'acheteur, dans un
        // rayon de 30 km autour d'Amiens. L'adresse sert à mesurer la distance.
        $cookie = $this->panierAvecEditionRehaussee();

        $reponse = $this->commander($cookie, ['mode' => 'pickup', 'adresse' => '25 allée des Lilas', 'code_postal' => '80470']);

        $this->assertSame(303, $reponse->status);
        $this->assertSame('pickup', $this->valeur('SELECT shipping_method FROM orders'));
        $this->assertSame(0, (int) $this->valeur('SELECT shipping_cents FROM orders'));
        $this->assertSame('80470', $this->geocodeur->demandes[0]->postalCode);
    }

    public function test_une_remise_en_main_propre_au_dela_du_rayon_est_refusee(): void
    {
        $this->geocodeur->loin();
        $cookie = $this->panierAvecEditionRehaussee();

        $reponse = $this->commander($cookie, ['mode' => 'pickup', 'ville' => 'Paris', 'code_postal' => '75001']);

        $this->assertContains($reponse->status, [422, 200]);
        $this->assertStringContainsString('30 km', $reponse->body);
        $this->assertSame(0, (int) $this->valeur('SELECT COUNT(*) FROM orders'));
    }

    public function test_sans_zone_reglee_la_remise_en_main_propre_n_est_ni_proposee_ni_acceptee(): void
    {
        $this->pdo->exec("DELETE FROM settings WHERE `key` = 'shipping.hand_delivery'");
        $cookie = $this->panierAvecEditionRehaussee();

        $corps = $this->requete('GET', '/cedric-taldu/fr/commande', cookies: [self::COOKIE => $cookie])->body;
        $reponse = $this->commander($cookie, ['mode' => 'pickup', 'adresse' => '25 allée des Lilas', 'code_postal' => '80470']);

        $this->assertStringNotContainsString('value="pickup"', $corps);
        $this->assertStringContainsString('n’est pas proposée', $reponse->body);
        $this->assertSame(0, (int) $this->valeur('SELECT COUNT(*) FROM orders'));
        $this->assertSame([], $this->geocodeur->demandes);
    }

    public function test_une_remise_en_main_propre_invérifiable_est_refusee(): void
    {
        $this->geocodeur->muet();
        $cookie = $this->panierAvecEditionRehaussee();

        $reponse = $this->commander($cookie, ['mode' => 'pickup']);

        $this->assertContains($reponse->status, [422, 200]);
        $this->assertSame(0, (int) $this->valeur('SELECT COUNT(*) FROM orders'));
    }

    public function test_la_case_cgv_renvoie_aussi_a_la_politique_de_confidentialite(): void
    {
        $cookie = $this->panierAvecOeuvre();

        $corps = $this->requete('GET', '/cedric-taldu/fr/commande', cookies: [self::COOKIE => $cookie])->body;

        $this->assertStringContainsString('href="/cedric-taldu/fr/confidentialite"', $corps);
        $this->assertMatchesRegularExpression('~<input type="checkbox"[^>]*name="newsletter"~', $corps);
    }

    public function test_cocher_la_newsletter_a_la_commande_abonne_l_acheteur(): void
    {
        $cookie = $this->panierAvecOeuvre();

        $this->commander($cookie, ['newsletter' => '1']);

        $this->assertSame('checkout', (string) $this->valeur(
            "SELECT source FROM newsletter_subscribers WHERE email = 'acheteur@example.test'"
        ));
    }

    public function test_l_expedition_annonce_son_transporteur(): void
    {
        $cookie = $this->panierAvecOeuvre();

        $corps = $this->requete('GET', '/cedric-taldu/fr/commande', cookies: [self::COOKIE => $cookie])->body;

        $this->assertStringContainsString('Expédition Colissimo', $corps);
    }

    public function test_une_oeuvre_hors_gabarit_bascule_le_tunnel_sur_rendez_vous(): void
    {
        $artwork = (new ArtworkFactory($this->pdo))->published()->available()->priced(450000)->oversized()
            ->translated('fr', 'grand-format', 'Grand format')->create($this->categoryId);
        $cookie = $this->ajouter('original', $artwork);

        $corps = $this->requete('GET', '/cedric-taldu/fr/commande', cookies: [self::COOKIE => $cookie])->body;

        $this->assertStringContainsString('value="appointment"', $corps);
        $this->assertStringNotContainsString('value="shipping"', $corps);
        $this->assertStringNotContainsString('value="pickup"', $corps);
        $this->assertStringContainsString('téléphone ou visio', $corps);
    }

    public function test_une_oeuvre_hors_gabarit_se_commande_sans_adresse(): void
    {
        $artwork = (new ArtworkFactory($this->pdo))->published()->available()->priced(450000)->oversized()
            ->translated('fr', 'grand-format', 'Grand format')->create($this->categoryId);
        $cookie = $this->ajouter('original', $artwork);

        $reponse = $this->commander($cookie, ['mode' => 'appointment', 'adresse' => '', 'code_postal' => '', 'ville' => '']);

        $this->assertSame(303, $reponse->status);
        $this->assertSame('appointment', $this->valeur('SELECT shipping_method FROM orders'));
    }

    public function test_une_remise_en_main_propre_exige_une_adresse(): void
    {
        $cookie = $this->panierAvecEditionRehaussee();

        $reponse = $this->commander($cookie, ['mode' => 'pickup', 'adresse' => '', 'code_postal' => '', 'ville' => '']);

        $this->assertContains($reponse->status, [422, 200]);
        $this->assertSame(0, (int) $this->valeur('SELECT COUNT(*) FROM orders'));
    }

    // ------------------------- œuvres en plusieurs exemplaires (2026-10-27)

    public function test_une_oeuvre_en_exemplaires_se_commande_sans_reservation(): void
    {
        // Seule une pièce unique se réserve pendant le paiement ; des
        // exemplaires se décomptent au paiement, comme les reproductions.
        $livre = (new ArtworkFactory($this->pdo))->published()->available()->priced(3500)->stock('quantity', 5)
            ->translated('fr', 'livre', 'Livre d’artiste')->create($this->categoryId);
        $cookie = $this->ajouter('original', $livre);
        $this->pdo->exec('UPDATE cart_items SET qty = 2');

        $reponse = $this->commander($cookie);

        $this->assertSame(303, $reponse->status);
        $this->assertSame('2', (string) $this->valeur("SELECT qty FROM order_items WHERE kind = 'original'"));
        $this->assertSame('available', $this->valeur("SELECT status FROM artworks WHERE id = {$livre}"));
        $this->assertNull($this->valeur("SELECT reserved_until FROM artworks WHERE id = {$livre}"));
    }

    // ------------------------------------------- port sur devis (2026-10-26)

    public function test_une_oeuvre_au_port_sur_devis_ne_se_paie_pas_en_ligne(): void
    {
        // Constaté en production le 2026-10-20 : le bouton de paiement
        // renvoyait au panier sans un mot. Le tunnel dit désormais pourquoi, et
        // mène au formulaire de contact, pré-rempli avec l'œuvre.
        $cookie = $this->ajouter('original', (new ArtworkFactory($this->pdo))->published()->available()->priced(45000)
            ->translated('fr', 'grand-format', 'Grand format')->shippingOnQuote()->create($this->categoryId));

        $reponse = $this->requete('GET', '/cedric-taldu/fr/commande', cookies: [self::COOKIE => $cookie]);

        $this->assertSame(200, $reponse->status);
        $this->assertStringContainsString('Les frais de port de « Grand format » sont établis sur devis', $reponse->body);
        $this->assertStringContainsString('href="/cedric-taldu/fr/contact?oeuvre=grand-format"', $reponse->body);
        $this->assertStringNotContainsString('commande-payer', $reponse->body);
    }

    public function test_une_oeuvre_sans_poids_ne_se_paie_pas_en_ligne(): void
    {
        $cookie = $this->ajouter('original', (new ArtworkFactory($this->pdo))->published()->available()->priced(40000)
            ->translated('fr', 'paysage-2', 'Paysage 2')->weighing(null)->create($this->categoryId));

        $reponse = $this->requete('GET', '/cedric-taldu/fr/commande', cookies: [self::COOKIE => $cookie]);

        $this->assertStringContainsString('Les frais de port de « Paysage 2 » sont établis sur devis', $reponse->body);
        $this->assertStringNotContainsString('commande-payer', $reponse->body);
    }

    public function test_une_commande_au_port_sur_devis_est_refusee_avec_une_explication(): void
    {
        // Le formulaire envoyé malgré tout (page ancienne, double onglet) : plus
        // de renvoi muet au panier, une explication, et aucune commande.
        $cookie = $this->ajouter('original', (new ArtworkFactory($this->pdo))->published()->available()->priced(45000)
            ->translated('fr', 'grand-format', 'Grand format')->shippingOnQuote()->create($this->categoryId));

        $reponse = $this->commander($cookie);

        $this->assertSame(422, $reponse->status);
        $this->assertStringContainsString('Les frais de port de cette commande sont établis sur devis', $reponse->body);
        $this->assertSame(0, (int) $this->valeur('SELECT COUNT(*) FROM orders'));
    }

    public function test_un_honeypot_rempli_est_rejete_sans_creer_de_commande(): void
    {
        // 06-securite §6.1 : champ masqué rempli → rejet, sans informer le robot.
        $cookie = $this->panierAvecOeuvre();

        $reponse = $this->commander($cookie, ['site_web' => 'http://spam.example']);

        $this->assertSame(0, (int) $this->valeur('SELECT COUNT(*) FROM orders'));
        // Réponse d'apparence normale : ni 500, ni message d'erreur explicite.
        $this->assertNotSame(500, $reponse->status);
    }

    public function test_une_oeuvre_vendue_entre_temps_renvoie_au_panier(): void
    {
        $cookie = $this->panierAvecOeuvre();
        $this->pdo->exec("UPDATE artworks SET status = 'sold'");

        $reponse = $this->commander($cookie);

        $this->assertSame(303, $reponse->status);
        $this->assertStringContainsString('/panier', $reponse->header('Location') ?? '');
        $this->assertSame(0, (int) $this->valeur('SELECT COUNT(*) FROM orders'));
    }

    public function test_un_email_avec_saut_de_ligne_est_refuse(): void
    {
        // 06-securite §6.6 : CRLF dans l'e-mail → rejet.
        $cookie = $this->panierAvecOeuvre();

        $reponse = $this->commander($cookie, ['email' => "acheteur@example.test\r\nBcc: x@y.z"]);

        $this->assertSame(0, (int) $this->valeur('SELECT COUNT(*) FROM orders'));
        $this->assertNotSame(303, $reponse->status);
    }

    public function test_un_ajout_de_commande_sans_jeton_csrf_est_refuse(): void
    {
        $cookie = $this->panierAvecOeuvre();

        $reponse = $this->requete('POST', '/cedric-taldu/fr/commande', cookies: [self::COOKIE => $cookie], post: [
            'email' => 'acheteur@example.test',
        ]);

        $this->assertContains($reponse->status, [403, 419]);
    }

    // --------------------------------------------------------- confirmation

    public function test_la_page_de_confirmation_lit_l_etat_de_la_commande(): void
    {
        $cookie = $this->panierAvecOeuvre();
        $this->commander($cookie);

        $reference = (string) $this->valeur('SELECT reference FROM orders');
        $token = (string) $this->valeur('SELECT access_token FROM orders');

        $reponse = $this->requete(
            'GET',
            '/cedric-taldu/fr/commande/confirmation/' . $reference . '?t=' . $token,
        );

        $this->assertSame(200, $reponse->status);
        $this->assertStringContainsString($reference, $reponse->body);
    }

    public function test_la_confirmation_sans_jeton_valide_ne_montre_rien(): void
    {
        // 03-boutique §3, étape 3 : « aucune information de commande n'est
        // accessible sans lui ».
        $cookie = $this->panierAvecOeuvre();
        $this->commander($cookie);

        $reference = (string) $this->valeur('SELECT reference FROM orders');

        $reponse = $this->requete(
            'GET',
            '/cedric-taldu/fr/commande/confirmation/' . $reference . '?t=' . str_repeat('0', 64),
        );

        $this->assertSame(404, $reponse->status);
    }

    public function test_la_confirmation_d_une_reference_inconnue_repond_404(): void
    {
        $reponse = $this->requete(
            'GET',
            '/cedric-taldu/fr/commande/confirmation/CT-2026-9999?t=' . str_repeat('a', 64),
        );

        $this->assertSame(404, $reponse->status);
    }

    // ------------------------------------------------------------ assistance

    private function jeton(): string
    {
        $jeton = $this->session->get(Csrf::SESSION_KEY);

        if (!is_string($jeton) || $jeton === '') {
            $jeton = str_repeat('a', 64);
            $this->session->set(Csrf::SESSION_KEY, $jeton);
        }

        return $jeton;
    }

    /**
     * @param array<string, string|null> $surcharge
     */
    private function commander(string $cookie, array $surcharge = []): Response
    {
        $post = [
            'nom' => 'Acheteur',
            'email' => 'acheteur@example.test',
            'mode' => 'shipping',
            'adresse' => '12 rue des Trois-Cailloux',
            'code_postal' => '80000',
            'ville' => 'Amiens',
            'pays' => 'FR',
            'cgv' => 'on',
            Csrf::FIELD => $this->jeton(),
            ...$surcharge,
        ];

        $post = array_filter($post, static fn ($v): bool => $v !== null);

        return $this->requete('POST', '/cedric-taldu/fr/commande', cookies: [self::COOKIE => $cookie], post: $post);
    }

    /** Édition limitée rehaussée à l'atelier (circuit manuel). */
    private function panierAvecEditionRehaussee(bool $sansRetractation = false): string
    {
        $oeuvre = (new ArtworkFactory($this->pdo))->published()->available()->priced(45000)
            ->translated('fr', 'rehaut', 'Œuvre rehaussée');
        $artwork = ($sansRetractation ? $oeuvre->printsWithoutWithdrawal() : $oeuvre)->create($this->categoryId);

        $this->pdo->prepare(
            "INSERT INTO products (artwork_id, kind, processing_mode, edition_size, is_published, created_at, updated_at)
             VALUES (:art, 'limited', 'artist_manual', 20, 1, NOW(), NOW())"
        )->execute(['art' => $artwork]);
        $product = (int) $this->pdo->lastInsertId();

        $this->pdo->prepare(
            'INSERT INTO product_translations (product_id, locale, title) VALUES (:id, :l, :t)'
        )->execute(['id' => $product, 'l' => 'fr', 't' => 'Édition rehaussée']);

        $this->pdo->prepare(
            'INSERT INTO product_variants (product_id, sku, size_label, price_cents, stock_qty, weight_grams,
                                           created_at, updated_at)
             VALUES (:prod, :sku, :size, 25000, 5, 300, NOW(), NOW())'
        )->execute(['prod' => $product, 'sku' => 'LIM-' . bin2hex(random_bytes(4)), 'size' => '50 × 70 cm']);

        return $this->ajouter('reproduction', (int) $this->pdo->lastInsertId());
    }

    private function panierAvecOeuvre(): string
    {
        $artwork = (new ArtworkFactory($this->pdo))->published()->available()->priced(45000)
            ->translated('fr', 'articulation', 'Articulation')
            ->create($this->categoryId);

        return $this->ajouter('original', $artwork);
    }

    private function panierAvecReproduction(bool $sansRetractation = false): string
    {
        $oeuvre = (new ArtworkFactory($this->pdo))->published()->available()->priced(45000)
            ->translated('fr', 'tirage', 'Œuvre');
        $artwork = ($sansRetractation ? $oeuvre->printsWithoutWithdrawal() : $oeuvre)->create($this->categoryId);

        $this->pdo->prepare(
            'INSERT INTO products (artwork_id, kind, is_published, created_at, updated_at)
             VALUES (:art, :kind, 1, NOW(), NOW())'
        )->execute(['art' => $artwork, 'kind' => 'standard']);
        $product = (int) $this->pdo->lastInsertId();

        $this->pdo->prepare(
            'INSERT INTO product_translations (product_id, locale, title) VALUES (:id, :l, :t)'
        )->execute(['id' => $product, 'l' => 'fr', 't' => 'Tirage d’art']);

        $this->pdo->prepare(
            'INSERT INTO product_variants (product_id, sku, size_label, price_cents, stock_qty, weight_grams,
                                           created_at, updated_at)
             VALUES (:prod, :sku, :size, 6000, 5, 300, NOW(), NOW())'
        )->execute(['prod' => $product, 'sku' => 'ART-' . bin2hex(random_bytes(4)), 'size' => '30 × 40 cm']);

        return $this->ajouter('reproduction', (int) $this->pdo->lastInsertId());
    }

    private function ajouter(string $kind, int $id): string
    {
        $reponse = $this->requete('POST', '/cedric-taldu/fr/panier/ajout', post: [
            'kind' => $kind,
            'id' => (string) $id,
            Csrf::FIELD => $this->jeton(),
        ]);

        foreach ($reponse->cookies as $cookie) {
            if ($cookie->name === self::COOKIE) {
                return $cookie->value;
            }
        }

        return '';
    }

    private function valeur(string $sql): ?string
    {
        $statement = $this->pdo->query($sql);

        if ($statement === false) {
            return null;
        }

        $value = $statement->fetchColumn();

        return $value === false || $value === null ? null : (string) $value;
    }
}
