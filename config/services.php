<?php

/**
 * Cablage du conteneur.
 *
 * Ecrit a la main, sans reflexion ni auto-decouverte : ce fichier est la reponse
 * exhaustive a « qui depend de quoi ». Les tests fonctionnels le chargent tel
 * quel et ne remplacent que la session et le journal, pour que la chaine testee
 * soit la meme qu'en production.
 *
 * Le prefixe de chemin et le caractere securise viennent de la REQUETE, pas
 * seulement de la configuration : derriere Heimdall, ils peuvent etre determines
 * par X-Forwarded-Prefix et X-Forwarded-Proto (09-environnements §3.2 et §4).
 */

declare(strict_types=1);

use APress\Core\ClockInterface;
use APress\Core\Config;
use APress\Core\Container;
use APress\Core\CookieFactory;
use APress\Core\CoreMigrations;
use APress\Core\Extension\ExtensionManager;
use APress\Core\Extension\ExtensionStateStore;
use APress\Core\Extension\Hooks;
use APress\Core\Extension\Manifest;
use APress\Core\LogLevel;
use APress\Core\Migrator;
use APress\Core\Repository\PdoExtensionStateStore;
use APress\Core\Theme\TemplatePaths;
use APress\Core\Theme\ThemeRegistry;
use APress\Core\Csrf;
use APress\Core\Database;
use APress\Core\Env;
use APress\Core\ErrorResponder;
use APress\Core\FileLogger;
use APress\Core\Kernel;
use APress\Core\LoggerInterface;
use APress\Core\PhpSession;
use APress\Core\RandomInterface;
use APress\Core\Request;
use APress\Core\Router;
use APress\Core\SecureRandom;
use APress\Core\SessionInterface;
use APress\Core\SystemClock;
use APress\Core\Validator;
use App\Core\View;
use APress\Core\Admin\SessionPolicy;
use App\Http\Controller\Admin\AccountController;
use App\Http\Controller\Admin\AuthController;
use App\Http\Controller\Admin\PasswordController;
use App\Http\Controller\Admin\ArtworkController as AdminArtworkController;
use App\Http\Controller\Admin\CategoryController as AdminCategoryController;
use App\Http\Controller\Admin\DashboardController;
use App\Http\Controller\Admin\AppearanceController;
use App\Http\Controller\Admin\DeliveryController;
use App\Http\Controller\Admin\MenuController;
use App\Http\Controller\Admin\GenerationController;
use App\Http\Controller\Admin\HistoryController;
use App\Http\Controller\Admin\MapController;
use App\Http\Controller\Admin\PrintSettingsController;
use App\Http\Controller\Admin\LegacyController;
use App\Http\Controller\Admin\GalleryPageController;
use App\Http\Controller\Admin\GlobalController;
use App\Http\Controller\Admin\ContentBlockController;
use App\Repository\ContentBlockRepository;
use App\Domain\Editorial\SiteIdentity;
use App\Domain\Editorial\TermsPdf;
use App\Service\Mail\SiteContact;
use App\Service\View\FrontTheme;
use App\Domain\Editorial\Theme;
use App\Service\View\SiteIdentityProvider;
use App\Repository\Admin\ShippingAdminRepository;
use App\Service\Fulfillment\ShipmentRecorder;
use App\Service\Fulfillment\TrackingRefresh;
use APress\Core\Composition\BlockPlacement;
use App\Service\View\PlacedBlocks;
use App\Http\Controller\Admin\EcoIndexController;
use App\Http\Controller\Admin\TemplateController;
use App\Http\Controller\Admin\ExtensionController;
use App\Http\Controller\Admin\ThemeController;
use App\Http\Controller\Admin\NewsletterController as AdminNewsletterController;
use App\Http\Controller\Front\NewsletterController;
use App\Http\Controller\Front\AccountController as CustomerAccountController;
use App\Repository\CustomerLoginRepository;
use APress\Core\Repository\PasswordResetRepository;
use App\Service\Account\CustomerLogin;
use App\Service\Account\CustomerSession;
use App\Service\Mail\AccountMailer;
use App\Service\Analytics\MatomoConfig;
use App\Service\Invoice\InvoiceDownload;
use App\Service\Invoice\InvoiceRenderer;
use App\Http\Controller\Admin\BillingController;
use App\Http\Controller\Admin\HomeController as AdminHomeController;
use App\Http\Controller\Admin\LayoutController;
use APress\Core\Http\Controller\MediaController;
use App\Http\Controller\Admin\OrderController as AdminOrderController;
use App\Http\Controller\Admin\ProductController as AdminProductController;
use App\Http\Controller\Front\ArtworkController;
use App\Http\Controller\Front\CartController;
use App\Http\Controller\Front\CheckoutController;
use App\Http\Controller\Front\CategoryController;
use App\Http\Controller\Front\GalleryController;
use App\Http\Controller\Front\HomeController;
use App\Http\Controller\Front\StripeWebhookController;
use APress\Core\Http\Middleware\AuthGuard;
use APress\Core\Http\Middleware\CsrfGuard;
use APress\Core\Http\Middleware\Locale;
use APress\Core\Http\Middleware\RedirectMiddleware;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\StaticInvalidation;
use App\Repository\Admin\ArtworkAdminRepository;
use App\Repository\Admin\CategoryAdminRepository;
use App\Repository\Admin\DashboardRepository;
use APress\Core\Repository\MediaAdminRepository;
use App\Repository\Admin\OrderAdminRepository;
use App\Repository\Admin\ProductAdminRepository;
use App\Repository\Admin\SeriesAdminRepository;
use App\Repository\Admin\RevisionRepository;
use APress\Core\Repository\SettingsAdminRepository;
use App\Repository\ArtworkRepository;
use APress\Core\Repository\AuditLogRepository;
use App\Repository\CategoryRepository;
use APress\Core\Repository\MediaRepository;
use App\Repository\NewsletterRepository;
use App\Repository\ProductRepository;
use APress\Core\Repository\RateLimitRepository;
use App\Repository\SeriesRepository;
use APress\Core\Repository\SettingRepository;
use APress\Core\Repository\UserRepository;
use APress\Core\Auth\AdminSession;
use APress\Core\Auth\AuditTrail;
use APress\Core\Auth\Authenticator;
use APress\Core\Auth\BackupCodes;
use APress\Core\Auth\PasswordHasher;
use APress\Core\Auth\PasswordReset;
use APress\Core\Auth\Totp;
use APress\Core\Composition\BlockSanitizer;
use APress\Core\Content\HtmlSanitizer;
use App\Service\Content\PreviewToken;
use App\Service\Content\TranslationInput;
use App\Service\I18n\Translator;
use APress\Core\I18n\UrlGenerator;
use App\Http\Controller\Front\PrintAssetController;
use App\Http\Controller\Front\ProdigiWebhookController;
use App\Repository\FulfillmentRepository;
use App\Service\Fulfillment\FulfillmentService;
use App\Service\Fulfillment\PrintAssetStore;
use App\Service\Fulfillment\PrintAssetUrl;
use App\Service\Fulfillment\ProdigiClient;
use App\Service\Fulfillment\ProdigiClientInterface;
use App\Service\Fulfillment\ProdigiConfig;
use APress\Core\Media\CoverUpload;
use APress\Core\Media\ImageProcessor;
use APress\Core\Media\MediaStore;
use APress\Core\Media\UploadValidator;
use App\Repository\CartRepository;
use App\Repository\OrderRepository;
use App\Repository\ShippingRepository;
use App\Repository\StockRepository;
use App\Repository\StripeEventRepository;
use App\Repository\VatRepository;
use App\Repository\PersistedOrder;
use APress\Core\Mail\EmailSender;
use APress\Core\Mail\MailerFactory;
use APress\Core\Mail\SiteSender;
use App\Domain\Catalog\ThumbnailLayout;
use App\Repository\Admin\SiteMediaUsages;
use App\Service\Media\SiteMediaPanels;
use App\Service\Mail\OrderMailer;
use App\Service\Fulfillment\ReproductionShipping;
use App\Service\Payment\CheckoutService;
use App\Service\Payment\OrderRefund;
use App\Service\Payment\PaymentEventHandler;
use App\Service\Payment\ShippingPricer;
use App\Service\Payment\PaymentGateway;
use App\Service\Payment\StripeCheckoutGateway;
use App\Service\Payment\StripeConfig;
use APress\Core\Spam\FormTimestamp;
use APress\Core\Auth\RateLimiter;
use APress\Core\Spam\SpamGuard;
use APress\Core\Spam\SpamHeuristics;
use APress\Core\Auth\Throttle;
use App\Repository\ContactMessageRepository;
use App\Repository\PostRepository;
use App\Repository\PageRepository;
use APress\Core\Repository\RedirectRepository;
use App\Repository\Admin\PageAdminRepository;
use App\Service\Mail\ContactMailer;
use App\Http\Controller\Front\ContactController;
use App\Http\Controller\Front\BlogController;
use App\Http\Controller\Front\PageController;
use App\Http\Controller\Front\SitemapController;
use App\Http\Controller\Front\DocumentController;
use APress\Core\Media\DocumentStore;
use App\Http\Controller\Front\StateController;
use APress\Core\StaticSite\FileInvalidator;
use APress\Core\StaticSite\GenerationStore;
use APress\Core\StaticSite\Generator;
use APress\Core\StaticSite\Invalidator;
use APress\Core\StaticSite\PageAnalyzer;
use APress\Core\StaticSite\PageCatalog;
use APress\Core\StaticSite\StaticDirectory;
use App\Service\Seo\StructuredData;
use APress\Core\Seo\SlugHistory;
use App\Http\Controller\Admin\MessageController as AdminMessageController;
use App\Http\Controller\Admin\PageController as AdminPageController;
use App\Service\Content\BlockShelf;
use App\Service\Content\SiteBlocks;
use App\Service\Content\SiteSections;
use App\Service\Content\TemplateEditor;
use Stripe\StripeClient;
use App\Service\View\AdminChrome;
use App\Service\Newsletter\Newsletter;
use App\Service\Newsletter\UnsubscribeToken;
use App\Service\Shipping\BanGeocoder;
use App\Service\Shipping\CarrierRegistry;
use App\Service\Shipping\ColissimoCarrier;
use App\Service\Shipping\Geocoder;
use App\Service\Content\DuePublications;
use APress\Core\StaticSite\SettingsGenerationStore;
use App\Service\StaticSite\SitePageCatalog;
use App\Service\View\Chrome;
use App\Service\View\CtaLinker;
use App\Service\View\MenuRenderer;
use APress\Core\Composition\BlockRegistry;
use APress\Core\Composition\CompositionSanitizer;
use APress\Core\Composition\SectionRegistry;
use APress\Core\Composition\TemplateApplication;
use APress\Core\Composition\TemplateRepository;
use App\Service\Content\PageComposer;
use App\Service\Content\PageSlugs;
use App\Service\View\ContactFormView;
use App\Service\View\HomeBlocks;
use App\Service\View\PageView;
use APress\Core\Repository\PdoTemplateRepository;

return static function (Config $config, Request $request, string $rootPath, ?Env $env = null): Container {
    // La connexion se construit depuis l'environnement, comme le reste. Le
    // parametre permet aux tests de fournir le leur sans toucher au fichier.
    $env ??= Env::load($rootPath . '/.env', array_filter(getenv(), 'is_string'));

    // Resolution AU DEMARRAGE de la configuration Stripe (06-securite §7) :
    // STRIPE_ENV choisit la paire de cles (test | prod), et l'invariant est
    // verifie ici, avant qu'une seule requete ne soit servie — une cle live
    // activee hors production, ou une cle incoherente avec le mode, arrete tout.
    $stripeConfig = StripeConfig::resolve(
        $env->getOptional('STRIPE_ENV', StripeConfig::MODE_TEST) ?? StripeConfig::MODE_TEST,
        $config->env,
        [
            'testKey' => $env->getOptional('STRIPE_TEST_SECRET_KEY', '') ?? '',
            'testWebhook' => $env->getOptional('STRIPE_TEST_WEBHOOK_SECRET', '') ?? '',
            'liveKey' => $env->getOptional('STRIPE_LIVE_SECRET_KEY', '') ?? '',
            'liveWebhook' => $env->getOptional('STRIPE_LIVE_WEBHOOK_SECRET', '') ?? '',
        ],
    );

    // Meme logique pour Prodigi : PRODIGI_ENV choisit la cle (sandbox | live),
    // et le live est refuse hors production (impressions reellement facturees).
    $prodigiConfig = ProdigiConfig::resolve(
        $env->getOptional('PRODIGI_ENV', ProdigiConfig::MODE_SANDBOX) ?? ProdigiConfig::MODE_SANDBOX,
        $config->env,
        [
            'sandboxKey' => $env->getOptional('PRODIGI_SANDBOX_API_KEY', '') ?? '',
            'liveKey' => $env->getOptional('PRODIGI_LIVE_API_KEY', '') ?? '',
        ],
    );

    // Forfait de secours du port des reproductions (par copie, en centimes) :
    // il prend le relais dès que le devis Prodigi est indisponible (affichage,
    // non configuré, panne, devise inattendue). Défaut 790 = 7,90 €.
    $prodigiFallbackShippingCents = max(0, (int) ($env->getOptional('PRODIGI_FALLBACK_SHIPPING_CENTS', '790') ?? '790'));

    // Matomo auto-hébergé (revue du 2026-09-24) : null tant que MATOMO_URL et
    // MATOMO_SITE_ID ne sont pas fournis — aucune origine tierce dans la CSP.
    $matomo = MatomoConfig::fromEnv($env->getOptional('MATOMO_URL'), $env->getOptional('MATOMO_SITE_ID'));

    $container = new Container();

    $container->instance(Config::class, $config);
    $container->instance(Request::class, $request);

    $container->set(ClockInterface::class, static fn (): ClockInterface => new SystemClock());
    $container->set(RandomInterface::class, static fn (): RandomInterface => new SecureRandom());

    $container->set(LoggerInterface::class, static fn (Container $c): LoggerInterface => new FileLogger(
        $rootPath . '/storage/logs',
        $c->get(ClockInterface::class),
        $c->get(RandomInterface::class),
    ));

    // --- Extensions A-Press (lot 2) ------------------------------------------
    //
    // Dossier extensions/ à la racine, hors webroot. APP_EXTENSIONS_DIR ne sert
    // qu'aux tests, qui pointent sur leurs extensions de démonstration.
    $container->set(ExtensionStateStore::class, static fn (Container $c): ExtensionStateStore
        => new PdoExtensionStateStore($c->get(PDO::class)));

    $container->set(ExtensionManager::class, static fn (Container $c): ExtensionManager => new ExtensionManager(
        $env->getOptional('APP_EXTENSIONS_DIR', $rootPath . '/extensions') ?? $rootPath . '/extensions',
        $c->get(ExtensionStateStore::class),
        static function (Manifest $manifest) use ($c): void {
            (new Migrator(
                $c->get(PDO::class),
                $manifest->migrationsDirectory(),
                $c->get(ClockInterface::class),
                $manifest->name,
            ))->migrate();
        },
        CoreMigrations::VERSION,
        $c->get(ClockInterface::class),
        $c->get(LoggerInterface::class),
    ));

    // Démarrage des extensions actives : leurs routes rejoignent la table, leurs
    // services le conteneur. Un service d'extension ne remplace jamais un
    // service du site : la collision est journalisée et l'entrée ignorée.
    $container->set(Hooks::class, static function (Container $c): Hooks {
        $hooks = new Hooks();
        $c->get(ExtensionManager::class)->boot($hooks);

        foreach ($hooks->services() as $id => $factory) {
            if ($c->has($id)) {
                $c->get(LoggerInterface::class)->log(LogLevel::Error, 'Service d\'extension ignoré : identifiant déjà pris.', ['service' => $id]);
                continue;
            }
            $c->set($id, $factory);
        }

        return $hooks;
    });

    $container->set(Router::class, static function (Container $c) use ($rootPath): Router {
        /** @var list<APress\Core\Route> $routes */
        $routes = require $rootPath . '/config/routes.php';

        // Les pages libres (/fr/{slug}) acceptent tout segment : elles passent
        // après les routes du site ET celles des extensions (/fr/panier…).
        $libres = array_filter($routes, static fn (APress\Core\Route $r): bool => $r->name === 'page.show');

        return new Router([
            ...array_diff_key($routes, $libres),
            ...$c->get(Hooks::class)->routes(),
            ...array_values($libres),
        ]);
    });

    $container->set(UrlGenerator::class, static fn (Container $c): UrlGenerator => new UrlGenerator(
        $c->get(Router::class),
        $config,
        $request->basePath,
        $rootPath . '/public',
    ));

    // Traduction de l'interface : catalogues chargés une fois, comportement
    // strict hors production (une clé manquante lève ; en prod elle retombe sur
    // la clé et se journalise, cf. Translator).
    $container->set(Translator::class, static fn (Container $c): Translator => new Translator(
        [
            'fr' => require $rootPath . '/resources/lang/fr.php',
            'en' => require $rootPath . '/resources/lang/en.php',
        ],
        !$config->isProduction(),
        $c->get(LoggerInterface::class),
    ));

    // Thème de repli du site public : APP_THEME, sinon le premier thème complet.
    $themeDeRepli = FrontTheme::base($rootPath . '/themes/front', $env->getOptional('APP_THEME'));
    $container->set(FrontTheme::class, static fn (Container $c): FrontTheme => new FrontTheme(
        $c->get(SettingRepository::class),
        $c->get(ThemeRegistry::class),
        $themeDeRepli,
    ));

    $container->set(View::class, static function (Container $c) use ($rootPath, $themeDeRepli): View {
        // Gabarits en couches (A-Press, lot 4) : extensions actives, site, puis
        // thème livré avec le site. Ce dernier reste TOUJOURS en repli : un
        // thème disparu, incompatible ou partiel ne casse aucune page.
        // Le thème choisi passe devant, pour les seuls gabarits publics.
        $view = new View(
            new TemplatePaths([
                ...$c->get(Hooks::class)->templateDirectories(),
                $rootPath . '/templates',
                $rootPath . '/themes/front/' . $themeDeRepli . '/templates',
                // Cadre WordPress du back-office (admin/cadre), porté par le cœur.
                $rootPath . '/vendor/a-press/core/templates',
            ]),
            $c->get(UrlGenerator::class),
            $c->get(Translator::class),
            static fn (): ?string => $c->get(FrontTheme::class)->templatesDirectory(),
        );
        // Identité du site (Paramètres › Global), commune à tous les gabarits.
        $view->share('site', static fn (): SiteIdentity => $c->get(SiteIdentityProvider::class)->get());
        $view->share('termsPdf', static fn (): TermsPdf => TermsPdf::fromStored($c->get(SettingRepository::class)->json(TermsPdf::SETTING)));
        // Vignettes nettes (2026-09-30) : le facteur de zoom entre dans le choix des fichiers.
        // Boutique active (extension A-Press, lot 3) : sans elle, aucun lien
        // vers le panier ou l'espace client, aucun formulaire d'achat.
        $view->share('blockTypes', static fn (): BlockRegistry => $c->get(BlockRegistry::class));
        $view->share('homeBlocks', static fn (): HomeBlocks => $c->get(HomeBlocks::class));
        $view->share('boutique', static fn (): bool => $c->get(Hooks::class)->isBooted('boutique'));
        $view->share('vignetteZoom', static fn (): int => Theme::zoom($c->get(SettingRepository::class)->json(Theme::IMAGES_SETTING)['zoom'] ?? null));

        return $view;
    });
    $container->set(SiteIdentityProvider::class, static fn (Container $c): SiteIdentityProvider => new SiteIdentityProvider(
        $c->get(SettingRepository::class),
    ));

    $container->set(CookieFactory::class, static fn (Container $c): CookieFactory => new CookieFactory(
        $request->basePath,
        $request->secure,
        $c->get(ClockInterface::class),
    ));

    // La session demarre PARESSEUSEMENT, au premier acces reel : une lecture
    // anonyme ne pose aucun cookie et reste mettable en cache.
    $container->set(SessionInterface::class, static fn (): SessionInterface => new PhpSession(
        $request->basePath,
        $request->secure,
        $rootPath . '/storage/sessions',
    ));

    $container->set(Csrf::class, static fn (Container $c): Csrf => new Csrf(
        $c->get(SessionInterface::class),
        $c->get(RandomInterface::class),
    ));

    $container->set(ErrorResponder::class, static fn (Container $c): ErrorResponder => new ErrorResponder(
        $c->get(View::class),
        $config,
        $c->get(LoggerInterface::class),
    ));

    // --- Base de donnees et depots ----------------------------------------

    // Une seule connexion par requete : le conteneur memorise ses services.
    $container->set(PDO::class, static fn (): PDO => Database::fromEnv($env)->connect());

    $container->set(
        CategoryRepository::class,
        static fn (Container $c): CategoryRepository => new CategoryRepository($c->get(PDO::class)),
    );
    $container->set(
        SeriesRepository::class,
        static fn (Container $c): SeriesRepository => new SeriesRepository($c->get(PDO::class)),
    );
    $container->set(
        ArtworkRepository::class,
        static fn (Container $c): ArtworkRepository => new ArtworkRepository(
            $c->get(PDO::class),
            $c->get(ClockInterface::class),
        ),
    );
    $container->set(
        MediaRepository::class,
        static fn (Container $c): MediaRepository => new MediaRepository($c->get(PDO::class)),
    );
    $container->set(
        SettingRepository::class,
        static fn (Container $c): SettingRepository => new SettingRepository($c->get(PDO::class)),
    );
    $container->set(
        UserRepository::class,
        static fn (Container $c): UserRepository => new UserRepository($c->get(PDO::class)),
    );
    $container->set(
        AuditLogRepository::class,
        static fn (Container $c): AuditLogRepository => new AuditLogRepository($c->get(PDO::class)),
    );
    $container->set(
        RateLimitRepository::class,
        static fn (Container $c): RateLimitRepository => new RateLimitRepository($c->get(PDO::class)),
    );
    $container->set(
        DashboardRepository::class,
        static fn (Container $c): DashboardRepository => new DashboardRepository($c->get(PDO::class)),
    );
    $container->set(
        MediaAdminRepository::class,
        static fn (Container $c): MediaAdminRepository => new MediaAdminRepository($c->get(PDO::class)),
    );
    $container->set(
        CategoryAdminRepository::class,
        static fn (Container $c): CategoryAdminRepository => new CategoryAdminRepository($c->get(PDO::class)),
    );
    $container->set(
        SeriesAdminRepository::class,
        static fn (Container $c): SeriesAdminRepository => new SeriesAdminRepository($c->get(PDO::class)),
    );
    $container->set(
        ArtworkAdminRepository::class,
        static fn (Container $c): ArtworkAdminRepository => new ArtworkAdminRepository($c->get(PDO::class)),
    );

    // --- Contenu riche ------------------------------------------------------
    //
    // L'assainissement a lieu A L'ECRITURE (06-securite §2) : TranslationInput
    // le fait pour tous les champs HTML des formulaires, une fois, plutot que
    // dans chaque controleur — ou l'oubli serait invisible.

    $container->set(HtmlSanitizer::class, static fn (): HtmlSanitizer => new HtmlSanitizer());
    $container->set(PreviewToken::class, static fn (Container $c): PreviewToken => new PreviewToken(
        $config->securityPepper,
        $c->get(ClockInterface::class),
    ));
    $container->set(
        TranslationInput::class,
        static fn (Container $c): TranslationInput => new TranslationInput($c->get(HtmlSanitizer::class)),
    );
    $container->set(BlockRegistry::class, static fn (Container $c): BlockRegistry => SiteBlocks::registry(
        $c->get(Hooks::class),
        $c->get(LoggerInterface::class),
    ));
    $container->set(BlockSanitizer::class, static fn (Container $c): BlockSanitizer => new BlockSanitizer(
        $c->get(HtmlSanitizer::class),
        $c->get(RandomInterface::class),
        $c->get(BlockRegistry::class),
    ));

    // --- Televersement d'images --------------------------------------------
    //
    // Les deux chemins sont donnes ICI et nulle part ailleurs : storage/uploads
    // est hors webroot, public/media ne recoit que des derives re-engendres
    // (06-securite §5.6). Aucun controleur ne construit de chemin de fichier.

    $container->set(UploadValidator::class, static fn (): UploadValidator => new UploadValidator());
    $container->set(ImageProcessor::class, static fn (): ImageProcessor => new ImageProcessor());

    // Documents PDF des pages (retour client du 2026-09-29), hors du webroot.
    $container->set(DocumentStore::class, static fn (Container $c): DocumentStore => new DocumentStore(
        $rootPath . '/storage',
        $c->get(RandomInterface::class),
    ));
    $container->set(DocumentController::class, static fn (Container $c): DocumentController => new DocumentController(
        $c->get(PageRepository::class),
        $c->get(DocumentStore::class),
    ));

    $container->set(MediaStore::class, static fn (Container $c): MediaStore => new MediaStore(
        $c->get(UploadValidator::class),
        $c->get(ImageProcessor::class),
        $c->get(MediaAdminRepository::class),
        $c->get(RandomInterface::class),
        $c->get(ClockInterface::class),
        $rootPath . '/storage/uploads',
        $rootPath . '/public/media',
        // Vignettes nettes (2026-09-30) : largeurs exactes des grilles, au zoom d'Apparence.
        static fn (int $largeur, int $hauteur): array => ThumbnailLayout::pixelWidths(
            $largeur,
            $hauteur,
            Theme::zoom($c->get(SettingRepository::class)->json(Theme::IMAGES_SETTING)['zoom'] ?? null),
        ),
    ));
    $container->set(SiteMediaUsages::class, static fn (Container $c): SiteMediaUsages => new SiteMediaUsages(
        $c->get(PDO::class),
        $c->get(BlockRegistry::class),
    ));
    $container->set(SiteMediaPanels::class, static fn (Container $c): SiteMediaPanels => new SiteMediaPanels(
        $c->get(SettingRepository::class),
        $c->get(PageAdminRepository::class),
    ));

    // Resout la couverture d'une entite : fichier joint enregistre dans la
    // mediatheque, sinon identifiant saisi a la main (04-back-office §7).
    $container->set(CoverUpload::class, static fn (Container $c): CoverUpload => new CoverUpload(
        $c->get(MediaStore::class),
    ));

    // Fichier d'impression haute definition par oeuvre (Prodigi) : range hors
    // webroot, SANS re-encodage (source artiste de confiance, pleine resolution).
    $container->set(PrintAssetStore::class, static fn (Container $c): PrintAssetStore => new PrintAssetStore(
        $c->get(RandomInterface::class),
        $rootPath . '/storage/print',
    ));

    // Lectures/écritures du fulfillment Prodigi + jeton d'accès au fichier
    // d'impression (poivre applicatif, domaine dédié).
    $container->set(FulfillmentRepository::class, static fn (Container $c): FulfillmentRepository
        => new FulfillmentRepository($c->get(PDO::class)));
    $container->set(PrintAssetUrl::class, static fn (): PrintAssetUrl => new PrintAssetUrl($config->securityPepper));
    $container->set(PrintAssetController::class, static fn (Container $c): PrintAssetController => new PrintAssetController(
        $c->get(PrintAssetUrl::class),
        $c->get(FulfillmentRepository::class),
        $c->get(PrintAssetStore::class),
    ));

    // Client Prodigi (config resolue au demarrage) et service de soumission.
    $container->instance(ProdigiConfig::class, $prodigiConfig);
    $container->set(
        ProdigiClientInterface::class,
        static fn (Container $c): ProdigiClientInterface => new ProdigiClient($c->get(ProdigiConfig::class)),
    );
    // Secret du callback Prodigi, derive du poivre (aucune variable en plus) :
    // il vit dans l'URL de rappel et authentifie POST /webhooks/prodigi/{secret}.
    $prodigiCallbackSecret = substr(hash_hmac('sha256', 'prodigi-callback', $config->securityPepper), 0, 32);

    $container->set(FulfillmentService::class, static fn (Container $c): FulfillmentService => new FulfillmentService(
        $c->get(ProdigiClientInterface::class),
        $c->get(ProdigiConfig::class),
        $c->get(FulfillmentRepository::class),
        $c->get(PrintAssetUrl::class),
        $c->get(UrlGenerator::class),
        $c->get(LoggerInterface::class),
        $prodigiCallbackSecret,
    ));

    // Port des reproductions (devis Prodigi, forfait de secours) et combinaison
    // avec le barème atelier des originaux pour les paniers mixtes.
    $container->set(ReproductionShipping::class, static fn (Container $c): ReproductionShipping
        => new ReproductionShipping(
            $c->get(ProdigiClientInterface::class),
            $c->get(ProdigiConfig::class),
            $c->get(FulfillmentRepository::class),
            $c->get(LoggerInterface::class),
            $prodigiFallbackShippingCents,
        ));
    $container->set(ShippingPricer::class, static fn (Container $c): ShippingPricer => new ShippingPricer(
        $c->get(ShippingRepository::class),
        $c->get(ReproductionShipping::class),
    ));

    $container->set(ProdigiWebhookController::class, static fn (Container $c): ProdigiWebhookController
        => new ProdigiWebhookController(
            $prodigiCallbackSecret,
            $c->get(FulfillmentRepository::class),
            $c->get(ShipmentRecorder::class),
            $c->get(LoggerInterface::class),
        ));

    // Suivi des envois de l'imprimeur : webhook et « Actualiser le suivi ».
    $container->set(ShipmentRecorder::class, static fn (Container $c): ShipmentRecorder => new ShipmentRecorder(
        $c->get(FulfillmentRepository::class),
        $c->get(OrderRepository::class),
        $c->get(OrderMailer::class),
        $c->get(UrlGenerator::class),
        $c->get(ClockInterface::class),
        $c->get(LoggerInterface::class),
    ));
    $container->set(TrackingRefresh::class, static fn (Container $c): TrackingRefresh => new TrackingRefresh(
        $c->get(FulfillmentRepository::class),
        $c->get(ProdigiClientInterface::class),
        $c->get(ShipmentRecorder::class),
        $c->get(LoggerInterface::class),
    ));

    // --- Authentification --------------------------------------------------
    //
    // Le poivre de .env sert a TROIS usages distincts, chacun avec son propre
    // prefixe de domaine : empreinte de session, empreinte d'IP, empreinte des
    // codes de secours. Le prefixe evite qu'une valeur calculee pour l'un ne
    // soit valable pour l'autre.

    $container->set(Validator::class, static fn (): Validator => new Validator());
    $container->set(PasswordHasher::class, static fn (): PasswordHasher => new PasswordHasher());
    $container->set(Totp::class, static fn (): Totp => new Totp());

    $container->set(
        SessionPolicy::class,
        static fn (): SessionPolicy => new SessionPolicy($config->securityPepper),
    );
    $container->set(
        BackupCodes::class,
        static fn (): BackupCodes => new BackupCodes($config->securityPepper),
    );

    $container->set(AuditTrail::class, static fn (Container $c): AuditTrail => new AuditTrail(
        $c->get(AuditLogRepository::class),
        $c->get(ClockInterface::class),
        $config->securityPepper,
    ));

    $container->set(RateLimiter::class, static fn (Container $c): RateLimiter => new RateLimiter(
        $c->get(RateLimitRepository::class),
        $c->get(ClockInterface::class),
        $config->securityPepper,
    ));

    // La limitation de debit du SpamGuard s'appuie sur le compteur reel.
    $container->set(Throttle::class, static fn (Container $c): Throttle => $c->get(RateLimiter::class));

    $container->set(FormTimestamp::class, static fn (Container $c): FormTimestamp => new FormTimestamp(
        $config->securityPepper,
        $c->get(ClockInterface::class),
    ));

    $container->set(SpamHeuristics::class, static fn (): SpamHeuristics => new SpamHeuristics());

    $container->set(SpamGuard::class, static fn (Container $c): SpamGuard => new SpamGuard(
        $c->get(FormTimestamp::class),
        $c->get(Throttle::class),
        $c->get(SpamHeuristics::class),
    ));

    $container->set(
        ContactMessageRepository::class,
        static fn (Container $c): ContactMessageRepository => new ContactMessageRepository($c->get(PDO::class)),
    );

    $container->set(
        PostRepository::class,
        static fn (Container $c): PostRepository => new PostRepository($c->get(PDO::class)),
    );


    $container->set(
        PageRepository::class,
        static fn (Container $c): PageRepository => new PageRepository(
            $c->get(PDO::class),
            $c->get(ClockInterface::class),
        ),
    );

    $container->set(
        RedirectRepository::class,
        static fn (Container $c): RedirectRepository => new RedirectRepository($c->get(PDO::class)),
    );

    $container->set(
        PageAdminRepository::class,
        static fn (Container $c): PageAdminRepository => new PageAdminRepository(
            $c->get(PDO::class),
            $c->get(RevisionRepository::class),
            static fn (): ?int => $c->get(AdminSession::class)->currentUser()?->id,
        ),
    );

    $container->set(AdminSession::class, static fn (Container $c): AdminSession => new AdminSession(
        $c->get(SessionInterface::class),
        $c->get(UserRepository::class),
        $c->get(SessionPolicy::class),
        $c->get(ClockInterface::class),
        $c->get(Csrf::class),
    ));

    $container->set(Authenticator::class, static fn (Container $c): Authenticator => new Authenticator(
        $c->get(UserRepository::class),
        $c->get(PasswordHasher::class),
        $c->get(AuditTrail::class),
        $c->get(ClockInterface::class),
    ));

    // --- Presentation ------------------------------------------------------

    $container->set(Chrome::class, static fn (Container $c): Chrome => new Chrome(
        $c->get(CategoryRepository::class),
        $config,
        $c->get(ClockInterface::class),
        $c->get(Csrf::class),
        $c->get(CartRepository::class),
        $c->get(PostRepository::class),
        $c->get(SettingRepository::class),
        new MenuRenderer($c->get(UrlGenerator::class), $c->get(Translator::class)),
        $c->get(PlacedBlocks::class),
        $c->get(PageRepository::class),
        $matomo,
    ));

    // Blocs génériques placés dans l'accueil et les templates (retours du 2026-09-25).
    $container->set(PlacedBlocks::class, static fn (Container $c): PlacedBlocks => new PlacedBlocks(
        $c->get(ContentBlockRepository::class),
        $c->get(MediaRepository::class),
        $c->get(BlockRegistry::class),
    ));
    $container->set(BlockPlacement::class, static fn (Container $c): BlockPlacement => new BlockPlacement(
        $c->get(ContentBlockRepository::class),
        $c->get(BlockSanitizer::class),
        $c->get(ClockInterface::class),
        $c->get(BlockRegistry::class),
    ));

    $container->set(AdminChrome::class, static fn (Container $c): AdminChrome => new AdminChrome(
        $c->get(View::class),
        $config,
        $c->get(Csrf::class),
        $c->get(AdminSession::class),
        $c->get(AuditTrail::class),
        $c->get(ClockInterface::class),
        $c->get(GenerationStore::class),
        static function () use ($c): array {
            $router = $c->get(Router::class);
            $items = [];
            foreach ($c->get(Hooks::class)->adminMenu() as $item) {
                try {
                    $items[] = [
                        'chemin' => $router->findByName($item->routeName, null)->path,
                        'libelle' => $item->label,
                        'groupe' => $item->group,
                    ];
                } catch (APress\Core\Exception\RouteNotDeclared) {
                    // Entrée vers une route que l'extension n'a pas déclarée : ignorée.
                }
            }

            return $items;
        },
    ));

    // --- Paiement ---------------------------------------------------------
    //
    // 06-securite §7 : les cles vivent dans .env, et un controle au demarrage
    // interdit une cle de test en production comme une cle de production hors
    // production.

    $container->set(PaymentGateway::class, static fn (Container $c): PaymentGateway => new StripeCheckoutGateway(
        // Clés déjà résolues et validées au démarrage (voir StripeConfig). Sans
        // clé, on ne bascule PAS silencieusement sur un double : le site
        // annoncerait des paiements qui n'existent pas. La passerelle de test
        // n'est câblée que par les tests, explicitement. La clé reste une chaîne :
        // la passerelle ne construit son StripeClient qu'au premier paiement.
        $stripeConfig->secretKey,
        $stripeConfig->webhookSecret,
    ));

    $container->set(StripeEventRepository::class, static fn (Container $c): StripeEventRepository
        => new StripeEventRepository($c->get(PDO::class)));

    $container->set(StockRepository::class, static fn (Container $c): StockRepository
        => new StockRepository($c->get(PDO::class)));

    $container->set(OrderRepository::class, static fn (Container $c): OrderRepository
        => new OrderRepository($c->get(PDO::class)));

    $container->set(CartRepository::class, static fn (Container $c): CartRepository
        => new CartRepository($c->get(PDO::class)));

    $container->set(ProductRepository::class, static fn (Container $c): ProductRepository
        => new ProductRepository($c->get(PDO::class)));

    $container->set(VatRepository::class, static fn (Container $c): VatRepository
        => new VatRepository($c->get(PDO::class)));

    $container->set(ShippingRepository::class, static fn (Container $c): ShippingRepository
        => new ShippingRepository($c->get(PDO::class)));

    // Courrier sortant, par le client SMTP du cœur (variables MAIL_*).
    $container->set(EmailSender::class, static fn (Container $c): EmailSender => new SiteSender(
        MailerFactory::forSite(
            $env,
            $c->get(SiteContact::class)->senderAddress(),
            $c->get(ClockInterface::class),
            $c->get(RandomInterface::class),
        ),
        $c->get(SiteContact::class)->senderAddress(),
        $c->get(SiteContact::class)->senderName(),
    ));

    $container->set(SiteContact::class, static fn (Container $c): SiteContact => new SiteContact(
        $env,
        $c->get(SettingRepository::class),
        $c->get(SiteIdentityProvider::class),
    ));

    $container->set(OrderMailer::class, static fn (Container $c): OrderMailer => new OrderMailer(
        $c->get(View::class),
        $c->get(EmailSender::class),
        $c->get(SiteContact::class)->email(),
        $c->get(SiteContact::class)->name(),
    ));

    $container->set(ContactMailer::class, static fn (Container $c): ContactMailer => new ContactMailer(
        $c->get(View::class),
        $c->get(EmailSender::class),
        $c->get(SiteContact::class)->email(),
        $c->get(SiteContact::class)->name(),
    ));

    $container->set(PaymentEventHandler::class, static fn (Container $c): PaymentEventHandler
        => new PaymentEventHandler(
            $c->get(PDO::class),
            $c->get(StripeEventRepository::class),
            $c->get(OrderRepository::class),
            $c->get(StockRepository::class),
            $c->get(LoggerInterface::class),
            $c->get(OrderMailer::class),
            // Lien de consultation signe (03-boutique §7) : reference + jeton,
            // construits cote serveur a partir de la commande.
            static fn (PersistedOrder $order): string => $c->get(UrlGenerator::class)->absolute(
                'checkout.confirmation',
                ['locale' => $order->locale->value, 'reference' => $order->reference],
            ) . '?t=' . $order->accessToken,
            $c->get(FulfillmentService::class),
            $c->get(Invalidator::class),
        ));

    $container->set(CheckoutService::class, static fn (Container $c): CheckoutService => new CheckoutService(
        $c->get(PDO::class),
        $c->get(CartRepository::class),
        $c->get(OrderRepository::class),
        $c->get(StockRepository::class),
        $c->get(VatRepository::class),
        $c->get(ShippingPricer::class),
        $c->get(PaymentGateway::class),
        $c->get(UrlGenerator::class),
        $c->get(LoggerInterface::class),
    ));

    // --- Controleurs ------------------------------------------------------

    $container->set(HomeController::class, static fn (Container $c): HomeController => new HomeController(
        $c->get(PageRepository::class),
        $c->get(PageView::class),
        $c->get(HomeBlocks::class),
        $c->get(Chrome::class),
        $c->get(UrlGenerator::class),
        $c->get(StructuredData::class),
    ));
    // Modules de l'accueil, blocs du site (spec 12, lot T5).
    $container->set(HomeBlocks::class, static fn (Container $c): HomeBlocks => new HomeBlocks(
        $c->get(SettingRepository::class),
        $c->get(CategoryRepository::class),
        $c->get(ArtworkRepository::class),
        $c->get(MediaRepository::class),
        $c->get(PostRepository::class),
        $c->get(ClockInterface::class),
        $c->get(UrlGenerator::class),
        $c->get(CtaLinker::class),
        $c->get(Translator::class),
    ));

    $container->set(CtaLinker::class, static fn (Container $c): CtaLinker => new CtaLinker(
        $c->get(UrlGenerator::class),
    ));

    $container->set(GalleryController::class, static fn (Container $c): GalleryController => new GalleryController(
        $c->get(View::class),
        $c->get(Chrome::class),
        $c->get(ArtworkRepository::class),
        $c->get(MediaRepository::class),
        $c->get(UrlGenerator::class),
        $c->get(StructuredData::class),
        $c->get(SettingRepository::class),
    ));

    $container->set(CategoryController::class, static fn (Container $c): CategoryController => new CategoryController(
        $c->get(View::class),
        $c->get(Chrome::class),
        $c->get(CategoryRepository::class),
        $c->get(SeriesRepository::class),
        $c->get(ArtworkRepository::class),
        $c->get(MediaRepository::class),
        $c->get(UrlGenerator::class),
        $c->get(StructuredData::class),
    ));

    $container->set(ArtworkController::class, static fn (Container $c): ArtworkController => new ArtworkController(
        $c->get(View::class),
        $c->get(Chrome::class),
        $c->get(ArtworkRepository::class),
        $c->get(CategoryRepository::class),
        $c->get(MediaRepository::class),
        $c->get(UrlGenerator::class),
        $c->get(PreviewToken::class),
        $c->get(ProductRepository::class),
        $c->get(StructuredData::class),
        $c->get(Hooks::class)->isBooted('boutique'),
    ));

    // --- Controleurs d'administration --------------------------------------

    $container->set(AuthController::class, static fn (Container $c): AuthController => new AuthController(
        $c->get(AdminChrome::class),
        $c->get(AdminSession::class),
        $c->get(Authenticator::class),
        $c->get(UserRepository::class),
        $c->get(Validator::class),
        $c->get(RateLimiter::class),
        $c->get(Totp::class),
        $c->get(BackupCodes::class),
    ));

    $container->set(PasswordController::class, static fn (Container $c): PasswordController => new PasswordController(
        $c->get(AdminChrome::class),
        $c->get(AdminSession::class),
        $c->get(UserRepository::class),
        $c->get(PasswordHasher::class),
        $c->get(Authenticator::class),
        $c->get(PasswordReset::class),
        $c->get(AccountMailer::class),
        $c->get(RateLimiter::class),
        $c->get(Validator::class),
        $c->get(UrlGenerator::class),
        $c->get(LoggerInterface::class),
    ));

    $container->set(AccountController::class, static fn (Container $c): AccountController => new AccountController(
        $c->get(AdminChrome::class),
        $c->get(AdminSession::class),
        $c->get(UserRepository::class),
        $c->get(Totp::class),
        $c->get(BackupCodes::class),
        $c->get(RandomInterface::class),
        $config,
    ));

    $container->set(
        AdminArtworkController::class,
        static fn (Container $c): AdminArtworkController => new AdminArtworkController(
            $c->get(AdminChrome::class),
            $c->get(ArtworkAdminRepository::class),
            $c->get(CategoryAdminRepository::class),
            $c->get(SeriesAdminRepository::class),
            $c->get(TranslationInput::class),
            $c->get(PreviewToken::class),
            $c->get(UrlGenerator::class),
            $c->get(SlugHistory::class),
            $c->get(CoverUpload::class),
            $c->get(SettingRepository::class),
            $c->get(SettingsAdminRepository::class),
            $c->get(ProductAdminRepository::class),
        ),
    );

    $container->set(
        AdminCategoryController::class,
        static fn (Container $c): AdminCategoryController => new AdminCategoryController(
            $c->get(AdminChrome::class),
            $c->get(CategoryAdminRepository::class),
            $c->get(SeriesAdminRepository::class),
            $c->get(TranslationInput::class),
            $c->get(SlugHistory::class),
            $c->get(CoverUpload::class),
        ),
    );


    $container->set(
        AdminMessageController::class,
        static fn (Container $c): AdminMessageController => new AdminMessageController(
            $c->get(AdminChrome::class),
            $c->get(ContactMessageRepository::class),
            $c->get(ArtworkRepository::class),
        ),
    );

    $container->set(
        AdminPageController::class,
        static fn (Container $c): AdminPageController => new AdminPageController(
            $c->get(AdminChrome::class),
            $c->get(PageAdminRepository::class),
            $c->get(TranslationInput::class),
            $c->get(CoverUpload::class),
            $c->get(DocumentStore::class),
            $c->get(PageComposer::class),
            $c->get(PageSlugs::class),
            $c->get(SlugHistory::class),
            $c->get(SectionRegistry::class),
            $c->get(BlockShelf::class),
            $c->get(SettingRepository::class),
            $c->get(SettingsAdminRepository::class),
        ),
    );

    // Historique des versions (demande du 2026-09-30) : réglages et blocs réutilisables.
    $container->set(RevisionRepository::class, static fn (Container $c): RevisionRepository
        => new RevisionRepository($c->get(PDO::class)));
    $container->set(SettingsAdminRepository::class, static fn (Container $c): SettingsAdminRepository
        => new SettingsAdminRepository(
            $c->get(PDO::class),
            $c->get(RevisionRepository::class),
            static fn (): ?int => $c->get(AdminSession::class)->currentUser()?->id,
        ));
    $container->set(HistoryController::class, static fn (Container $c): HistoryController => new HistoryController(
        $c->get(AdminChrome::class),
        $c->get(RevisionRepository::class),
        $c->get(SettingsAdminRepository::class),
        $c->get(ContentBlockRepository::class),
        $c->get(PageAdminRepository::class),
        $c->get(TemplateEditor::class),
        $c->get(PageSlugs::class),
    ));
    $container->set(AdminHomeController::class, static fn (Container $c): AdminHomeController => new AdminHomeController(
        $c->get(AdminChrome::class),
        $c->get(SettingRepository::class),
        $c->get(SettingsAdminRepository::class),
        $c->get(CoverUpload::class),
        $c->get(ArtworkAdminRepository::class),
        $c->get(CategoryRepository::class),
        $c->get(PageAdminRepository::class),
    ));

    $container->set(DeliveryController::class, static fn (Container $c): DeliveryController => new DeliveryController(
        $c->get(AdminChrome::class),
        $c->get(SettingRepository::class),
        $c->get(SettingsAdminRepository::class),
        $c->get(Geocoder::class),
        $c->get(CarrierRegistry::class),
        new ShippingAdminRepository($c->get(PDO::class)),
    ));

    $container->set(MenuController::class, static fn (Container $c): MenuController => new MenuController(
        $c->get(AdminChrome::class),
        $c->get(SettingRepository::class),
        $c->get(SettingsAdminRepository::class),
        $c->get(CategoryRepository::class),
        $c->get(PageRepository::class),
    ));

    $container->set(LayoutController::class, static fn (Container $c): LayoutController => new LayoutController(
        $c->get(AdminChrome::class),
        $c->get(SettingRepository::class),
        $c->get(SettingsAdminRepository::class),
        $c->get(ContentBlockRepository::class),
        $c->get(BlockPlacement::class),
        $c->get(BlockRegistry::class),
    ));
    // Templates de page (spec 12, lot T2) : entités du cœur, historique du site.
    $container->set(TemplateRepository::class, static fn (Container $c): TemplateRepository => new PdoTemplateRepository(
        $c->get(PDO::class),
    ));
    $container->set(SectionRegistry::class, static fn (): SectionRegistry => SiteSections::registry());
    $container->set(CompositionSanitizer::class, static fn (Container $c): CompositionSanitizer => new CompositionSanitizer(
        $c->get(BlockSanitizer::class),
        $c->get(SectionRegistry::class),
        $c->get(ContentBlockRepository::class),
    ));
    $container->set(TemplateApplication::class, static fn (Container $c): TemplateApplication => new TemplateApplication(
        $c->get(ContentBlockRepository::class),
        $c->get(BlockRegistry::class),
        $c->get(RandomInterface::class),
    ));
    $container->set(PageComposer::class, static fn (Container $c): PageComposer => new PageComposer(
        $c->get(TemplateRepository::class),
        $c->get(TemplateApplication::class),
        $c->get(CompositionSanitizer::class),
    ));
    $container->set(PageSlugs::class, static fn (Container $c): PageSlugs => new PageSlugs(
        $c->get(Router::class),
        $c->get(PageAdminRepository::class),
    ));
    $container->set(BlockShelf::class, static fn (Container $c): BlockShelf => new BlockShelf(
        $c->get(ContentBlockRepository::class),
        $c->get(MediaRepository::class),
        $c->get(UrlGenerator::class),
    ));
    $container->set(TemplateEditor::class, static fn (Container $c): TemplateEditor => new TemplateEditor(
        $c->get(TemplateRepository::class),
        $c->get(CompositionSanitizer::class),
        $c->get(RevisionRepository::class),
    ));
    $container->set(TemplateController::class, static fn (Container $c): TemplateController => new TemplateController(
        $c->get(AdminChrome::class),
        $c->get(TemplateRepository::class),
        $c->get(TemplateEditor::class),
        $c->get(SectionRegistry::class),
        $c->get(BlockShelf::class),
    ));

    $container->set(AppearanceController::class, static fn (Container $c): AppearanceController => new AppearanceController(
        $c->get(AdminChrome::class),
        $c->get(SettingRepository::class),
        $c->get(SettingsAdminRepository::class),
        $c->get(CategoryRepository::class),
        $c->get(MediaStore::class),
    ));

    $container->set(MediaController::class, static fn (Container $c): MediaController => new MediaController(
        $c->get(AdminChrome::class),
        $c->get(MediaAdminRepository::class),
        $c->get(MediaStore::class),
        $c->get(Validator::class),
        $c->get(UrlGenerator::class),
        $c->get(SiteMediaUsages::class),
        $c->get(SiteMediaPanels::class),
    ));

    $container->set(CheckoutController::class, static fn (Container $c): CheckoutController => new CheckoutController(
        $c->get(View::class),
        $c->get(Chrome::class),
        $c->get(CartRepository::class),
        $c->get(OrderRepository::class),
        $c->get(CheckoutService::class),
        $c->get(UrlGenerator::class),
        $c->get(LoggerInterface::class),
        $c->get(ShippingPricer::class),
        $c->get(Geocoder::class),
        $c->get(SettingRepository::class),
        $c->get(CarrierRegistry::class),
        $c->get(Newsletter::class),
        $c->get(ArtworkRepository::class),
    ));

    // Géocodage de la remise en main propre (Base Adresse Nationale, côté serveur).
    $container->set(Geocoder::class, static fn (): Geocoder => new BanGeocoder());

    // Transporteurs branchés (revue du 2026-09-24). Colissimo d'abord ; son API
    // reste désactivée tant que le contrat et son mot de passe manquent.
    // Le module choisi en back-office (réglage shipping.carrier) passe en tête.
    $container->set(CarrierRegistry::class, static fn (Container $c): CarrierRegistry => CarrierRegistry::preferring([
        new ColissimoCarrier(
            $env->getOptional('COLISSIMO_CONTRACT_NUMBER', '') ?? '',
            $env->getOptional('COLISSIMO_PASSWORD', '') ?? '',
        ),
    ], $c->get(SettingRepository::class)->json('shipping')['carrier'] ?? null));

    $container->set(PageController::class, static fn (Container $c): PageController => new PageController(
        $c->get(PageRepository::class),
        $c->get(PageView::class),
    ));
    $container->set(PageView::class, static fn (Container $c): PageView => new PageView(
        $c->get(View::class),
        $c->get(Chrome::class),
        $c->get(PageRepository::class),
        $c->get(UrlGenerator::class),
        $c->get(MediaRepository::class),
        $c->get(BlockRegistry::class),
        $c->get(SectionRegistry::class),
        $c->get(TemplateApplication::class),
        $c->get(ContactFormView::class),
        $c->get(HomeBlocks::class),
        $c->get(SettingRepository::class),
        $c->get(CtaLinker::class),
        $c->get(Translator::class),
    ));
    $container->set(ContactFormView::class, static fn (Container $c): ContactFormView => new ContactFormView(
        $c->get(UrlGenerator::class),
        $c->get(FormTimestamp::class),
        $c->get(Chrome::class),
    ));

    $container->set(StructuredData::class, static fn (Container $c): StructuredData => new StructuredData(
        $c->get(SiteIdentityProvider::class),
    ));

    $container->set(SlugHistory::class, static fn (Container $c): SlugHistory => new SlugHistory(
        $c->get(RedirectRepository::class),
        $c->get(UrlGenerator::class),
    ));

    $container->set(SitemapController::class, static fn (Container $c): SitemapController => new SitemapController(
        $c->get(UrlGenerator::class),
        $c->get(CategoryRepository::class),
        $c->get(ArtworkRepository::class),
        $c->get(PostRepository::class),
        $c->get(PageRepository::class),
        $c->get(ClockInterface::class),
    ));

    $container->set(BlogController::class, static fn (Container $c): BlogController => new BlogController(
        $c->get(PageView::class),
        $c->get(PageRepository::class),
        $c->get(PostRepository::class),
        $c->get(MediaRepository::class),
        $c->get(UrlGenerator::class),
        $c->get(ClockInterface::class),
        $c->get(StructuredData::class),
    ));

    $container->set(ContactController::class, static fn (Container $c): ContactController => new ContactController(
        $c->get(PageView::class),
        $c->get(PageRepository::class),
        $c->get(ContactMessageRepository::class),
        $c->get(ArtworkRepository::class),
        $c->get(SpamGuard::class),
        $c->get(ContactMailer::class),
        $c->get(Validator::class),
        $c->get(UrlGenerator::class),
        $c->get(LoggerInterface::class),
        $c->get(ClockInterface::class),
        $config->securityPepper,
        $c->get(Newsletter::class),
    ));

    // Newsletter (revue du 2026-09-24) : abonnés, jeton de désinscription signé.
    $container->set(NewsletterRepository::class, static fn (Container $c): NewsletterRepository
        => new NewsletterRepository($c->get(PDO::class)));
    $container->set(Newsletter::class, static fn (Container $c): Newsletter => new Newsletter(
        $c->get(NewsletterRepository::class),
        $c->get(Translator::class),
        $c->get(ClockInterface::class),
    ));
    $container->set(UnsubscribeToken::class, static fn (): UnsubscribeToken
        => new UnsubscribeToken($config->securityPepper));
    // Espace client par lien e-mail (revue du 2026-09-24).
    $container->set(CustomerLoginRepository::class, static fn (Container $c): CustomerLoginRepository
        => new CustomerLoginRepository($c->get(PDO::class)));
    $container->set(CustomerLogin::class, static fn (Container $c): CustomerLogin => new CustomerLogin(
        $c->get(CustomerLoginRepository::class),
        $c->get(ClockInterface::class),
    ));
    // Mot de passe oublié de l'administration (2026-10-19).
    $container->set(PasswordResetRepository::class, static fn (Container $c): PasswordResetRepository
        => new PasswordResetRepository($c->get(PDO::class)));
    $container->set(PasswordReset::class, static fn (Container $c): PasswordReset => new PasswordReset(
        $c->get(PasswordResetRepository::class),
        $c->get(ClockInterface::class),
    ));
    $container->set(CustomerSession::class, static fn (Container $c): CustomerSession => new CustomerSession(
        $c->get(SessionInterface::class),
        $c->get(Csrf::class),
    ));
    $container->set(AccountMailer::class, static fn (Container $c): AccountMailer => new AccountMailer(
        $c->get(View::class),
        $c->get(EmailSender::class),
        $c->get(SiteContact::class)->email(),
    ));
    // Factures PDF (revue du 2026-09-24).
    $container->set(InvoiceDownload::class, static fn (Container $c): InvoiceDownload => new InvoiceDownload(
        new InvoiceRenderer(),
        $c->get(SettingRepository::class),
        $c->get(SiteContact::class)->name(),
        $c->get(SiteContact::class)->email(),
    ));
    $container->set(BillingController::class, static fn (Container $c): BillingController => new BillingController(
        $c->get(AdminChrome::class),
        $c->get(SettingsAdminRepository::class),
        $c->get(InvoiceDownload::class),
        $c->get(VatRepository::class),
    ));

    $container->set(CustomerAccountController::class, static fn (Container $c): CustomerAccountController => new CustomerAccountController(
        $c->get(View::class),
        $c->get(Chrome::class),
        $c->get(CustomerSession::class),
        $c->get(CustomerLogin::class),
        $c->get(OrderRepository::class),
        $c->get(NewsletterRepository::class),
        $c->get(Newsletter::class),
        $c->get(AccountMailer::class),
        $c->get(Throttle::class),
        $c->get(UrlGenerator::class),
        $c->get(LoggerInterface::class),
        $c->get(InvoiceDownload::class),
    ));

    $container->set(NewsletterController::class, static fn (Container $c): NewsletterController
        => new NewsletterController(
            $c->get(View::class),
            $c->get(Chrome::class),
            $c->get(Newsletter::class),
            $c->get(UnsubscribeToken::class),
        ));
    $container->set(ThemeRegistry::class, static fn (): ThemeRegistry
        => new ThemeRegistry($rootPath . '/themes', CoreMigrations::VERSION));
    $container->set(ThemeController::class, static fn (Container $c): ThemeController
        => new ThemeController(
            $c->get(AdminChrome::class),
            $c->get(AdminSession::class),
            $c->get(ThemeRegistry::class),
            $c->get(FrontTheme::class),
            $c->get(SettingsAdminRepository::class),
            $c->get(SessionInterface::class),
        ));
    $container->set(ExtensionController::class, static fn (Container $c): ExtensionController
        => new ExtensionController(
            $c->get(AdminChrome::class),
            $c->get(AdminSession::class),
            $c->get(ExtensionManager::class),
            $c->get(SessionInterface::class),
            $c->get(PDO::class),
        ));
    $container->set(AdminNewsletterController::class, static fn (Container $c): AdminNewsletterController
        => new AdminNewsletterController(
            $c->get(AdminChrome::class),
            $c->get(NewsletterRepository::class),
            $c->get(Newsletter::class),
            $c->get(UnsubscribeToken::class),
            $c->get(UrlGenerator::class),
        ));

    $container->set(CartController::class, static fn (Container $c): CartController => new CartController(
        $c->get(View::class),
        $c->get(Chrome::class),
        $c->get(CartRepository::class),
        $c->get(CookieFactory::class),
        $c->get(UrlGenerator::class),
    ));

    $container->set(OrderAdminRepository::class, static fn (Container $c): OrderAdminRepository
        => new OrderAdminRepository($c->get(PDO::class)));

    $container->set(ProductAdminRepository::class, static fn (Container $c): ProductAdminRepository
        => new ProductAdminRepository($c->get(PDO::class)));

    $container->set(AdminProductController::class, static fn (Container $c): AdminProductController
        => new AdminProductController(
            $c->get(AdminChrome::class),
            $c->get(ProductAdminRepository::class),
        ));

    $container->set(AdminOrderController::class, static fn (Container $c): AdminOrderController
        => new AdminOrderController(
            $c->get(AdminChrome::class),
            $c->get(OrderAdminRepository::class),
            $c->get(OrderRepository::class),
            $c->get(OrderMailer::class),
            $c->get(UrlGenerator::class),
            $c->get(FulfillmentRepository::class),
            $c->get(FulfillmentService::class),
            $c->get(CarrierRegistry::class),
            $c->get(InvoiceDownload::class),
            $c->get(TrackingRefresh::class),
            new OrderRefund(
                $c->get(PaymentGateway::class),
                $c->get(PaymentEventHandler::class),
                $c->get(LoggerInterface::class),
            ),
        ));

    $container->set(
        StripeWebhookController::class,
        static fn (Container $c): StripeWebhookController => new StripeWebhookController(
            $c->get(PaymentGateway::class),
            $c->get(PaymentEventHandler::class),
            $c->get(LoggerInterface::class),
        )
    );

    $container->set(DashboardController::class, static fn (Container $c): DashboardController => new DashboardController(
        $c->get(AdminChrome::class),
        $c->get(DashboardRepository::class),
        $c->get(AuditLogRepository::class),
    ));

    // --- Noyau ------------------------------------------------------------

    // --- Génération statique (retours du 2026-09-25, point 7) -------------
    //
    // Le site statique vit dans public/static/site (servi par la réécriture du
    // .htaccess). public/static appartient au serveur web, comme public/media :
    // le renommage atomique d'une génération s'y fait. STATIC_DIR le déplace,
    // pour les tests notamment.
    $staticDir = $env->getOptional('STATIC_DIR', '') ?? '';
    $container->set(StaticDirectory::class, static fn (): StaticDirectory => new StaticDirectory(
        $staticDir !== '' ? $staticDir : $rootPath . '/public/static/site',
    ));
    $container->set(GenerationStore::class, static fn (Container $c): GenerationStore => new SettingsGenerationStore(
        $c->get(SettingRepository::class),
        $c->get(SettingsAdminRepository::class),
    ));
    $container->set(Invalidator::class, static fn (Container $c): Invalidator => new FileInvalidator(
        $c->get(StaticDirectory::class),
        $c->get(GenerationStore::class),
        $c->get(ClockInterface::class),
    ));
    $container->set(PageCatalog::class, static fn (Container $c): PageCatalog => new SitePageCatalog(
        $c->get(UrlGenerator::class),
        $c->get(CategoryRepository::class),
        $c->get(ArtworkRepository::class),
        $c->get(PostRepository::class),
        $c->get(PageRepository::class),
        $c->get(ClockInterface::class),
    ));
    $container->set(Generator::class, static fn (Container $c): Generator => new Generator(
        static function () use ($c): Kernel {
            $kernel = $c->get(Kernel::class);
            assert($kernel instanceof Kernel);

            return $kernel;
        },
        $c->get(PageCatalog::class),
        $c->get(StaticDirectory::class),
        $c->get(GenerationStore::class),
        new SecurityHeaders($config, $c->get(RandomInterface::class), $matomo),
        $c->get(ClockInterface::class),
        new PageAnalyzer($rootPath . '/public'),
    ));
    $container->set(ContentBlockRepository::class, static fn (Container $c): ContentBlockRepository => new ContentBlockRepository(
        $c->get(PDO::class),
        $c->get(RevisionRepository::class),
        static fn (): ?int => $c->get(AdminSession::class)->currentUser()?->id,
    ));
    $container->set(ContentBlockController::class, static fn (Container $c): ContentBlockController => new ContentBlockController(
        $c->get(AdminChrome::class),
        $c->get(ContentBlockRepository::class),
        $c->get(BlockSanitizer::class),
        $c->get(BlockRegistry::class),
        $c->get(BlockShelf::class),
        $c->get(CoverUpload::class),
        $c->get(MediaRepository::class),
    ));
    $container->set(GlobalController::class, static fn (Container $c): GlobalController => new GlobalController(
        $c->get(AdminChrome::class),
        $c->get(SettingRepository::class),
        $c->get(SettingsAdminRepository::class),
    ));
    $container->set(LegacyController::class, static fn (Container $c): LegacyController => new LegacyController(
        $c->get(PageAdminRepository::class),
    ));
    $container->set(GalleryPageController::class, static fn (Container $c): GalleryPageController => new GalleryPageController(
        $c->get(AdminChrome::class),
        $c->get(SettingRepository::class),
        $c->get(SettingsAdminRepository::class),
    ));
    $container->set(PrintSettingsController::class, static fn (Container $c): PrintSettingsController => new PrintSettingsController(
        $c->get(AdminChrome::class),
        $c->get(SettingRepository::class),
        $c->get(SettingsAdminRepository::class),
    ));
    $container->set(MapController::class, static fn (Container $c): MapController => new MapController(
        $c->get(AdminChrome::class),
        $c->get(SettingRepository::class),
        $c->get(SettingsAdminRepository::class),
    ));
    $container->set(EcoIndexController::class, static fn (Container $c): EcoIndexController => new EcoIndexController(
        $c->get(AdminChrome::class),
        $c->get(GenerationStore::class),
    ));
    $container->set(GenerationController::class, static fn (Container $c): GenerationController => new GenerationController(
        $c->get(AdminChrome::class),
        $c->get(Generator::class),
    ));
    $container->set(StateController::class, static fn (Container $c): StateController => new StateController(
        $c->get(Csrf::class),
        $c->get(CartRepository::class),
        new DuePublications($c->get(GenerationStore::class), $c->get(PageRepository::class), $c->get(Invalidator::class)),
    ));

    $container->set(Kernel::class, static fn (Container $c): Kernel => new Kernel(
        $c->get(Router::class),
        $c,
        $c->get(ErrorResponder::class),
        // Ordre impose par ARCHITECTURE §3. Maintenance et RateLimit s'inserent
        // ici quand la fonctionnalite qui les justifie arrive ; la limitation de
        // debit de la connexion est appliquee par le controleur, sa limite etant
        // propre a l'action (06-securite §6.3).
        [
            new SecurityHeaders($config, $c->get(RandomInterface::class), $matomo),
            new Locale($config),
            // Sur un 404 public, tente une redirection 301 d'un ancien slug avant
            // de rendre la page d'erreur (05-i18n-seo §5).
            new RedirectMiddleware($c->get(RedirectRepository::class), $config->defaultLocale),
            new CsrfGuard($c->get(Csrf::class), $c->get(LoggerInterface::class)),
            new AuthGuard($c->get(AdminSession::class), $c->get(LoggerInterface::class)),
            // En dernier : seule une écriture authentifiée, au jeton valide et
            // aboutie périme le site statique.
            new StaticInvalidation($c->get(Invalidator::class)),
        ],
    ));

    return $container;
};
