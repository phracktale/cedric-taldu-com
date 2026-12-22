<?php

declare(strict_types=1);

namespace Tests\Support\Factory;

use PDO;

/**
 * Page libre, publiée, avec sa composition.
 */
final class PageFactory
{
    /** @var array<string, array{slug: string, title: string, body: string|null}> */
    private array $translations = [];
    private string $kind = 'page';
    private ?int $parent = null;
    private int $position = 0;

    /** @var list<string> */
    private array $sections = ['header', 'body'];

    public function __construct(private readonly PDO $pdo)
    {
    }

    /**
     * @param list<string> $sections
     */
    public function ofKind(string $kind, array $sections): self
    {
        $this->kind = $kind;
        $this->sections = $sections;

        return $this;
    }

    public function under(int $parent, int $position = 0): self
    {
        $this->parent = $parent;
        $this->position = $position;

        return $this;
    }

    public function translated(string $locale, string $slug, string $title, ?string $body = null): self
    {
        $this->translations[$locale] = ['slug' => $slug, 'title' => $title, 'body' => $body];

        return $this;
    }

    public function create(bool $published = true): int
    {
        $this->pdo->prepare(
            'INSERT INTO pages (page_type, parent_id, position, is_published, created_at, updated_at)
             VALUES (:type, :parent, :position, :published, NOW(), NOW())'
        )->execute(['type' => $this->kind, 'parent' => $this->parent, 'position' => $this->position, 'published' => (int) $published]);
        $id = (int) $this->pdo->lastInsertId();

        $blocs = json_encode(array_map(static fn (string $s): array => ['type' => 'field:' . $s], $this->sections), JSON_THROW_ON_ERROR);
        foreach ($this->translations as $locale => $fields) {
            $this->pdo->prepare(
                'INSERT INTO page_translations (page_id, locale, slug, title, body, blocks) VALUES (:id, :locale, :slug, :title, :body, :blocks)'
            )->execute(['id' => $id, 'locale' => $locale, ...$fields, 'blocks' => $blocs]);
        }

        return $id;
    }
}
