<?php

declare(strict_types=1);

namespace APress\Core\Repository;

use PDO;

/**
 * Compare les tables présentes à celles qu'un fichier SQL construirait.
 *
 * La comparaison ne lit pas le SQL : elle le fait exécuter par le serveur dans
 * des tables de référence vides, préfixées, retirées aussitôt. MySQL et MariaDB
 * écrivent différemment un même schéma ; ici, les deux côtés passent toujours
 * par le même moteur.
 *
 * Le SQL reçu est celui des migrations livrées, jamais une saisie.
 */
final class SchemaRepository
{
    private const PREFIX = 'apress_ref_';

    private const CREATE = '/CREATE\s+TABLE\s+(?:IF\s+NOT\s+EXISTS\s+)?`?(\w+)`?\s*\(.*?\)\s*ENGINE\s*=[^;]*;/is';

    private const TABLE = <<<'SQL'
        SELECT engine AS moteur, table_collation AS tri
        FROM information_schema.tables
        WHERE table_schema = DATABASE() AND table_name = :t
        SQL;

    private const COLUMNS = <<<'SQL'
        SELECT column_name AS nom, column_type AS type, is_nullable AS vide,
               COALESCE(column_default, '(aucun)') AS defaut, extra AS extra, COALESCE(collation_name, '') AS tri
        FROM information_schema.columns
        WHERE table_schema = DATABASE() AND table_name = :t
        SQL;

    private const INDEXES = <<<'SQL'
        SELECT index_name AS nom, non_unique AS multiple, column_name AS colonne, COALESCE(sub_part, '') AS partie
        FROM information_schema.statistics
        WHERE table_schema = DATABASE() AND table_name = :t
        ORDER BY index_name, seq_in_index
        SQL;

    private const FOREIGN_KEYS = <<<'SQL'
        SELECT k.constraint_name AS nom, k.column_name AS colonne, k.referenced_table_name AS cible,
               k.referenced_column_name AS cle, r.delete_rule AS suppression, r.update_rule AS modification
        FROM information_schema.key_column_usage k
        JOIN information_schema.referential_constraints r
          ON r.constraint_schema = k.constraint_schema
         AND r.constraint_name = k.constraint_name
         AND r.table_name = k.table_name
        WHERE k.table_schema = DATABASE() AND k.table_name = :t
        ORDER BY k.constraint_name, k.ordinal_position
        SQL;

    public function __construct(private readonly PDO $pdo)
    {
    }

    /**
     * @return list<string> tables que ce SQL crée
     */
    public function tablesCreatedBy(string $sql): array
    {
        return array_keys($this->creations($sql));
    }

    /**
     * @param  list<string> $tables
     * @return list<string> celles qui existent déjà
     */
    public function existing(array $tables): array
    {
        $statement = $this->pdo->query(
            'SELECT table_name AS nom FROM information_schema.tables WHERE table_schema = DATABASE()'
        );
        $present = $statement === false ? [] : $statement->fetchAll(PDO::FETCH_COLUMN);

        return array_values(array_intersect($tables, $present));
    }

    /**
     * @return list<string> une phrase par écart ; vide si tout est identique
     */
    public function differencesWith(string $sql): array
    {
        $creations = $this->creations($sql);
        $tables = array_keys($creations);
        $missing = array_values(array_diff($tables, $this->existing($tables)));

        if ($missing !== []) {
            return array_map(static fn (string $table): string => sprintf('table %s absente', $table), $missing);
        }

        $differences = [];

        try {
            $this->dropReferences($tables);

            foreach ($creations as $statement) {
                $this->pdo->exec($this->asReference($statement, $tables));
            }

            foreach ($tables as $table) {
                $differences = [...$differences, ...self::compare(
                    $table,
                    $this->describe(self::PREFIX . $table),
                    $this->describe($table),
                )];
            }
        } finally {
            $this->dropReferences($tables);
        }

        return $differences;
    }

    /**
     * @return array<string, string> table => instruction CREATE TABLE
     */
    private function creations(string $sql): array
    {
        $sql = (string) preg_replace('/^\s*--.*$|\s--\s.*$/m', '', $sql);
        preg_match_all(self::CREATE, $sql, $matches, PREG_SET_ORDER);

        $creations = [];
        foreach ($matches as $match) {
            $creations[$match[1]] = $match[0];
        }

        return $creations;
    }

    /**
     * @param list<string> $tables tables du même fichier, seules à être renommées
     */
    private function asReference(string $statement, array $tables): string
    {
        $names = implode('|', array_map(static fn (string $t): string => preg_quote($t, '/'), $tables));

        return (string) preg_replace(
            [
                '/(CREATE\s+TABLE\s+)(?:IF\s+NOT\s+EXISTS\s+)?`?(' . $names . ')`?(?=\s*\()/i',
                '/(REFERENCES\s+)`?(' . $names . ')`?(?=\s*\()/i',
                '/(CONSTRAINT\s+)`?(\w+)`?/i',
            ],
            '$1`' . self::PREFIX . '$2`',
            $statement,
        );
    }

    /**
     * @param list<string> $tables
     */
    private function dropReferences(array $tables): void
    {
        // Ordre inverse de création : une table qui en référence une autre part d'abord.
        foreach (array_reverse($tables) as $table) {
            $this->pdo->exec('DROP TABLE IF EXISTS `' . self::PREFIX . $table . '`');
        }
    }

    /**
     * @return array<string, string> élément du schéma => sa définition
     */
    private function describe(string $table): array
    {
        $schema = [];

        foreach ($this->rows(self::TABLE, $table) as $row) {
            $schema['table'] = implode(' ', $row);
        }

        foreach ($this->rows(self::COLUMNS, $table) as $row) {
            $schema['colonne ' . $row['nom']] = implode(' | ', array_slice($row, 1));
        }

        foreach ($this->rows(self::INDEXES, $table) as $row) {
            $key = 'index ' . self::withoutPrefix($row['nom']);
            $schema[$key] = ($schema[$key] ?? '') . '(' . implode(' ', array_slice($row, 1)) . ')';
        }

        foreach ($this->rows(self::FOREIGN_KEYS, $table) as $row) {
            $key = 'clé étrangère ' . self::withoutPrefix($row['nom']);
            $schema[$key] = ($schema[$key] ?? '')
                . '(' . implode(' ', array_map(self::withoutPrefix(...), array_slice($row, 1))) . ')';
        }

        return $schema;
    }

    /**
     * @return list<array<string, string>>
     */
    private function rows(string $sql, string $table): array
    {
        $statement = $this->pdo->prepare($sql);
        $statement->execute(['t' => $table]);
        $rows = [];

        /** @var array<string, string|int|null> $row */
        foreach ($statement->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $rows[] = array_map(strval(...), $row);
        }

        return $rows;
    }

    /**
     * @param  array<string, string> $expected
     * @param  array<string, string> $actual
     * @return list<string>
     */
    private static function compare(string $table, array $expected, array $actual): array
    {
        $differences = [];

        foreach ($expected + $actual as $element => $_) {
            $label = str_starts_with($element, 'colonne ')
                ? 'colonne ' . $table . '.' . substr($element, 8)
                : $element . ' de ' . $table;

            if (!isset($actual[$element])) {
                $differences[] = $label . ' : absent(e)';
            } elseif (!isset($expected[$element])) {
                $differences[] = $label . ' : en trop';
            } elseif ($expected[$element] !== $actual[$element]) {
                $differences[] = sprintf('%s : attendu « %s », trouvé « %s »', $label, $expected[$element], $actual[$element]);
            }
        }

        return $differences;
    }

    private static function withoutPrefix(string $name): string
    {
        return str_starts_with($name, self::PREFIX) ? substr($name, strlen(self::PREFIX)) : $name;
    }
}
