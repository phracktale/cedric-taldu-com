<?php

declare(strict_types=1);

namespace APress\Boutique;

use APress\Boutique\Http\Admin\BillingController;
use APress\Boutique\Http\Admin\DeliveryController;
use APress\Boutique\Http\Admin\OrderController;
use APress\Boutique\Http\Admin\PrintSettingsController;
use APress\Boutique\Http\Admin\ProductController;
use APress\Boutique\Http\Front\AccountController;
use APress\Boutique\Http\Front\CartController;
use APress\Boutique\Http\Front\CheckoutController;
use APress\Boutique\Http\Front\StripeWebhookController;
use APress\Boutique\Repository\Admin\OrderAdminRepository;
use APress\Boutique\Repository\Admin\ProductAdminRepository;
use APress\Boutique\Repository\Admin\ShippingAdminRepository;
use APress\Boutique\Repository\CartRepository;
use APress\Boutique\Repository\CustomerLoginRepository;
use APress\Boutique\Repository\FulfillmentRepository;
use APress\Boutique\Repository\OrderRepository;
use APress\Boutique\Repository\PersistedOrder;
use APress\Boutique\Repository\ProductRepository;
use APress\Boutique\Repository\ShippingRepository;
use APress\Boutique\Repository\StockRepository;
use APress\Boutique\Repository\StripeEventRepository;
use APress\Boutique\Repository\VatRepository;
use APress\Boutique\Service\Account\CustomerLogin;
use APress\Boutique\Service\Account\CustomerSession;
use APress\Boutique\Service\Account\MailingLists;
use APress\Boutique\Service\Fulfillment\Printers;
use APress\Boutique\Service\Fulfillment\PrintOnDemand;
use APress\Boutique\Service\Fulfillment\ShipmentRecorder;
use APress\Boutique\Service\Fulfillment\TrackingRefresh;
use APress\Boutique\Service\Invoice\InvoiceDownload;
use APress\Boutique\Service\Invoice\InvoiceRenderer;
use APress\Boutique\Service\Mail\CustomerMailer;
use APress\Boutique\Service\Mail\OrderMailer;
use APress\Boutique\Service\Payment\CheckoutService;
use APress\Boutique\Service\Payment\OrderRefund;
use APress\Boutique\Service\Payment\PaymentEventHandler;
use APress\Boutique\Service\Payment\PaymentGateway;
use APress\Boutique\Service\Payment\ShippingPricer;
use APress\Boutique\Service\Payment\StripeCheckoutGateway;
use APress\Boutique\Service\Payment\StripeConfig;
use APress\Boutique\Service\Payment\StripeStartupCheck;
use APress\Boutique\Service\Shipping\BanGeocoder;
use APress\Boutique\Service\Shipping\CarrierRegistry;
use APress\Boutique\Service\Shipping\ColissimoCarrier;
use APress\Boutique\Service\Shipping\Geocoder;
use APress\Boutique\Site\CartContext;
use APress\Boutique\Site\CartState;
use APress\Boutique\Site\PrintQualityPanel;
use APress\Boutique\Site\SellerContact;
use APress\Boutique\Site\ShopSeller;
use APress\Core\Auth\Throttle;
use APress\Core\ClockInterface;
use APress\Core\Config;
use APress\Core\Contact\MailingList;
use APress\Core\Contact\SiteContact;
use APress\Core\Container;
use APress\Core\CookieFactory;
use APress\Core\Csrf;
use APress\Core\Env;
use APress\Core\Extension\Hooks;
use APress\Core\Front\Chrome;
use APress\Core\I18n\UrlGenerator;
use APress\Core\LoggerInterface;
use APress\Core\Mail\EmailSender;
use APress\Core\Repository\SettingRepository;
use APress\Core\Repository\SettingsAdminRepository;
use APress\Core\SessionInterface;
use APress\Core\Site\Contributions;
use APress\Core\Site\Resolve;
use APress\Core\StaticSite\Invalidator;
use APress\Core\Ui\AdminPages;
use APress\Core\View\View;
use APress\Galerie\Repository\ArtworkRepository;
use PDO;

/** Câblage de l'extension Boutique. */
final class BoutiqueServices
{
    public static function register(Hooks $hooks): void
    {
        self::repositories($hooks);
        self::payment($hooks);
        self::sale($hooks);
        self::site($hooks);
        self::controllers($hooks);
    }

    private static function repositories(Hooks $hooks): void
    {
        $hooks->addService(CartRepository::class, static fn (Container $c): CartRepository
            => new CartRepository(Resolve::get($c, PDO::class), Resolve::get($c, Printers::class)->current() !== null));
        $hooks->addService(ProductRepository::class, static fn (Container $c): ProductRepository
            => new ProductRepository(Resolve::get($c, PDO::class), Resolve::get($c, Printers::class)->current() !== null));
        $hooks->addService(OrderRepository::class, static fn (Container $c): OrderRepository
            => new OrderRepository(Resolve::get($c, PDO::class)));
        $hooks->addService(StockRepository::class, static fn (Container $c): StockRepository
            => new StockRepository(Resolve::get($c, PDO::class)));
        $hooks->addService(StripeEventRepository::class, static fn (Container $c): StripeEventRepository
            => new StripeEventRepository(Resolve::get($c, PDO::class)));
        $hooks->addService(VatRepository::class, static fn (Container $c): VatRepository
            => new VatRepository(Resolve::get($c, PDO::class)));
        $hooks->addService(ShippingRepository::class, static fn (Container $c): ShippingRepository
            => new ShippingRepository(Resolve::get($c, PDO::class)));
        // Impression à la demande : l'imprimeur en service est celui qu'une extension
        // apporte (contrat PrintOnDemand), ou aucun.
        $hooks->addService(FulfillmentRepository::class, static fn (Container $c): FulfillmentRepository
            => new FulfillmentRepository(Resolve::get($c, PDO::class)));
        // Espace client par lien e-mail (revue du 2026-09-24).
        $hooks->addService(CustomerLoginRepository::class, static fn (Container $c): CustomerLoginRepository
            => new CustomerLoginRepository(Resolve::get($c, PDO::class)));
        $hooks->addService(OrderAdminRepository::class, static fn (Container $c): OrderAdminRepository
            => new OrderAdminRepository(Resolve::get($c, PDO::class)));
        $hooks->addService(ProductAdminRepository::class, static fn (Container $c): ProductAdminRepository
            => new ProductAdminRepository(Resolve::get($c, PDO::class)));
    }

    private static function payment(Hooks $hooks): void
    {
        // STRIPE_ENV choisit la paire de clés (test | prod). L'invariant — aucune clé
        // de production hors production — est vérifié AU DÉMARRAGE (06-securite §7).
        $hooks->addService(StripeConfig::class, static function (Container $c): StripeConfig {
            $env = Resolve::get($c, Env::class);

            return StripeConfig::resolve(
                $env->getOptional('STRIPE_ENV', StripeConfig::MODE_TEST) ?? StripeConfig::MODE_TEST,
                Resolve::get($c, Config::class)->env,
                [
                    'testKey' => $env->getOptional('STRIPE_TEST_SECRET_KEY', '') ?? '',
                    'testWebhook' => $env->getOptional('STRIPE_TEST_WEBHOOK_SECRET', '') ?? '',
                    'liveKey' => $env->getOptional('STRIPE_LIVE_SECRET_KEY', '') ?? '',
                    'liveWebhook' => $env->getOptional('STRIPE_LIVE_WEBHOOK_SECRET', '') ?? '',
                ],
            );
        });
        $hooks->addService(StripeStartupCheck::class, static fn (Container $c): StripeStartupCheck => new StripeStartupCheck(
            static fn (): StripeConfig => Resolve::get($c, StripeConfig::class),
        ));
    }

    private static function sale(Hooks $hooks): void
    {
        $hooks->addService(PaymentGateway::class, static fn (Container $c): PaymentGateway => new StripeCheckoutGateway(
            // Clés déjà résolues et validées au démarrage (voir StripeConfig). Sans
            // clé, on ne bascule PAS silencieusement sur un double : le site
            // annoncerait des paiements qui n'existent pas. La passerelle de test
            // n'est câblée que par les tests, explicitement. La clé reste une chaîne :
            // la passerelle ne construit son StripeClient qu'au premier paiement.
            Resolve::get($c, StripeConfig::class)->secretKey,
            Resolve::get($c, StripeConfig::class)->webhookSecret,
        ));
        $hooks->addService(PaymentEventHandler::class, static fn (Container $c): PaymentEventHandler
            => new PaymentEventHandler(
                Resolve::get($c, PDO::class),
                Resolve::get($c, StripeEventRepository::class),
                Resolve::get($c, OrderRepository::class),
                Resolve::get($c, StockRepository::class),
                Resolve::get($c, LoggerInterface::class),
                Resolve::get($c, OrderMailer::class),
                // Lien de consultation signe (03-boutique §7) : reference + jeton,
                // construits cote serveur a partir de la commande.
                static fn (PersistedOrder $order): string => Resolve::get($c, UrlGenerator::class)->absolute(
                    'checkout.confirmation',
                    ['locale' => $order->locale->value, 'reference' => $order->reference],
                ) . '?t=' . $order->accessToken,
                Resolve::get($c, Printers::class)->current(),
                Resolve::get($c, Invalidator::class),
            ));
        $hooks->addService(CheckoutService::class, static fn (Container $c): CheckoutService => new CheckoutService(
            Resolve::get($c, PDO::class),
            Resolve::get($c, CartRepository::class),
            Resolve::get($c, OrderRepository::class),
            Resolve::get($c, StockRepository::class),
            Resolve::get($c, VatRepository::class),
            Resolve::get($c, ShippingPricer::class),
            Resolve::get($c, PaymentGateway::class),
            Resolve::get($c, UrlGenerator::class),
            Resolve::get($c, LoggerInterface::class),
        ));
        // Port : barème de l'atelier, plus le devis de l'imprimeur pour ses tirages.
        $hooks->addService(ShippingPricer::class, static fn (Container $c): ShippingPricer => new ShippingPricer(
            Resolve::get($c, ShippingRepository::class),
            Resolve::get($c, Printers::class)->current(),
        ));
        $hooks->addService(Printers::class, static fn (Container $c): Printers
            => new Printers(new Contributions($c, PrintOnDemand::class)));
        // Suivi des envois de l'imprimeur : ses rappels et « Actualiser le suivi ».
        $hooks->addService(ShipmentRecorder::class, static fn (Container $c): ShipmentRecorder => new ShipmentRecorder(
            Resolve::get($c, FulfillmentRepository::class),
            Resolve::get($c, OrderRepository::class),
            Resolve::get($c, OrderMailer::class),
            Resolve::get($c, UrlGenerator::class),
            Resolve::get($c, ClockInterface::class),
            Resolve::get($c, LoggerInterface::class),
        ));
        $hooks->addService(TrackingRefresh::class, static fn (Container $c): TrackingRefresh => new TrackingRefresh(
            Resolve::get($c, FulfillmentRepository::class),
            Resolve::get($c, Printers::class),
            Resolve::get($c, ShipmentRecorder::class),
            Resolve::get($c, LoggerInterface::class),
        ));
        // Géocodage de la remise en main propre (Base Adresse Nationale, côté serveur).
        $hooks->addService(Geocoder::class, static fn (): Geocoder => new BanGeocoder());
        // Transporteurs branchés (revue du 2026-09-24). Colissimo d'abord ; son API
        // reste désactivée tant que le contrat et son mot de passe manquent.
        // Le module choisi en back-office (réglage shipping.carrier) passe en tête.
        $hooks->addService(CarrierRegistry::class, static fn (Container $c): CarrierRegistry => CarrierRegistry::preferring([
            new ColissimoCarrier(
                Resolve::get($c, Env::class)->getOptional('COLISSIMO_CONTRACT_NUMBER', '') ?? '',
                Resolve::get($c, Env::class)->getOptional('COLISSIMO_PASSWORD', '') ?? '',
            ),
        ], Resolve::get($c, SettingRepository::class)->json('shipping')['carrier'] ?? null));
        $hooks->addService(OrderMailer::class, static fn (Container $c): OrderMailer => new OrderMailer(
            Resolve::get($c, View::class),
            Resolve::get($c, EmailSender::class),
            Resolve::get($c, SiteContact::class)->email(),
            Resolve::get($c, SiteContact::class)->name(),
        ));
        // Factures PDF (revue du 2026-09-24).
        $hooks->addService(InvoiceDownload::class, static fn (Container $c): InvoiceDownload => new InvoiceDownload(
            new InvoiceRenderer(),
            Resolve::get($c, SettingRepository::class),
            Resolve::get($c, SiteContact::class)->name(),
            Resolve::get($c, SiteContact::class)->email(),
        ));
        $hooks->addService(CustomerLogin::class, static fn (Container $c): CustomerLogin => new CustomerLogin(
            Resolve::get($c, CustomerLoginRepository::class),
            Resolve::get($c, ClockInterface::class),
        ));
        $hooks->addService(CustomerSession::class, static fn (Container $c): CustomerSession => new CustomerSession(
            Resolve::get($c, SessionInterface::class),
            Resolve::get($c, Csrf::class),
        ));
        $hooks->addService(CustomerMailer::class, static fn (Container $c): CustomerMailer => new CustomerMailer(
            Resolve::get($c, View::class),
            Resolve::get($c, EmailSender::class),
            Resolve::get($c, SiteContact::class)->email(),
        ));
        $hooks->addService(MailingLists::class, static fn (Container $c): MailingLists
            => new MailingLists(new Contributions($c, MailingList::class)));
    }

    private static function site(Hooks $hooks): void
    {
        $hooks->addService(CartState::class, static fn (Container $c): CartState => new CartState(Resolve::get($c, CartRepository::class)));
        // Panier et vente des œuvres, branchés par l'extension « boutique ».
        $hooks->addService(CartContext::class, static fn (Container $c): CartContext => new CartContext(Resolve::get($c, CartState::class)));
        $hooks->addService(ShopSeller::class, static fn (Container $c): ShopSeller => new ShopSeller(
            Resolve::get($c, ProductRepository::class),
            Resolve::get($c, ProductAdminRepository::class),
            Resolve::get($c, UrlGenerator::class),
            Resolve::get($c, Printers::class),
        ));
        $hooks->addService(PrintQualityPanel::class, static fn (Container $c): PrintQualityPanel
            => new PrintQualityPanel(Resolve::get($c, SettingRepository::class)));
        $hooks->addService(SellerContact::class, static fn (Container $c): SellerContact
            => new SellerContact(Resolve::get($c, SettingRepository::class)));
    }

    private static function controllers(Hooks $hooks): void
    {
        $hooks->addService(CartController::class, static fn (Container $c): CartController => new CartController(
            Resolve::get($c, View::class),
            Resolve::get($c, Chrome::class),
            Resolve::get($c, CartRepository::class),
            Resolve::get($c, CookieFactory::class),
            Resolve::get($c, UrlGenerator::class),
        ));
        $hooks->addService(CheckoutController::class, static fn (Container $c): CheckoutController => new CheckoutController(
            Resolve::get($c, View::class),
            Resolve::get($c, Chrome::class),
            Resolve::get($c, CartRepository::class),
            Resolve::get($c, OrderRepository::class),
            Resolve::get($c, CheckoutService::class),
            Resolve::get($c, UrlGenerator::class),
            Resolve::get($c, LoggerInterface::class),
            Resolve::get($c, ShippingPricer::class),
            Resolve::get($c, Geocoder::class),
            Resolve::get($c, SettingRepository::class),
            Resolve::get($c, CarrierRegistry::class),
            Resolve::get($c, MailingLists::class),
            Resolve::get($c, ArtworkRepository::class),
        ));
        $hooks->addService(AccountController::class, static fn (Container $c): AccountController => new AccountController(
            Resolve::get($c, View::class),
            Resolve::get($c, Chrome::class),
            Resolve::get($c, CustomerSession::class),
            Resolve::get($c, CustomerLogin::class),
            Resolve::get($c, OrderRepository::class),
            Resolve::get($c, MailingLists::class),
            Resolve::get($c, CustomerMailer::class),
            Resolve::get($c, Throttle::class),
            Resolve::get($c, UrlGenerator::class),
            Resolve::get($c, LoggerInterface::class),
            Resolve::get($c, InvoiceDownload::class),
        ));
        $hooks->addService(
            StripeWebhookController::class,
            static fn (Container $c): StripeWebhookController => new StripeWebhookController(
                Resolve::get($c, PaymentGateway::class),
                Resolve::get($c, PaymentEventHandler::class),
                Resolve::get($c, LoggerInterface::class),
            )
        );
        $hooks->addService(OrderController::class, static fn (Container $c): OrderController
            => new OrderController(
                Resolve::get($c, AdminPages::class),
                Resolve::get($c, OrderAdminRepository::class),
                Resolve::get($c, OrderRepository::class),
                Resolve::get($c, OrderMailer::class),
                Resolve::get($c, UrlGenerator::class),
                Resolve::get($c, FulfillmentRepository::class),
                Resolve::get($c, Printers::class),
                Resolve::get($c, CarrierRegistry::class),
                Resolve::get($c, InvoiceDownload::class),
                Resolve::get($c, TrackingRefresh::class),
                new OrderRefund(
                    Resolve::get($c, PaymentGateway::class),
                    Resolve::get($c, PaymentEventHandler::class),
                    Resolve::get($c, LoggerInterface::class),
                ),
            ));
        $hooks->addService(ProductController::class, static fn (Container $c): ProductController
            => new ProductController(
                Resolve::get($c, AdminPages::class),
                Resolve::get($c, ProductAdminRepository::class),
                Resolve::get($c, Printers::class),
            ));
        $hooks->addService(BillingController::class, static fn (Container $c): BillingController => new BillingController(
            Resolve::get($c, AdminPages::class),
            Resolve::get($c, SettingsAdminRepository::class),
            Resolve::get($c, InvoiceDownload::class),
            Resolve::get($c, VatRepository::class),
        ));
        $hooks->addService(DeliveryController::class, static fn (Container $c): DeliveryController => new DeliveryController(
            Resolve::get($c, AdminPages::class),
            Resolve::get($c, SettingRepository::class),
            Resolve::get($c, SettingsAdminRepository::class),
            Resolve::get($c, Geocoder::class),
            Resolve::get($c, CarrierRegistry::class),
            new ShippingAdminRepository(Resolve::get($c, PDO::class)),
        ));
        $hooks->addService(PrintSettingsController::class, static fn (Container $c): PrintSettingsController => new PrintSettingsController(
            Resolve::get($c, AdminPages::class),
            Resolve::get($c, SettingRepository::class),
            Resolve::get($c, SettingsAdminRepository::class),
        ));
    }
}
