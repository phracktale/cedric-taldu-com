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

use App\Http\Controller\Admin\AccountController;
use App\Http\Controller\Admin\AppearanceController;
use App\Http\Controller\Admin\AuthController;
use App\Http\Controller\Admin\DashboardController;
use App\Http\Controller\Admin\LegacyController;
use App\Http\Controller\Admin\NewsletterController as AdminNewsletterController;
use App\Http\Controller\Admin\PasswordController;
use App\Http\Controller\Front\NewsletterController;
use App\Repository\NewsletterRepository;
use App\Service\Mail\AccountMailer;
use App\Service\Media\SiteMediaPanels;
use App\Service\Newsletter\Newsletter;
use App\Service\Newsletter\UnsubscribeToken;
use App\Service\Site\NewsletterMailingList;
use App\Service\Site\NewsletterOptIn;
use App\Service\Site\SiteHooks;
use App\Service\View\AdminChrome;
use APress\Core\Admin\SessionPolicy;
use APress\Core\Auth\AdminSession;
use APress\Core\Auth\AuditTrail;
use APress\Core\Auth\Authenticator;
use APress\Core\Auth\BackupCodes;
use APress\Core\Auth\PasswordHasher;
use APress\Core\Auth\PasswordReset;
use APress\Core\Auth\RateLimiter;
use APress\Core\Auth\Throttle;
use APress\Core\Auth\Totp;
use APress\Core\ClockInterface;
use APress\Core\Config;
use APress\Core\Container;
use APress\Core\CookieFactory;
use APress\Core\Csrf;
use APress\Core\Database;
use APress\Core\Editorial\HomeSectionForm;
use APress\Core\Env;
use APress\Core\ErrorResponder;
use APress\Core\Extension\ExtensionManager;
use APress\Core\Extension\Hooks;
use APress\Core\FileLogger;
use APress\Core\Front\Chrome;
use APress\Core\I18n\Translator;
use APress\Core\I18n\UrlGenerator;
use APress\Core\Kernel;
use APress\Core\LoggerInterface;
use APress\Core\Mail\EmailSender;
use APress\Core\Media\MediaStore;
use APress\Core\Navigation\LinkDirectory;
use APress\Core\PhpSession;
use APress\Core\RandomInterface;
use APress\Core\Repository\AuditLogRepository;
use APress\Core\Repository\PageAdminRepository;
use APress\Core\Repository\PasswordResetRepository;
use APress\Core\Repository\RateLimitRepository;
use APress\Core\Repository\SettingRepository;
use APress\Core\Repository\SettingsAdminRepository;
use APress\Core\Repository\UserRepository;
use APress\Core\Request;
use APress\Core\Router;
use APress\Core\SecureRandom;
use APress\Core\SessionInterface;
use APress\Core\Site\EditorialRoutes;
use APress\Core\Site\EditorialServices;
use APress\Core\Site\ExtensionServices;
use APress\Core\Site\MediaServices;
use APress\Core\Site\SitePath;
use APress\Core\Spam\SpamGuard;
use APress\Core\StaticSite\GenerationStore;
use APress\Core\SystemClock;
use APress\Core\Ui\AdminPages;
use APress\Core\Validator;
use APress\Core\View\View;
use APress\Galerie\Repository\GalleryFigures;

return static function (Config $config, Request $request, string $rootPath, ?Env $env = null): Container {
    // La connexion se construit depuis l'environnement, comme le reste. Le
    // parametre permet aux tests de fournir le leur sans toucher au fichier.
    $env ??= Env::load($rootPath . '/.env', array_filter(getenv(), 'is_string'));

    $container = new Container();

    $container->instance(Config::class, $config);
    $container->instance(Request::class, $request);
    // Lus par les extensions : variables de .env, dossiers de storage/.
    $container->instance(Env::class, $env);
    $container->instance(SitePath::class, new SitePath($rootPath));

    $container->set(ClockInterface::class, static fn (): ClockInterface => new SystemClock());
    $container->set(RandomInterface::class, static fn (): RandomInterface => new SecureRandom());

    $container->set(LoggerInterface::class, static fn (Container $c): LoggerInterface => new FileLogger(
        $rootPath . '/storage/logs',
        $c->get(ClockInterface::class),
        $c->get(RandomInterface::class),
    ));

    // --- Extensions A-Press (lots 2 et A3) -----------------------------------
    //
    // Dossier extensions/ à la racine, hors webroot, puis paquets a-press/* de
    // vendor/. APP_EXTENSIONS_DIR ne sert qu'aux tests, qui pointent sur leurs
    // extensions de démonstration.
    $container->set(ExtensionManager::class, static function (Container $c) use ($env, $rootPath): ExtensionManager {
        [$duSite, $paquets] = ExtensionServices::directories($rootPath);

        return ExtensionServices::manager(
            $c->get(PDO::class),
            [$env->getOptional('APP_EXTENSIONS_DIR', $duSite) ?? $duSite, $paquets],
            $c->get(ClockInterface::class),
            $c->get(LoggerInterface::class),
        );
    });

    // Démarrage des extensions actives : leurs routes rejoignent la table, leurs
    // services le conteneur, sans jamais remplacer un service du site.
    $container->set(Hooks::class, static function (Container $c): Hooks {
        $hooks = new Hooks();
        SiteHooks::register($hooks);

        return ExtensionServices::boot($c, $hooks);
    });

    $container->set(Router::class, static function (Container $c) use ($rootPath): Router {
        /** @var list<APress\Core\Route> $routes */
        $routes = require $rootPath . '/config/routes.php';

        return new Router([
            ...$routes,
            ...$c->get(Hooks::class)->routes(),
            // Elles acceptent tout segment : après celles du site ET des extensions.
            ...EditorialRoutes::freePages(),
        ]);
    });

    $container->set(UrlGenerator::class, static fn (Container $c): UrlGenerator => new UrlGenerator(
        $c->get(Router::class),
        $config,
        $request->basePath,
        $rootPath . '/public',
    ));

    // --- Site éditorial, porté par le cœur (spec 13, lot A2) ----------------
    //
    // Pages, actus, menus, blocs, contact, génération statique, thème et leurs
    // écrans. Ce qui suit peut remplacer un de ces services par un set() de plus.
    EditorialServices::register($container, $config, $env, $rootPath);

    $container->set(AdminPages::class, static fn (Container $c): AdminPages => $c->get(AdminChrome::class));

    $container->set(NewsletterOptIn::class, static fn (Container $c): NewsletterOptIn => new NewsletterOptIn($c->get(Newsletter::class)));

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

    // --- Médiathèque, portée par le cœur ; les extensions la complètent ----
    MediaServices::register($container, $rootPath);
    $container->set(SiteMediaPanels::class, static fn (Container $c): SiteMediaPanels => new SiteMediaPanels(
        $c->get(PageAdminRepository::class),
    ));

    // --- Authentification --------------------------------------------------
    //
    // Le poivre de .env sert a TROIS usages distincts, chacun avec son propre
    // prefixe de domaine : empreinte de session, empreinte d'IP, empreinte des
    // codes de secours. Le prefixe evite qu'une valeur calculee pour l'un ne
    // soit valable pour l'autre.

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
        static fn (): array => $c->get(Hooks::class)->adminAssets(),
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

    $container->set(AppearanceController::class, static fn (Container $c): AppearanceController => new AppearanceController(
        $c->get(AdminChrome::class),
        $c->get(SettingRepository::class),
        $c->get(SettingsAdminRepository::class),
        $c->get(HomeSectionForm::class),
        $c->get(LinkDirectory::class),
        $c->get(MediaStore::class),
    ));

    // Newsletter (revue du 2026-09-24) : abonnés, jeton de désinscription signé.
    $container->set(NewsletterRepository::class, static fn (Container $c): NewsletterRepository
        => new NewsletterRepository($c->get(PDO::class)));
    $container->set(Newsletter::class, static fn (Container $c): Newsletter => new Newsletter(
        $c->get(NewsletterRepository::class),
        $c->get(Translator::class),
        $c->get(ClockInterface::class),
    ));
    $container->set(NewsletterMailingList::class, static fn (Container $c): NewsletterMailingList
        => new NewsletterMailingList($c->get(Newsletter::class), $c->get(NewsletterRepository::class)));
    $container->set(UnsubscribeToken::class, static fn (): UnsubscribeToken
        => new UnsubscribeToken($config->securityPepper));
    // Mot de passe oublié de l'administration (2026-10-19).
    $container->set(PasswordResetRepository::class, static fn (Container $c): PasswordResetRepository
        => new PasswordResetRepository($c->get(PDO::class)));
    $container->set(PasswordReset::class, static fn (Container $c): PasswordReset => new PasswordReset(
        $c->get(PasswordResetRepository::class),
        $c->get(ClockInterface::class),
    ));
    $container->set(AccountMailer::class, static fn (Container $c): AccountMailer => new AccountMailer(
        $c->get(View::class),
        $c->get(EmailSender::class),
    ));

    $container->set(NewsletterController::class, static fn (Container $c): NewsletterController
        => new NewsletterController(
            $c->get(View::class),
            $c->get(Chrome::class),
            $c->get(Newsletter::class),
            $c->get(UnsubscribeToken::class),
        ));
    $container->set(AdminNewsletterController::class, static fn (Container $c): AdminNewsletterController
        => new AdminNewsletterController(
            $c->get(AdminChrome::class),
            $c->get(NewsletterRepository::class),
            $c->get(Newsletter::class),
            $c->get(UnsubscribeToken::class),
            $c->get(UrlGenerator::class),
        ));

    $container->set(DashboardController::class, static fn (Container $c): DashboardController => new DashboardController(
        $c->get(AdminChrome::class),
        // Les tables du catalogue existent ici même si l'extension est désactivée.
        new GalleryFigures($c->get(PDO::class)),
        $c->get(AuditLogRepository::class),
    ));

    // --- Noyau ------------------------------------------------------------

    $container->set(LegacyController::class, static fn (Container $c): LegacyController => new LegacyController(
        $c->get(PageAdminRepository::class),
    ));

    $container->set(Kernel::class, static fn (Container $c): Kernel => new Kernel(
        $c->get(Router::class),
        $c,
        $c->get(ErrorResponder::class),
        // La limitation de debit de la connexion est appliquee par le controleur,
        // sa limite etant propre a l'action (06-securite §6.3).
        EditorialServices::middlewares($c),
    ));

    return $container;
};
