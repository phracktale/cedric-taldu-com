<?php

declare(strict_types=1);

namespace Tests\Functional;

use APress\Core\Csrf;
use APress\Core\Mail\ArrayMailer;
use APress\Core\Mail\EmailSender;
use APress\Boutique\Service\Payment\FakeGateway;
use APress\Boutique\Service\Payment\PaymentGateway;
use Tests\Support\AdminTestCase;
use Tests\Support\Factory\ArtworkFactory;
use Tests\Support\Factory\CategoryFactory;
use Tests\Support\Factory\UserFactory;

/**
 * Prodigi est une extension que la boutique ne connaît pas (13, lot A4).
 * Désactivée, la boutique vend les originaux et les éditions de l'atelier ; les
 * tirages à la demande, que plus personne n'imprime, sortent de la vente sans
 * que rien ne soit effacé.
 */
final class ProdigiDesactiveTest extends AdminTestCase
{
    private const OEUVRE = '/cedric-taldu/fr/oeuvre/articulation';
    private const SECRET = 'whsec_test';

    private FakeGateway $gateway;
    private int $oeuvre;
    private int $tirage;
    private int $edition;

    protected function setUp(): void
    {
        parent::setUp();

        $this->gateway = new FakeGateway(self::SECRET);
        $this->withService(PaymentGateway::class, fn (): PaymentGateway => $this->gateway);
        $courrier = new ArrayMailer();
        $this->withService(EmailSender::class, static fn (): EmailSender => $courrier);
        $this->withEnv(['STRIPE_WEBHOOK_SECRET' => self::SECRET]);

        $categorie = (new CategoryFactory($this->pdo))->published()->translated('fr', 'encres', 'Encres')->create();
        $this->oeuvre = (new ArtworkFactory($this->pdo))->published()->available()->priced(45000)
            ->translated('fr', 'articulation', 'Articulation')->create($categorie);
        $this->tirage = $this->reproduction('standard', 'prodigi_auto', 'Tirage courant', 'GLOBAL-HGE-12X16');
        $this->edition = $this->reproduction('limited', 'artist_manual', 'Édition rehaussée', null);
        (new UserFactory($this->pdo))->withEmail('admin@example.test')->create();
    }

    public function test_prodigi_est_active_par_defaut_et_depend_de_la_boutique(): void
    {
        $this->assertSame('1', $this->valeur("SELECT active FROM core_extensions WHERE name = 'prodigi'"));

        $fiche = $this->requete('GET', self::OEUVRE)->body;
        $this->assertStringContainsString('Tirage Fine Art', $fiche);
        $this->assertStringContainsString('Édition limitée rehaussée', $fiche);

        $this->seConnecter('admin@example.test');
        $this->postAvecJeton('/cedric-taldu/admin/extensions/boutique/desactiver');
        $this->assertSame('1', $this->valeur("SELECT active FROM core_extensions WHERE name = 'boutique'"));
    }

    public function test_la_fiche_ne_propose_plus_que_ce_que_l_atelier_expedie(): void
    {
        $this->desactiver();

        $fiche = $this->requete('GET', self::OEUVRE);

        $this->assertSame(200, $fiche->status);
        $this->assertStringContainsString('/panier/ajout', $fiche->body);
        $this->assertStringContainsString('Édition limitée rehaussée', $fiche->body);
        $this->assertStringNotContainsString('Tirage Fine Art', $fiche->body);
    }

    public function test_un_original_s_achete_de_bout_en_bout(): void
    {
        $this->desactiver();

        $this->acheter('original', $this->oeuvre);

        $this->assertSame('paid', $this->valeur('SELECT status FROM orders'));
        $this->assertSame('sold', $this->valeur("SELECT status FROM artworks WHERE id = {$this->oeuvre}"));
    }

    public function test_une_edition_de_l_atelier_s_achete_de_bout_en_bout(): void
    {
        $this->desactiver();

        $this->acheter('reproduction', $this->edition);

        $this->assertSame('paid', $this->valeur('SELECT status FROM orders'));
        $this->assertSame('4', $this->valeur("SELECT stock_qty FROM product_variants WHERE id = {$this->edition}"));
    }

    public function test_un_tirage_deja_au_panier_ne_peut_plus_etre_commande(): void
    {
        $panier = $this->ajouter('reproduction', $this->tirage);
        $this->desactiver();

        $this->commander($panier);

        $this->assertSame('0', $this->valeur('SELECT COUNT(*) FROM orders'));
    }

    public function test_les_adresses_du_prestataire_ne_repondent_plus(): void
    {
        $secret = substr(hash_hmac('sha256', 'prodigi-callback', str_repeat('a', 64)), 0, 32);
        $rappel = '/cedric-taldu/webhooks/prodigi/' . $secret;
        $corps = '{"data":{"order":{"id":"ord_inconnu"}}}';

        $this->assertSame(200, $this->requete('POST', $rappel, body: $corps)->status);
        $this->desactiver();

        $this->assertSame(404, $this->requete('POST', $rappel, body: $corps)->status);
    }

    public function test_le_back_office_ne_propose_plus_d_impression_a_la_demande(): void
    {
        $this->seConnecter('admin@example.test');
        $tirages = '/cedric-taldu/admin/oeuvres/' . $this->oeuvre . '/reproductions';

        $avec = $this->requete('GET', $tirages)->body;
        $liste = $this->requete('GET', '/cedric-taldu/admin/commandes')->body;
        $this->desactiver();
        $sans = $this->requete('GET', $tirages);

        foreach (['SKU Prodigi', 'prix_GLOBAL_HGE_16X20', 'name="reference_impression"', 'name="cadrage"'] as $attendu) {
            $this->assertStringContainsString($attendu, $avec);
            $this->assertStringNotContainsString($attendu, $sans->body);
        }
        $this->assertSame(200, $sans->status);
        $this->assertStringContainsString('edition-limitee', $sans->body);
        $this->assertStringNotContainsStringIgnoringCase('prodigi', $sans->body);
        $this->assertStringContainsString('/admin/commandes/suivi', $liste);
        $this->assertStringNotContainsString(
            '/admin/commandes/suivi',
            $this->requete('GET', '/cedric-taldu/admin/commandes')->body,
        );
    }

    public function test_corriger_un_prix_sans_imprimeur_garde_la_reference_d_impression(): void
    {
        $this->desactiver();
        $this->seConnecter('admin@example.test');

        $this->postAvecJeton('/cedric-taldu/admin/variantes/' . $this->tirage, [
            'sku' => 'ART-1', 'taille' => '30 × 40 cm', 'prix' => '75', 'stock' => '5', 'poids' => '300',
        ]);

        $this->assertSame('7500', $this->valeur("SELECT price_cents FROM product_variants WHERE id = {$this->tirage}"));
        $this->assertSame(
            'GLOBAL-HGE-12X16|fitPrintArea',
            $this->valeur("SELECT CONCAT(prodigi_sku, '|', prodigi_sizing) FROM product_variants WHERE id = {$this->tirage}"),
        );
    }

    public function test_une_commande_deja_chez_l_imprimeur_reste_consultable(): void
    {
        $this->acheter('reproduction', $this->tirage);
        $this->pdo->exec("UPDATE orders SET prodigi_order_id = 'ord_9', prodigi_status = 'InProgress'");
        $commande = (string) $this->valeur('SELECT id FROM orders');
        $this->desactiver();
        $this->seConnecter('admin@example.test');

        $fiche = $this->requete('GET', '/cedric-taldu/admin/commandes/' . $commande);

        $this->assertSame(200, $fiche->status);
        $this->assertStringContainsString('ord_9', $fiche->body);
        $this->assertSame(200, $this->requete('GET', '/cedric-taldu/admin/commandes')->status);
        $this->assertSame(303, $this->postAvecJeton('/cedric-taldu/admin/commandes/suivi')->status);
        // Rien à qui transmettre : la demande est sans effet, pas une erreur.
        $this->assertSame(302, $this->postAvecJeton('/cedric-taldu/admin/commandes/' . $commande . '/impression')->status);
    }

    private function desactiver(): void
    {
        $this->pdo->exec("UPDATE core_extensions SET active = 0 WHERE name = 'prodigi'");
    }

    private function acheter(string $nature, int $id): void
    {
        $this->commander($this->ajouter($nature, $id));
        $corps = json_encode([
            'id' => 'evt_1',
            'type' => 'checkout.session.completed',
            'data' => ['object' => [
                'id' => 'cs_test',
                'client_reference_id' => $this->valeur('SELECT reference FROM orders'),
                'payment_status' => 'paid',
                'payment_intent' => 'pi_1',
            ]],
        ], JSON_THROW_ON_ERROR);
        $reponse = $this->requete('POST', '/cedric-taldu/webhooks/stripe', server: [
            'HTTP_STRIPE_SIGNATURE' => $this->gateway->signPayload($corps, time()),
        ], body: $corps);
        $this->assertSame(200, $reponse->status);
    }

    private function ajouter(string $nature, int $id): string
    {
        $reponse = $this->requete('POST', '/cedric-taldu/fr/panier/ajout', post: [
            'kind' => $nature,
            'id' => (string) $id,
            Csrf::FIELD => $this->jetonCsrf(),
        ]);

        foreach ($reponse->cookies as $cookie) {
            if ($cookie->name === 'ct_cart') {
                return $cookie->value;
            }
        }

        return '';
    }

    private function commander(string $panier): void
    {
        $this->requete('POST', '/cedric-taldu/fr/commande', cookies: ['ct_cart' => $panier], post: [
            'nom' => 'Acheteur',
            'email' => 'acheteur@example.test',
            'mode' => 'shipping',
            'adresse' => '1 rue Test',
            'code_postal' => '75001',
            'ville' => 'Paris',
            'pays' => 'FR',
            'cgv' => 'on',
            Csrf::FIELD => $this->jetonCsrf(),
        ]);
    }

    private function reproduction(string $nature, string $circuit, string $titre, ?string $reference): int
    {
        $this->pdo->prepare(
            'INSERT INTO products (artwork_id, kind, processing_mode, edition_size, is_published, created_at, updated_at)
             VALUES (:art, :kind, :mode, :taille, 1, NOW(), NOW())'
        )->execute(['art' => $this->oeuvre, 'kind' => $nature, 'mode' => $circuit, 'taille' => $nature === 'limited' ? 30 : null]);
        $produit = (int) $this->pdo->lastInsertId();

        $this->pdo->prepare('INSERT INTO product_translations (product_id, locale, title) VALUES (:id, :l, :t)')
            ->execute(['id' => $produit, 'l' => 'fr', 't' => $titre]);
        $this->pdo->prepare(
            "INSERT INTO product_variants (product_id, sku, prodigi_sku, prodigi_sizing, size_label, price_cents,
                                           stock_qty, weight_grams, created_at, updated_at)
             VALUES (:prod, :sku, :ref, 'fitPrintArea', '30 × 40 cm', 6000, 5, 300, NOW(), NOW())"
        )->execute(['prod' => $produit, 'sku' => 'ART-' . bin2hex(random_bytes(4)), 'ref' => $reference]);

        return (int) $this->pdo->lastInsertId();
    }

    private function valeur(string $sql): ?string
    {
        $valeur = $this->pdo->query($sql)?->fetchColumn();

        return $valeur === false || $valeur === null ? null : (string) $valeur;
    }
}
