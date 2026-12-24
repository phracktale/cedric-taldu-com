<?php

declare(strict_types=1);

namespace APress\Core\Site;

use APress\Core\Analytics\MatomoConfig;
use APress\Core\Auth\AdminSession;
use APress\Core\Auth\Throttle;
use APress\Core\ClockInterface;
use APress\Core\Composition\BlockPlacement;
use APress\Core\Composition\BlockRegistry;
use APress\Core\Composition\BlockSanitizer;
use APress\Core\Composition\CompositionSanitizer;
use APress\Core\Composition\SectionRegistry;
use APress\Core\Composition\TemplateApplication;
use APress\Core\Composition\TemplateRepository;
use APress\Core\Config;
use APress\Core\Contact\ContactListener;
use APress\Core\Contact\ContactMailer;
use APress\Core\Contact\ContactSubjects;
use APress\Core\Contact\ContactDetails;
use APress\Core\Contact\SiteContact;
use APress\Core\Container;
use APress\Core\Content\HtmlSanitizer;
use APress\Core\CoreMigrations;
use APress\Core\Csrf;
use APress\Core\Editorial\BlockShelf;
use APress\Core\Editorial\DuePublications;
use APress\Core\Editorial\HomeBlockData;
use APress\Core\Editorial\HomeSectionForm;
use APress\Core\Editorial\HomeSections;
use APress\Core\Editorial\PageComposer;
use APress\Core\Editorial\PageSlugs;
use APress\Core\Editorial\SiteBlocks;
use APress\Core\Editorial\SiteIdentity;
use APress\Core\Editorial\SiteIdentityProvider;
use APress\Core\Editorial\SiteSections;
use APress\Core\Editorial\TemplateEditor;
use APress\Core\Editorial\TranslationInput;
use APress\Core\Env;
use APress\Core\Extension\ExtensionManager;
use APress\Core\Extension\Hooks;
use APress\Core\Front\Chrome;
use APress\Core\Front\ContactFormView;
use APress\Core\Front\EditorialPages;
use APress\Core\Front\HomeBlocks;
use APress\Core\Front\PageContext;
use APress\Core\Front\PageView;
use APress\Core\Front\PlacedBlocks;
use APress\Core\Front\PublicPages;
use APress\Core\Front\VisitorState;
use APress\Core\Http\Controller\ContentBlockController;
use APress\Core\Http\Controller\EcoIndexController;
use APress\Core\Http\Controller\ExtensionController;
use APress\Core\Http\Controller\Front;
use APress\Core\Http\Controller\GenerationController;
use APress\Core\Http\Controller\GlobalController;
use APress\Core\Http\Controller\HistoryController;
use APress\Core\Http\Controller\HomeSectionController;
use APress\Core\Http\Controller\MapController;
use APress\Core\Http\Controller\MenuController;
use APress\Core\Http\Controller\MessageController;
use APress\Core\Http\Controller\PageController;
use APress\Core\Http\Controller\TemplateController;
use APress\Core\Http\Controller\ThemeController;
use APress\Core\Http\Middleware\AuthGuard;
use APress\Core\Http\Middleware\CsrfGuard;
use APress\Core\Http\Middleware\Locale;
use APress\Core\Http\Middleware\RedirectMiddleware;
use APress\Core\Http\Middleware\SecurityHeaders;
use APress\Core\Http\Middleware\StaticInvalidation;
use APress\Core\I18n\Translator;
use APress\Core\I18n\UrlGenerator;
use APress\Core\Kernel;
use APress\Core\LoggerInterface;
use APress\Core\Mail\EmailSender;
use APress\Core\Mail\MailerFactory;
use APress\Core\Mail\SiteSender;
use APress\Core\Media\CoverUpload;
use APress\Core\Media\DocumentStore;
use APress\Core\Media\MediaStore;
use APress\Core\MiddlewareInterface;
use APress\Core\Navigation\CtaLinker;
use APress\Core\Navigation\LinkDirectory;
use APress\Core\Navigation\LinkTargets;
use APress\Core\Navigation\MenuRenderer;
use APress\Core\Navigation\SiteLinks;
use APress\Core\RandomInterface;
use APress\Core\Repository\ContactMessageRepository;
use APress\Core\Repository\ContentBlockRepository;
use APress\Core\Repository\EditorialMediaUsages;
use APress\Core\Repository\MediaRepository;
use APress\Core\Repository\PageAdminRepository;
use APress\Core\Repository\PageRepository;
use APress\Core\Repository\PdoTemplateRepository;
use APress\Core\Repository\PostRepository;
use APress\Core\Repository\RedirectRepository;
use APress\Core\Repository\RevisionRepository;
use APress\Core\Repository\SettingRepository;
use APress\Core\Repository\SettingsAdminRepository;
use APress\Core\Router;
use APress\Core\Seo\SlugHistory;
use APress\Core\Seo\StructuredData;
use APress\Core\SessionInterface;
use APress\Core\Spam\FormTimestamp;
use APress\Core\Spam\SpamGuard;
use APress\Core\Spam\SpamHeuristics;
use APress\Core\StaticSite\FileInvalidator;
use APress\Core\StaticSite\GenerationStore;
use APress\Core\StaticSite\Generator;
use APress\Core\StaticSite\Invalidator;
use APress\Core\StaticSite\PageAnalyzer;
use APress\Core\StaticSite\PageCatalog;
use APress\Core\StaticSite\SettingsGenerationStore;
use APress\Core\StaticSite\SitePageCatalog;
use APress\Core\StaticSite\StaticDirectory;
use APress\Core\Theme\FrontTheme;
use APress\Core\Theme\TemplatePaths;
use APress\Core\Theme\ThemeRegistry;
use APress\Core\Ui\AdminPages;
use APress\Core\Validator;
use APress\Core\View\View;
use PDO;

/**
 * Câblage du site éditorial : pages, actus, menus, blocs, contact, génération
 * statique, thème, et leurs écrans d'administration.
 *
 * Le même pour un site câblé par le cœur (Application) et pour un site qui
 * écrit son conteneur : il appelle register(), puis remplace ce qu'il veut par
 * un set() de plus. Attendus dans le conteneur : Config, PDO, horloge, hasard,
 * journal, session, Csrf, AdminSession, Throttle, Hooks, Router, UrlGenerator,
 * MediaStore, ExtensionManager, Kernel et AdminPages.
 */
final class EditorialServices
{
    public static function register(Container $c, Config $config, Env $env, string $sitePath): void
    {
        // Matomo auto-hébergé : absent tant que MATOMO_URL et MATOMO_SITE_ID ne
        // sont pas fournis — aucune origine tierce dans la CSP.
        $matomo = MatomoConfig::fromEnv($env->getOptional('MATOMO_URL'), $env->getOptional('MATOMO_SITE_ID'));

        self::repositories($c);
        self::content($c, $config);
        self::presentation($c, $config, $env, $sitePath, $matomo);
        self::contact($c, $config, $env);
        self::staticSite($c, $config, $env, $sitePath, $matomo);
        self::frontControllers($c, $config, $sitePath);
        self::adminControllers($c);
    }

    /**
     * Chaîne de traitement d'une requête, dans l'ordre d'ARCHITECTURE §3.
     *
     * @return list<MiddlewareInterface>
     */
    public static function middlewares(Container $c): array
    {
        $config = Resolve::get($c, Config::class);

        return [
            Resolve::get($c, SecurityHeaders::class),
            new Locale($config),
            // Sur un 404 public, tente une redirection 301 d'un ancien slug avant
            // de rendre la page d'erreur (05-i18n-seo §5).
            new RedirectMiddleware(Resolve::get($c, RedirectRepository::class), $config->defaultLocale),
            new CsrfGuard(Resolve::get($c, Csrf::class), Resolve::get($c, LoggerInterface::class)),
            new AuthGuard(Resolve::get($c, AdminSession::class), Resolve::get($c, LoggerInterface::class)),
            // En dernier : seule une écriture authentifiée, au jeton valide et
            // aboutie périme le site statique.
            new StaticInvalidation(Resolve::get($c, Invalidator::class), Resolve::get($c, Hooks::class)->publicWrites()),
        ];
    }

    private static function repositories(Container $c): void
    {
        $auteur = static fn (Container $c): \Closure => static fn (): ?int => Resolve::get($c, AdminSession::class)->currentUser()?->id;

        $c->set(SettingRepository::class, static fn (Container $c): SettingRepository => new SettingRepository(Resolve::get($c, PDO::class)));
        $c->set(MediaRepository::class, static fn (Container $c): MediaRepository => new MediaRepository(Resolve::get($c, PDO::class)));
        $c->set(PostRepository::class, static fn (Container $c): PostRepository => new PostRepository(Resolve::get($c, PDO::class)));
        $c->set(RedirectRepository::class, static fn (Container $c): RedirectRepository => new RedirectRepository(Resolve::get($c, PDO::class)));
        $c->set(RevisionRepository::class, static fn (Container $c): RevisionRepository => new RevisionRepository(Resolve::get($c, PDO::class)));
        $c->set(TemplateRepository::class, static fn (Container $c): TemplateRepository => new PdoTemplateRepository(Resolve::get($c, PDO::class)));
        $c->set(ContactMessageRepository::class, static fn (Container $c): ContactMessageRepository
            => new ContactMessageRepository(Resolve::get($c, PDO::class)));
        $c->set(EditorialMediaUsages::class, static fn (Container $c): EditorialMediaUsages
            => new EditorialMediaUsages(Resolve::get($c, PDO::class), Resolve::get($c, BlockRegistry::class)));
        $c->set(PageRepository::class, static fn (Container $c): PageRepository
            => new PageRepository(Resolve::get($c, PDO::class), Resolve::get($c, ClockInterface::class)));
        $c->set(PageAdminRepository::class, static fn (Container $c): PageAdminRepository
            => new PageAdminRepository(Resolve::get($c, PDO::class), Resolve::get($c, RevisionRepository::class), $auteur($c)));
        $c->set(SettingsAdminRepository::class, static fn (Container $c): SettingsAdminRepository
            => new SettingsAdminRepository(Resolve::get($c, PDO::class), Resolve::get($c, RevisionRepository::class), $auteur($c)));
        $c->set(ContentBlockRepository::class, static fn (Container $c): ContentBlockRepository
            => new ContentBlockRepository(Resolve::get($c, PDO::class), Resolve::get($c, RevisionRepository::class), $auteur($c)));
    }

    /** Blocs, sections, templates et saisie ; l'assainissement a lieu À L'ÉCRITURE (06-securite §2). */
    private static function content(Container $c, Config $config): void
    {
        $c->set(HtmlSanitizer::class, static fn (): HtmlSanitizer => new HtmlSanitizer());
        $c->set(TranslationInput::class, static fn (Container $c): TranslationInput => new TranslationInput(Resolve::get($c, HtmlSanitizer::class)));
        $c->set(HomeSections::class, static fn (Container $c): HomeSections => HomeSections::fromHooks(Resolve::get($c, Hooks::class)));
        $c->set(HomeSectionForm::class, static fn (Container $c): HomeSectionForm
            => new HomeSectionForm(Resolve::get($c, HomeSections::class), Resolve::get($c, LinkDirectory::class)));
        $c->set(BlockRegistry::class, static fn (Container $c): BlockRegistry
            => SiteBlocks::registry(Resolve::get($c, Hooks::class), Resolve::get($c, LoggerInterface::class)));
        $c->set(SectionRegistry::class, static fn (): SectionRegistry => SiteSections::registry());
        $c->set(BlockSanitizer::class, static fn (Container $c): BlockSanitizer => new BlockSanitizer(
            Resolve::get($c, HtmlSanitizer::class),
            Resolve::get($c, RandomInterface::class),
            Resolve::get($c, BlockRegistry::class),
        ));
        $c->set(CompositionSanitizer::class, static fn (Container $c): CompositionSanitizer => new CompositionSanitizer(
            Resolve::get($c, BlockSanitizer::class),
            Resolve::get($c, SectionRegistry::class),
            Resolve::get($c, ContentBlockRepository::class),
        ));
        $c->set(TemplateApplication::class, static fn (Container $c): TemplateApplication => new TemplateApplication(
            Resolve::get($c, ContentBlockRepository::class),
            Resolve::get($c, BlockRegistry::class),
            Resolve::get($c, RandomInterface::class),
        ));
        $c->set(BlockPlacement::class, static fn (Container $c): BlockPlacement => new BlockPlacement(
            Resolve::get($c, ContentBlockRepository::class),
            Resolve::get($c, BlockSanitizer::class),
            Resolve::get($c, ClockInterface::class),
            Resolve::get($c, BlockRegistry::class),
        ));
        $c->set(PageComposer::class, static fn (Container $c): PageComposer => new PageComposer(
            Resolve::get($c, TemplateRepository::class),
            Resolve::get($c, TemplateApplication::class),
            Resolve::get($c, CompositionSanitizer::class),
            Resolve::get($c, HomeSections::class),
        ));
        $c->set(PageSlugs::class, static fn (Container $c): PageSlugs
            => new PageSlugs(Resolve::get($c, Router::class), Resolve::get($c, PageAdminRepository::class)));
        $c->set(SlugHistory::class, static fn (Container $c): SlugHistory
            => new SlugHistory(Resolve::get($c, RedirectRepository::class), Resolve::get($c, UrlGenerator::class)));
        $c->set(BlockShelf::class, static fn (Container $c): BlockShelf => new BlockShelf(
            Resolve::get($c, ContentBlockRepository::class),
            Resolve::get($c, MediaRepository::class),
            Resolve::get($c, UrlGenerator::class),
        ));
        $c->set(TemplateEditor::class, static fn (Container $c): TemplateEditor => new TemplateEditor(
            Resolve::get($c, TemplateRepository::class),
            Resolve::get($c, CompositionSanitizer::class),
            Resolve::get($c, RevisionRepository::class),
        ));
        $c->set(CoverUpload::class, static fn (Container $c): CoverUpload => new CoverUpload(Resolve::get($c, MediaStore::class)));
    }

    private static function presentation(Container $c, Config $config, Env $env, string $sitePath, ?MatomoConfig $matomo): void
    {
        $coeur = dirname(__DIR__, 2);

        // Libellés du cœur, puis des extensions, que le site complète ou remplace clef par clef. Une
        // clef manquante lève hors production, se journalise en production.
        $c->set(Translator::class, static function (Container $c) use ($config, $sitePath, $coeur): Translator {
            $extensions = Resolve::get($c, Hooks::class)->langDirectories();
            $catalogues = [];
            foreach (\APress\Core\I18n\Locale::cases() as $langue) {
                $fichier = $sitePath . '/resources/lang/' . $langue->value . '.php';
                $catalogue = require $coeur . '/lang/' . $langue->value . '.php';
                foreach ([...array_map(static fn (string $d): string => $d . '/' . $langue->value . '.php', $extensions), $fichier] as $ajout) {
                    $catalogue = is_file($ajout) ? [...$catalogue, ...require $ajout] : $catalogue;
                }
                $catalogues[$langue->value] = $catalogue;
            }

            return new Translator($catalogues, !$config->isProduction(), Resolve::get($c, LoggerInterface::class));
        });

        // Thème de repli : APP_THEME, sinon le premier thème complet du site ; à
        // défaut, les gabarits neutres du cœur.
        $repli = FrontTheme::base($sitePath . '/themes/front', $env->getOptional('APP_THEME'));
        $c->set(ThemeRegistry::class, static fn (): ThemeRegistry => new ThemeRegistry($sitePath . '/themes', CoreMigrations::VERSION));
        $c->set(FrontTheme::class, static fn (Container $c): FrontTheme
            => new FrontTheme(Resolve::get($c, SettingRepository::class), Resolve::get($c, ThemeRegistry::class), $repli));

        // Gabarits en couches : extensions actives, site, thème de repli, cœur.
        // Le thème choisi passe devant, pour les seuls gabarits publics.
        $c->set(View::class, static function (Container $c) use ($sitePath, $repli, $coeur): View {
            $view = new View(
                new TemplatePaths([
                    $sitePath . '/templates',
                    ...($repli === '' ? [] : [$sitePath . '/themes/front/' . $repli . '/templates']),
                    ...Resolve::get($c, Hooks::class)->templateDirectories(),
                    $coeur . '/templates',
                ]),
                Resolve::get($c, UrlGenerator::class),
                Resolve::get($c, Translator::class),
                static fn (): ?string => Resolve::get($c, FrontTheme::class)->templatesDirectory(),
            );
            // Identité du site (Paramètres › Global), commune à tous les gabarits.
            $view->share('site', static fn (): SiteIdentity => Resolve::get($c, SiteIdentityProvider::class)->get());
            $view->share('blockTypes', static fn (): BlockRegistry => Resolve::get($c, BlockRegistry::class));
            $view->share('homeBlocks', static fn (): HomeBlocks => Resolve::get($c, HomeBlocks::class));
            $view->share('feuillesExtensions', static fn (): array => Resolve::get($c, Hooks::class)->publicStyles());
            $view->share('scriptsExtensions', static fn (): array => Resolve::get($c, Hooks::class)->publicScripts());
            $view->share('outilsEntete', static fn (): array => Resolve::get($c, Hooks::class)->headerTools());
            foreach (Resolve::get($c, Hooks::class)->sharedData() as $nom => $valeur) {
                $view->share($nom, static fn (): mixed => $valeur($c));
            }

            return $view;
        });

        $c->set(SiteIdentityProvider::class, static fn (Container $c): SiteIdentityProvider
            => new SiteIdentityProvider(Resolve::get($c, SettingRepository::class)));
        $c->set(StructuredData::class, static fn (Container $c): StructuredData => new StructuredData(Resolve::get($c, SiteIdentityProvider::class)));

        // Destinations : celles des extensions d'abord, la première étant celle
        // d'un bouton sans cible valable.
        $c->set(LinkDirectory::class, static fn (Container $c): LinkDirectory => new LinkDirectory((static function () use ($c): \Generator {
            yield from new Contributions($c, LinkTargets::class);
            yield new SiteLinks(
                Resolve::get($c, PageRepository::class),
                Resolve::get($c, PostRepository::class),
                Resolve::get($c, ClockInterface::class),
            );
        })()));
        $c->set(CtaLinker::class, static fn (Container $c): CtaLinker => new CtaLinker(
            Resolve::get($c, UrlGenerator::class),
            Resolve::get($c, LinkDirectory::class),
            Resolve::get($c, HomeSectionForm::class),
        ));

        $c->set(Chrome::class, static fn (Container $c): Chrome => new Chrome(
            $config,
            Resolve::get($c, ClockInterface::class),
            Resolve::get($c, Csrf::class),
            Resolve::get($c, SettingRepository::class),
            new MenuRenderer(Resolve::get($c, UrlGenerator::class), Resolve::get($c, Translator::class), Resolve::get($c, LinkDirectory::class)),
            Resolve::get($c, LinkDirectory::class),
            new Contributions($c, PageContext::class),
            $matomo,
        ));
        $c->set(PlacedBlocks::class, static fn (Container $c): PlacedBlocks => new PlacedBlocks(
            Resolve::get($c, ContentBlockRepository::class),
            Resolve::get($c, MediaRepository::class),
            Resolve::get($c, BlockRegistry::class),
        ));
        $c->set(HomeBlocks::class, static fn (Container $c): HomeBlocks => new HomeBlocks(
            Resolve::get($c, SettingRepository::class),
            Resolve::get($c, MediaRepository::class),
            Resolve::get($c, PostRepository::class),
            Resolve::get($c, ClockInterface::class),
            Resolve::get($c, UrlGenerator::class),
            Resolve::get($c, CtaLinker::class),
            Resolve::get($c, Translator::class),
            Resolve::get($c, HomeSections::class),
            new Contributions($c, HomeBlockData::class),
        ));
        $c->set(PageView::class, static fn (Container $c): PageView => new PageView(
            Resolve::get($c, View::class),
            Resolve::get($c, Chrome::class),
            Resolve::get($c, PageRepository::class),
            Resolve::get($c, UrlGenerator::class),
            Resolve::get($c, MediaRepository::class),
            Resolve::get($c, BlockRegistry::class),
            Resolve::get($c, SectionRegistry::class),
            Resolve::get($c, TemplateApplication::class),
            Resolve::get($c, ContactFormView::class),
            Resolve::get($c, HomeBlocks::class),
            Resolve::get($c, SettingRepository::class),
            Resolve::get($c, CtaLinker::class),
            Resolve::get($c, Translator::class),
            Resolve::get($c, HomeSections::class),
        ));
    }

    private static function contact(Container $c, Config $config, Env $env): void
    {
        $c->set(Validator::class, static fn (): Validator => new Validator());
        $c->set(FormTimestamp::class, static fn (Container $c): FormTimestamp
            => new FormTimestamp($config->securityPepper, Resolve::get($c, ClockInterface::class)));
        $c->set(SpamGuard::class, static fn (Container $c): SpamGuard
            => new SpamGuard(Resolve::get($c, FormTimestamp::class), Resolve::get($c, Throttle::class), new SpamHeuristics()));
        $c->set(ContactFormView::class, static fn (Container $c): ContactFormView => new ContactFormView(
            Resolve::get($c, UrlGenerator::class),
            Resolve::get($c, FormTimestamp::class),
            Resolve::get($c, Chrome::class),
        ));

        $c->set(SiteContact::class, static fn (Container $c): SiteContact => new SiteContact(
            $env,
            Resolve::get($c, SiteIdentityProvider::class),
            static function () use ($c): array {
                foreach (new Contributions($c, ContactDetails::class) as $details) {
                    $contact = $details->contactDetails();
                    if ($contact['name'] !== '' || $contact['email'] !== '') {
                        return $contact;
                    }
                }

                return ['name' => '', 'email' => ''];
            },
        ));
        // Courrier sortant, par le client SMTP du cœur (variables MAIL_*).
        $c->set(EmailSender::class, static fn (Container $c): EmailSender => new SiteSender(
            MailerFactory::forSite(
                $env,
                Resolve::get($c, SiteContact::class)->senderAddress(),
                Resolve::get($c, ClockInterface::class),
                Resolve::get($c, RandomInterface::class),
            ),
            Resolve::get($c, SiteContact::class)->senderAddress(),
            Resolve::get($c, SiteContact::class)->senderName(),
        ));
        $c->set(ContactMailer::class, static fn (Container $c): ContactMailer => new ContactMailer(
            Resolve::get($c, View::class),
            Resolve::get($c, EmailSender::class),
            Resolve::get($c, SiteContact::class)->email(),
            Resolve::get($c, SiteContact::class)->name(),
        ));
    }

    /**
     * Le site statique vit dans public/static/site (servi par la réécriture du
     * .htaccess) ; STATIC_DIR le déplace, pour les tests notamment.
     */
    private static function staticSite(Container $c, Config $config, Env $env, string $sitePath, ?MatomoConfig $matomo): void
    {
        $dossier = $env->getOptional('STATIC_DIR', '') ?? '';

        $c->set(SecurityHeaders::class, static fn (Container $c): SecurityHeaders
            => new SecurityHeaders($config, Resolve::get($c, RandomInterface::class), $matomo));
        $c->set(StaticDirectory::class, static fn (): StaticDirectory
            => new StaticDirectory($dossier !== '' ? $dossier : $sitePath . '/public/static/site'));
        $c->set(GenerationStore::class, static fn (Container $c): GenerationStore
            => new SettingsGenerationStore(Resolve::get($c, SettingRepository::class), Resolve::get($c, SettingsAdminRepository::class)));
        $c->set(Invalidator::class, static fn (Container $c): Invalidator => new FileInvalidator(
            Resolve::get($c, StaticDirectory::class),
            Resolve::get($c, GenerationStore::class),
            Resolve::get($c, ClockInterface::class),
        ));
        $c->set(PublicPages::class, static fn (Container $c): PublicPages => new EditorialPages(
            Resolve::get($c, PageRepository::class),
            Resolve::get($c, PostRepository::class),
            Resolve::get($c, ClockInterface::class),
            new Contributions($c, PublicPages::class),
        ));
        $c->set(PageCatalog::class, static fn (Container $c): PageCatalog
            => new SitePageCatalog(Resolve::get($c, UrlGenerator::class), Resolve::get($c, PublicPages::class)));
        $c->set(Generator::class, static fn (Container $c): Generator => new Generator(
            static fn (): Kernel => Resolve::get($c, Kernel::class),
            Resolve::get($c, PageCatalog::class),
            Resolve::get($c, StaticDirectory::class),
            Resolve::get($c, GenerationStore::class),
            Resolve::get($c, SecurityHeaders::class),
            Resolve::get($c, ClockInterface::class),
            new PageAnalyzer($sitePath . '/public'),
        ));
    }

    private static function frontControllers(Container $c, Config $config, string $sitePath): void
    {
        $c->set(DocumentStore::class, static fn (Container $c): DocumentStore
            => new DocumentStore($sitePath . '/storage', Resolve::get($c, RandomInterface::class)));
        $c->set(Front\DocumentController::class, static fn (Container $c): Front\DocumentController
            => new Front\DocumentController(Resolve::get($c, PageRepository::class), Resolve::get($c, DocumentStore::class)));
        $c->set(Front\HomeController::class, static fn (Container $c): Front\HomeController => new Front\HomeController(
            Resolve::get($c, PageRepository::class),
            Resolve::get($c, PageView::class),
            Resolve::get($c, HomeBlocks::class),
            Resolve::get($c, Chrome::class),
            Resolve::get($c, UrlGenerator::class),
            Resolve::get($c, StructuredData::class),
        ));
        $c->set(Front\PageController::class, static fn (Container $c): Front\PageController
            => new Front\PageController(Resolve::get($c, PageRepository::class), Resolve::get($c, PageView::class)));
        $c->set(Front\BlogController::class, static fn (Container $c): Front\BlogController => new Front\BlogController(
            Resolve::get($c, PageView::class),
            Resolve::get($c, PageRepository::class),
            Resolve::get($c, PostRepository::class),
            Resolve::get($c, MediaRepository::class),
            Resolve::get($c, UrlGenerator::class),
            Resolve::get($c, ClockInterface::class),
            Resolve::get($c, StructuredData::class),
        ));
        $c->set(Front\ContactController::class, static fn (Container $c): Front\ContactController => new Front\ContactController(
            Resolve::get($c, PageView::class),
            Resolve::get($c, PageRepository::class),
            Resolve::get($c, ContactMessageRepository::class),
            Resolve::get($c, SpamGuard::class),
            Resolve::get($c, ContactMailer::class),
            Resolve::get($c, Validator::class),
            Resolve::get($c, UrlGenerator::class),
            Resolve::get($c, LoggerInterface::class),
            Resolve::get($c, ClockInterface::class),
            $config->securityPepper,
            new Contributions($c, ContactSubjects::class),
            new Contributions($c, ContactListener::class),
        ));
        $c->set(Front\SitemapController::class, static fn (Container $c): Front\SitemapController
            => new Front\SitemapController(Resolve::get($c, UrlGenerator::class), Resolve::get($c, PublicPages::class)));
        $c->set(Front\StateController::class, static fn (Container $c): Front\StateController => new Front\StateController(
            Resolve::get($c, Csrf::class),
            new DuePublications(Resolve::get($c, GenerationStore::class), Resolve::get($c, PageRepository::class), Resolve::get($c, Invalidator::class)),
            new Contributions($c, VisitorState::class),
        ));
    }

    private static function adminControllers(Container $c): void
    {
        $c->set(PageController::class, static fn (Container $c): PageController => new PageController(
            Resolve::get($c, AdminPages::class),
            Resolve::get($c, PageAdminRepository::class),
            Resolve::get($c, TranslationInput::class),
            Resolve::get($c, CoverUpload::class),
            Resolve::get($c, DocumentStore::class),
            Resolve::get($c, PageComposer::class),
            Resolve::get($c, PageSlugs::class),
            Resolve::get($c, SlugHistory::class),
            Resolve::get($c, SectionRegistry::class),
            Resolve::get($c, BlockShelf::class),
            Resolve::get($c, SettingRepository::class),
            Resolve::get($c, SettingsAdminRepository::class),
            Resolve::get($c, HomeSections::class),
            Resolve::get($c, UrlGenerator::class),
        ));
        $c->set(HomeSectionController::class, static fn (Container $c): HomeSectionController => new HomeSectionController(
            Resolve::get($c, AdminPages::class),
            Resolve::get($c, SettingRepository::class),
            Resolve::get($c, SettingsAdminRepository::class),
            Resolve::get($c, CoverUpload::class),
            Resolve::get($c, PageAdminRepository::class),
            Resolve::get($c, HomeSections::class),
            Resolve::get($c, HomeSectionForm::class),
            Resolve::get($c, LinkDirectory::class),
            new Contributions($c, HomeBlockData::class),
        ));
        $c->set(MenuController::class, static fn (Container $c): MenuController => new MenuController(
            Resolve::get($c, AdminPages::class),
            Resolve::get($c, SettingRepository::class),
            Resolve::get($c, SettingsAdminRepository::class),
            Resolve::get($c, LinkDirectory::class),
        ));
        $c->set(MessageController::class, static fn (Container $c): MessageController => new MessageController(
            Resolve::get($c, AdminPages::class),
            Resolve::get($c, ContactMessageRepository::class),
            new Contributions($c, ContactSubjects::class),
        ));
        $c->set(HistoryController::class, static fn (Container $c): HistoryController => new HistoryController(
            Resolve::get($c, AdminPages::class),
            Resolve::get($c, RevisionRepository::class),
            Resolve::get($c, SettingsAdminRepository::class),
            Resolve::get($c, ContentBlockRepository::class),
            Resolve::get($c, PageAdminRepository::class),
            Resolve::get($c, TemplateEditor::class),
            Resolve::get($c, PageSlugs::class),
            Resolve::get($c, HomeSections::class),
            Resolve::get($c, Hooks::class)->settingTitles(),
        ));
        $c->set(TemplateController::class, static fn (Container $c): TemplateController => new TemplateController(
            Resolve::get($c, AdminPages::class),
            Resolve::get($c, TemplateRepository::class),
            Resolve::get($c, TemplateEditor::class),
            Resolve::get($c, SectionRegistry::class),
            Resolve::get($c, BlockShelf::class),
        ));
        $c->set(ContentBlockController::class, static fn (Container $c): ContentBlockController => new ContentBlockController(
            Resolve::get($c, AdminPages::class),
            Resolve::get($c, ContentBlockRepository::class),
            Resolve::get($c, BlockSanitizer::class),
            Resolve::get($c, BlockRegistry::class),
            Resolve::get($c, BlockShelf::class),
            Resolve::get($c, CoverUpload::class),
            Resolve::get($c, MediaRepository::class),
        ));
        $c->set(GlobalController::class, static fn (Container $c): GlobalController => new GlobalController(
            Resolve::get($c, AdminPages::class),
            Resolve::get($c, SettingRepository::class),
            Resolve::get($c, SettingsAdminRepository::class),
        ));
        $c->set(MapController::class, static fn (Container $c): MapController => new MapController(
            Resolve::get($c, AdminPages::class),
            Resolve::get($c, SettingRepository::class),
            Resolve::get($c, SettingsAdminRepository::class),
        ));
        $c->set(ThemeController::class, static fn (Container $c): ThemeController => new ThemeController(
            Resolve::get($c, AdminPages::class),
            Resolve::get($c, AdminSession::class),
            Resolve::get($c, ThemeRegistry::class),
            Resolve::get($c, FrontTheme::class),
            Resolve::get($c, SettingsAdminRepository::class),
            Resolve::get($c, SessionInterface::class),
        ));
        $c->set(ExtensionController::class, static fn (Container $c): ExtensionController => new ExtensionController(
            Resolve::get($c, AdminPages::class),
            Resolve::get($c, AdminSession::class),
            Resolve::get($c, ExtensionManager::class),
            Resolve::get($c, SessionInterface::class),
            Resolve::get($c, PDO::class),
        ));
        $c->set(EcoIndexController::class, static fn (Container $c): EcoIndexController
            => new EcoIndexController(Resolve::get($c, AdminPages::class), Resolve::get($c, GenerationStore::class)));
        $c->set(GenerationController::class, static fn (Container $c): GenerationController
            => new GenerationController(Resolve::get($c, AdminPages::class), Resolve::get($c, Generator::class)));
    }
}
