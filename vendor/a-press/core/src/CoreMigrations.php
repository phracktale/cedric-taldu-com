<?php

declare(strict_types=1);

namespace APress\Core;

use PDO;

/**
 * Migrations livrées par le cœur lui-même (table des extensions…).
 *
 * Elles s'appliquent dans la portée « core », avant celles du site : un site
 * ne crée jamais lui-même une table du cœur, et une mise à jour du cœur qui
 * ajoute une table la livre ici.
 */
final class CoreMigrations
{
    public const SCOPE = 'core';
    public const VERSION = '0.24.0';

    public static function directory(): string
    {
        return dirname(__DIR__) . '/migrations';
    }

    public static function migrator(PDO $pdo, ClockInterface $clock): Migrator
    {
        return new Migrator($pdo, self::directory(), $clock, self::SCOPE);
    }

    /**
     * Tables du socle d'administration (comptes, audit, limitation de débit…),
     * portée « core-admin ». OPTIONNEL : un site neuf les joue, avant les
     * siennes ; un site qui possède déjà ces tables (cedrictaldu) les ADOPTE
     * (adoptShared) : même schéma, inscrit sans être exécuté.
     */
    public static function adminMigrator(PDO $pdo, ClockInterface $clock): Migrator
    {
        return new Migrator($pdo, dirname(__DIR__) . '/migrations-admin', $clock, self::SCOPE . '-admin');
    }

    /**
     * Tables du socle de contenu (réglages, médias, redirections), portée
     * « core-socle ». Mêmes règles que le jeu d'administration.
     */
    public static function socleMigrator(PDO $pdo, ClockInterface $clock): Migrator
    {
        return new Migrator($pdo, dirname(__DIR__) . '/migrations-socle', $clock, self::SCOPE . '-socle');
    }

    /**
     * Tables du site éditorial (pages, blocs, historique, messages), portée
     * « core-editorial ». Après les deux autres, dont elles dépendent.
     */
    public static function editorialMigrator(PDO $pdo, ClockInterface $clock): Migrator
    {
        return new Migrator($pdo, dirname(__DIR__) . '/migrations-editorial', $clock, self::SCOPE . '-editorial');
    }

    /**
     * Installe les trois jeux facultatifs, ou les adopte quand le site possède
     * déjà ces tables. À appeler APRÈS les migrations du site, pour comparer
     * un schéma à jour.
     *
     * @return array{adopted: list<string>, applied: list<string>}
     *
     * @throws Exception\AdoptionRefused
     */
    public static function adoptShared(PDO $pdo, ClockInterface $clock): array
    {
        $report = ['adopted' => [], 'applied' => []];

        foreach ([self::adminMigrator(...), self::socleMigrator(...), self::editorialMigrator(...)] as $migrator) {
            $set = $migrator($pdo, $clock)->adopt();
            $report['adopted'] = [...$report['adopted'], ...$set['adopted']];
            $report['applied'] = [...$report['applied'], ...$set['applied']];
        }

        return $report;
    }
}
