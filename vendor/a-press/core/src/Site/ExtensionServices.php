<?php

declare(strict_types=1);

namespace APress\Core\Site;

use APress\Core\ClockInterface;
use APress\Core\Container;
use APress\Core\CoreMigrations;
use APress\Core\Extension\ExtensionManager;
use APress\Core\Extension\Hooks;
use APress\Core\Extension\Manifest;
use APress\Core\Extension\StartupCheck;
use APress\Core\LoggerInterface;
use APress\Core\LogLevel;
use APress\Core\Migrator;
use APress\Core\Repository\PdoExtensionStateStore;
use PDO;

/**
 * Où vivent les extensions d'un site, comment leurs tables s'installent, et
 * comment leurs services rejoignent le conteneur.
 */
final class ExtensionServices
{
    /**
     * Le dossier du site d'abord, puis les paquets a-press/* de Composer.
     *
     * @return list<string>
     */
    public static function directories(string $sitePath): array
    {
        return [$sitePath . '/extensions', $sitePath . '/vendor/a-press'];
    }

    /**
     * Les tables d'une extension s'installent, ou s'adoptent quand le site les
     * possède déjà à l'identique (Migrator::adopt).
     *
     * @param list<string> $directories
     */
    public static function manager(PDO $pdo, array $directories, ClockInterface $clock, LoggerInterface $logger): ExtensionManager
    {
        return new ExtensionManager(
            $directories,
            new PdoExtensionStateStore($pdo),
            static function (Manifest $manifest) use ($pdo, $clock): void {
                (new Migrator($pdo, $manifest->migrationsDirectory(), $clock, $manifest->name))->adopt();
            },
            CoreMigrations::VERSION,
            $clock,
            $logger,
        );
    }

    /**
     * Démarre les extensions actives. Un service d'extension ne remplace jamais
     * un service déjà déclaré : la collision est journalisée, l'entrée ignorée.
     *
     * Les contrôles de démarrage passent en dernier, et leur refus remonte : c'est
     * le seul cas où une extension arrête le site (voir StartupCheck).
     */
    public static function boot(Container $c, Hooks $hooks): Hooks
    {
        Resolve::get($c, ExtensionManager::class)->boot($hooks);

        foreach ($hooks->services() as $id => $factory) {
            if ($c->has($id)) {
                Resolve::get($c, LoggerInterface::class)
                    ->log(LogLevel::Error, 'Service d\'extension ignoré : identifiant déjà pris.', ['service' => $id]);
                continue;
            }
            $c->set($id, $factory);
        }

        foreach ($hooks->contributors(StartupCheck::class) as $id) {
            $check = $c->get($id);
            assert($check instanceof StartupCheck);
            $check->check();
        }

        return $hooks;
    }
}
