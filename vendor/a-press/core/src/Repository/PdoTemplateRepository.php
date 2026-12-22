<?php

declare(strict_types=1);

namespace APress\Core\Repository;

use APress\Core\Composition\Composition;
use APress\Core\Composition\Template;
use APress\Core\Composition\TemplateKind;
use APress\Core\Composition\TemplateNotFound;
use APress\Core\Composition\TemplateRepository;
use DateTimeImmutable;
use DateTimeZone;
use PDO;
use Throwable;

/**
 * Templates de page (migration core 0003_templates).
 *
 * Les interdits (template livrée, archivée) sont dits par l'entité, et répétés
 * dans la requête : deux écrans ouverts en même temps ne les contournent pas.
 */
final class PdoTemplateRepository implements TemplateRepository
{
    private const SELECT = 'SELECT t.id, t.code, t.title, t.kind, t.archived_at, c.nodes
        FROM core_templates t
        LEFT JOIN core_template_compositions c ON c.template_id = t.id AND c.locale = :locale';

    public function __construct(private readonly PDO $pdo, private readonly string $referenceLocale = 'fr')
    {
    }

    public function active(): array
    {
        return $this->select(' WHERE t.archived_at IS NULL ORDER BY t.code IS NULL, IF(t.code IS NULL, t.title, NULL), t.id');
    }

    public function archived(): array
    {
        return $this->select(' WHERE t.archived_at IS NOT NULL ORDER BY t.title, t.id');
    }

    public function find(int $id): ?Template
    {
        return $this->select(' WHERE t.id = :id', ['id' => $id])[0] ?? null;
    }

    public function defaultFor(TemplateKind $kind): Template
    {
        // Le code de la template par défaut est celui du type ; « Actus », de type
        // rubrique elle aussi, se choisit à la main.
        return $this->select(' WHERE t.code = :code', ['code' => $kind->value])[0]
            ?? throw new TemplateNotFound('Template livrée absente : ' . $kind->value);
    }

    public function create(string $title, TemplateKind $kind, array $composition, DateTimeImmutable $now): int
    {
        return $this->transaction(function () use ($title, $kind, $composition, $now): int {
            $this->execute(
                'INSERT INTO core_templates (title, kind, created_at, updated_at) VALUES (:title, :kind, :now, :now2)',
                ['title' => $title, 'kind' => $kind->value, 'now' => self::date($now), 'now2' => self::date($now)],
            );
            $id = (int) $this->pdo->lastInsertId();
            $this->saveComposition($id, $composition);

            return $id;
        });
    }

    public function update(int $id, string $title, array $composition, DateTimeImmutable $now): void
    {
        $this->transaction(function () use ($id, $title, $composition, $now): int {
            $this->locked($id)->assertEditable();
            $this->execute(
                'UPDATE core_templates SET title = :title, updated_at = :now WHERE id = :id AND archived_at IS NULL',
                ['title' => $title, 'now' => self::date($now), 'id' => $id],
            );
            $this->saveComposition($id, $composition);

            return $id;
        });
    }

    public function archive(int $id, DateTimeImmutable $now): void
    {
        $this->get($id)->assertArchivable();
        $this->execute(
            'UPDATE core_templates SET archived_at = :now, updated_at = :now2
             WHERE id = :id AND code IS NULL AND archived_at IS NULL',
            ['now' => self::date($now), 'now2' => self::date($now), 'id' => $id],
        );
    }

    public function restore(int $id, DateTimeImmutable $now): void
    {
        $this->get($id);
        $this->execute(
            'UPDATE core_templates SET archived_at = NULL, updated_at = :now WHERE id = :id',
            ['now' => self::date($now), 'id' => $id],
        );
    }

    public function delete(int $id): void
    {
        $this->get($id)->assertDeletable();
        $this->execute(
            'DELETE FROM core_templates WHERE id = :id AND code IS NULL AND archived_at IS NOT NULL',
            ['id' => $id],
        );
    }

    private function get(int $id): Template
    {
        return $this->find($id) ?? throw new TemplateNotFound('Template inconnue.');
    }

    /** Relit la template en la verrouillant jusqu'à la fin de la transaction. */
    private function locked(int $id): Template
    {
        return $this->select(' WHERE t.id = :id FOR UPDATE', ['id' => $id])[0]
            ?? throw new TemplateNotFound('Template inconnue.');
    }

    /**
     * @param list<array<string, mixed>> $composition
     */
    private function saveComposition(int $id, array $composition): void
    {
        $this->execute(
            'INSERT INTO core_template_compositions (template_id, locale, nodes) VALUES (:id, :locale, :nodes)
             ON DUPLICATE KEY UPDATE nodes = VALUES(nodes)',
            [
                'id' => $id,
                'locale' => $this->referenceLocale,
                'nodes' => json_encode($composition, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            ],
        );
    }

    /**
     * @param array<string, int|string> $parameters
     * @return list<Template>
     */
    private function select(string $suite, array $parameters = []): array
    {
        $statement = $this->pdo->prepare(self::SELECT . $suite);
        $statement->execute(['locale' => $this->referenceLocale, ...$parameters]);

        /** @var list<array{id: int|string, code: string|null, title: string, kind: string, archived_at: string|null, nodes: string|null}> $rows */
        $rows = $statement->fetchAll(PDO::FETCH_ASSOC);

        return array_map(self::hydrate(...), $rows);
    }

    /**
     * @param array{id: int|string, code: string|null, title: string, kind: string, archived_at: string|null, nodes: string|null} $row
     */
    private static function hydrate(array $row): Template
    {
        $nodes = json_decode($row['nodes'] ?? '[]', true);

        return new Template(
            (int) $row['id'],
            $row['title'],
            TemplateKind::from($row['kind']),
            Composition::fromStored(is_array($nodes) ? $nodes : []),
            $row['code'],
            $row['archived_at'] === null ? null : new DateTimeImmutable($row['archived_at'], new DateTimeZone('UTC')),
        );
    }

    /**
     * @param array<string, int|string> $parameters
     */
    private function execute(string $sql, array $parameters): void
    {
        $this->pdo->prepare($sql)->execute($parameters);
    }

    /**
     * Dans la transaction de l'appelant s'il en a ouvert une.
     *
     * @param callable(): int $operation
     */
    private function transaction(callable $operation): int
    {
        if ($this->pdo->inTransaction()) {
            return $operation();
        }

        $this->pdo->beginTransaction();

        try {
            $result = $operation();
            $this->pdo->commit();

            return $result;
        } catch (Throwable $exception) {
            $this->pdo->rollBack();

            throw $exception;
        }
    }

    private static function date(DateTimeImmutable $date): string
    {
        return $date->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
    }
}
