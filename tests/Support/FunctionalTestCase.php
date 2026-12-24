<?php

declare(strict_types=1);

namespace Tests\Support;

use APress\Core\Config;
use APress\Core\Container;
use APress\Core\Env;
use APress\Core\Kernel;
use APress\Core\LoggerInterface;
use APress\Core\Request;
use APress\Core\Response;
use APress\Core\SessionInterface;
use PHPUnit\Framework\TestCase;
use Tests\Support\Doubles\ArraySession;
use Tests\Support\Doubles\RecordingLogger;

/**
 * Base des tests fonctionnels.
 *
 * Un test fonctionnel traverse Kernel::handle(Request) et rend une Response.
 * Aucun serveur HTTP n'est demarre, aucune requete reseau n'est emise
 * (tests/CLAUDE.md) : c'est la meme chaine de middlewares et le meme routeur
 * qu'en production, avec la session et le journal doubles.
 */
abstract class FunctionalTestCase extends TestCase
{
    protected RecordingLogger $logger;
    protected ArraySession $session;
    protected Container $container;

    /**
     * Les pages lisent la base : un test fonctionnel a donc besoin d'une
     * connexion, et des memes garanties d'isolement que les tests
     * d'integration — une transaction annulee en tearDown.
     */
    protected \PDO $pdo;

    /** @var array<string, string> */
    private array $env = [];

    /** @var list<\APress\Core\Route>|null table de routes de remplacement */
    private ?array $routes = null;

    /** Géocodeur doublé : près d'Amiens par défaut (voir FakeGeocoder). */
    protected Doubles\FakeGeocoder $geocodeur;

    /** @var array<string, callable(Container): object> services supplementaires */
    private array $services = [];

    protected function setUp(): void
    {
        $this->logger = new RecordingLogger();
        $this->session = new ArraySession();
        $this->geocodeur = new Doubles\FakeGeocoder();

        $this->pdo = DatabaseTestCase::connect();
        DatabaseTestCase::ensureSchemaFor($this->pdo);
        $this->pdo->beginTransaction();
        SiteDeTest::installer($this->pdo);
    }

    protected function tearDown(): void
    {
        if ($this->pdo->inTransaction()) {
            $this->pdo->rollBack();
        }

        self::supprimerDossier($this->dossierStatique());
    }

    /**
     * Dossier du site statique pour ce processus de test : jamais public/static,
     * qu'une invalidation déclenchée par un test viderait sinon.
     */
    protected function dossierStatique(): string
    {
        return sys_get_temp_dir() . '/ct-statique-test-' . getmypid();
    }

    private static function supprimerDossier(string $dossier): void
    {
        if (!is_dir($dossier)) {
            return;
        }

        $elements = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($dossier, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST,
        );
        foreach ($elements as $element) {
            /** @var \SplFileInfo $element */
            $element->isDir() ? rmdir($element->getPathname()) : unlink($element->getPathname());
        }
        rmdir($dossier);
    }

    /**
     * Surcharge de l'environnement, a appeler AVANT la premiere requete.
     *
     * @param array<string, string> $values
     */
    protected function withEnv(array $values): void
    {
        $this->env = [...$this->env, ...$values];
    }

    /**
     * Remplace la table de routes, pour eprouver un comportement du noyau qui
     * n'a pas encore de route reelle — une exception de controleur, par exemple.
     *
     * @param list<\APress\Core\Route> $routes
     */
    protected function withRoutes(array $routes): void
    {
        $this->routes = $routes;
    }

    /**
     * Remplace un service du cablage de production, extensions comprises, ou en
     * ajoute un — le controleur d'un test, par exemple.
     *
     * @param callable(Container): object $factory
     */
    protected function withService(string $id, callable $factory): void
    {
        $this->services[$id] = $factory;
    }

    protected function config(): Config
    {
        return Config::fromEnv($this->testEnv());
    }

    /**
     * Environnement de test, partage par la Config ET par le cablage.
     *
     * Sans ce partage, `withEnv` ne toucherait que la Config, et une variable
     * lue directement dans config/services.php — une cle Stripe, un reglage
     * SMTP — echapperait au test en retombant sur le vrai .env.
     */
    protected function testEnv(): Env
    {
        return Env::fromArray([
            'APP_ENV' => 'preprod',
            'APP_DEBUG' => '0',
            'APP_URL' => 'https://customer.phracktale.com/cedric-taldu',
            'APP_BASE_PATH' => '/cedric-taldu',
            'APP_DEFAULT_LOCALE' => 'fr',
            'APP_LOCALES' => 'fr,en',
            'TRUSTED_PROXIES' => '',
            'SECURITY_PEPPER' => str_repeat('a', 64),
            'STATIC_DIR' => $this->dossierStatique(),
            ...$this->env,
        ]);
    }

    protected function rootPath(): string
    {
        return dirname(__DIR__, 2);
    }

    /**
     * @param array<string, mixed>  $server
     * @param array<string, string> $query
     * @param array<string, string> $post
     * @param array<string, string> $cookies
     */
    /**
     * @param array<string, mixed>  $server
     * @param array<string, string> $query
     * @param array<string, string> $post
     * @param array<string, string> $cookies
     * @param array<string, mixed>  $files structure de $_FILES
     */
    protected function requete(
        string $method,
        string $uri,
        array $server = [],
        array $query = [],
        array $post = [],
        array $cookies = [],
        ?string $body = null,
        array $files = [],
    ): Response {
        $config = $this->config();

        // Un vrai serveur remplit $_GET depuis la chaine de requete de l'URI :
        // le socle de test doit faire de meme, sans quoi « ?serie=piliers »
        // n'aurait aucun effet et les tests de filtre ne prouveraient rien.
        $queryString = parse_url($uri, PHP_URL_QUERY);

        if (is_string($queryString) && $queryString !== '') {
            parse_str($queryString, $fromUri);
            /** @var array<string, string> $fromUri */
            $query = [...$fromUri, ...$query];
        }

        // Comme public/index.php : la construction de la requete peut echouer —
        // un chemin de traversee est refuse la — et cet echec doit produire une
        // reponse, pas une exception. Sans ce filet, le socle de test ne
        // reproduirait pas le comportement reel.
        try {
            $request = Request::fromServer(
                $config,
                [
                    'REQUEST_METHOD' => $method,
                    'REQUEST_URI' => $uri,
                    'REMOTE_ADDR' => '203.0.113.7',
                    ...$server,
                ],
                query: $query,
                post: $post,
                cookies: $cookies,
                body: $body,
                files: $files,
            );
        } catch (\Throwable $exception) {
            return \APress\Core\FailSafeResponse::for($exception, $config);
        }

        /** @var callable(Config, Request, string, Env): Container $build */
        $build = require $this->rootPath() . '/config/services.php';

        // Comme public/index.php : la CONSTRUCTION du conteneur peut echouer —
        // le controle des cles Stripe au demarrage leve la, avant tout
        // traitement (06-securite §7). Cet echec doit produire une reponse 500,
        // pas une exception de test.
        try {
            $this->container = $build($config, $request, $this->rootPath(), $this->testEnv());
            $this->container->instance(LoggerInterface::class, $this->logger);
            $this->container->instance(SessionInterface::class, $this->session);
            // La MEME connexion que les fixtures du test : sans cela, la page ne
            // verrait rien de ce que le test vient d'inserer dans sa transaction.
            $this->container->instance(\PDO::class, $this->pdo);
            // Extensions démarrées d'abord : un service déjà présent dans le conteneur
            // l'emporterait sur les leurs et serait journalisé comme un conflit.
            $this->container->get(\APress\Core\Extension\Hooks::class);
            // Aucun test n'appelle le réseau : le géocodage (BAN) est doublé.
            $this->container->instance(\APress\Boutique\Service\Shipping\Geocoder::class, $this->geocodeur);

            if ($this->routes !== null) {
                $this->container->instance(\APress\Core\Router::class, new \APress\Core\Router($this->routes));
            }

            foreach ($this->services as $id => $factory) {
                $this->container->set($id, $factory);
            }

            $kernel = $this->container->get(Kernel::class);
            self::assertInstanceOf(Kernel::class, $kernel);

            return $kernel->handle($request);
        } catch (\Throwable $exception) {
            return \APress\Core\FailSafeResponse::for($exception, $config);
        }
    }

    /**
     * @param array<string, mixed>  $server
     * @param array<string, string> $cookies
     */
    protected function get(string $uri, array $server = [], array $cookies = []): Response
    {
        return $this->requete('GET', $uri, server: $server, cookies: $cookies);
    }

    /**
     * @param array<string, string> $post
     * @param array<string, mixed>  $server
     */
    protected function post(string $uri, array $post = [], array $server = []): Response
    {
        return $this->requete('POST', $uri, server: $server, post: $post);
    }
}
