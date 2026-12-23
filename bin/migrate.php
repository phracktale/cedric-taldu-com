<?php

/**
 * Application des migrations en attente.
 *
 * Usage :
 *   php bin/migrate.php              applique les migrations manquantes
 *   php bin/migrate.php --status     affiche l'etat sans rien appliquer
 *   php bin/migrate.php --env=test   travaille sur la base de test
 *
 * Emploie le compte de migration (DB_MIGRATION_USER), distinct du compte
 * applicatif qui n'a aucun droit de schema (06-securite §1).
 *
 * Rejoue a chaque deploiement : l'operation est idempotente.
 */

declare(strict_types=1);

use APress\Core\Database;
use APress\Core\CoreMigrations;
use APress\Core\Env;
use APress\Core\Exception\AdoptionRefused;
use APress\Core\Exception\MigrationFailed;
use APress\Core\LoggerInterface;
use APress\Core\LogLevel;
use APress\Core\Migrator;
use APress\Core\Site\ExtensionServices;
use APress\Core\SystemClock;

$root = dirname(__DIR__);

require $root . '/vendor/autoload.php';

/** @var array<string, string> $systemEnvironment */
$systemEnvironment = getenv();
$env = Env::load($root . '/.env', $systemEnvironment);

$arguments = array_slice($argv ?? [], 1);
$useTestDatabase = in_array('--env=test', $arguments, true);
$statusOnly = in_array('--status', $arguments, true);

$database = Database::fromEnv($env, migration: true, useTestDatabase: $useTestDatabase);
$pdo = $database->connect();
$migrator = new Migrator($pdo, $root . '/migrations', new SystemClock());
$coreMigrator = CoreMigrations::migrator($pdo, new SystemClock());

fwrite(STDOUT, sprintf('Base : %s@%s/%s%s', $database->user, $database->host, $database->name, PHP_EOL));

if ($statusOnly) {
    $sharedStatus = [
        ...CoreMigrations::adminMigrator($pdo, new SystemClock())->status(),
        ...CoreMigrations::socleMigrator($pdo, new SystemClock())->status(),
        ...CoreMigrations::editorialMigrator($pdo, new SystemClock())->status(),
    ];
    foreach ([...$coreMigrator->status(), ...$migrator->status(), ...$sharedStatus] as $filename => $appliedAt) {
        fwrite(STDOUT, sprintf(
            '  [%s] %s%s',
            $appliedAt === null ? ' ' : 'x',
            $filename,
            $appliedAt === null ? '' : ' — ' . $appliedAt
        ));
        fwrite(STDOUT, PHP_EOL);
    }

    exit(0);
}

try {
    // Le cœur d'abord : ses tables (core_extensions…) ne dépendent pas du site.
    $applied = [...$coreMigrator->migrate(), ...$migrator->migrate()];
    // Puis les tables que le cœur partage avec les autres sites : celui-ci les
    // possède déjà, elles sont adoptées sans être touchées (spec 13 §4.2).
    $shared = CoreMigrations::adoptShared($pdo, new SystemClock());
    $applied = [...$applied, ...$shared['applied']];
    // Enfin celles des extensions actives, dépendances d'abord.
    $clock = new SystemClock();
    // Une extension ignorée se dit ici, pas dans le journal du site.
    $journal = new class implements LoggerInterface {
        public function log(LogLevel $level, string $message, array $context = []): string
        {
            fwrite(STDERR, $message . ' ' . json_encode($context, JSON_UNESCAPED_UNICODE) . PHP_EOL);

            return '';
        }
    };
    $extensions = ExtensionServices::manager($pdo, ExtensionServices::directories($root), $clock, $journal)->migrateActive();
} catch (AdoptionRefused $exception) {
    fwrite(STDERR, $exception->getMessage() . PHP_EOL);

    exit(1);
} catch (MigrationFailed $exception) {
    fwrite(STDERR, $exception->getMessage() . PHP_EOL);
    fwrite(STDERR, 'Cause : ' . ($exception->getPrevious()?->getMessage() ?? 'inconnue') . PHP_EOL);

    exit(1);
}

foreach ($shared['adopted'] as $filename) {
    fwrite(STDOUT, '  adoptée : ' . $filename . ' (tables déjà en place, vérifiées)' . PHP_EOL);
}

fwrite(STDOUT, '  extensions à jour : ' . ($extensions === [] ? 'aucune' : implode(', ', $extensions)) . PHP_EOL);

if ($applied === []) {
    fwrite(STDOUT, 'Aucune migration en attente.' . PHP_EOL);

    exit(0);
}

foreach ($applied as $filename) {
    fwrite(STDOUT, '  appliquée : ' . $filename . PHP_EOL);
}

fwrite(STDOUT, sprintf('%d migration(s) appliquée(s).%s', count($applied), PHP_EOL));

exit(0);
