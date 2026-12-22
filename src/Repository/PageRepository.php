<?php

declare(strict_types=1);

namespace App\Repository;

use APress\Core\Composition\TemplateKind;
use App\Domain\Editorial\Page;
use App\Domain\Editorial\PageTranslation;
use App\Domain\Locale;
use App\Domain\Slug;
use App\Domain\Translations;
use PDO;

/**
 * Accès public aux pages éditoriales (02-front §6).
 *
 * Une page fixe se lit par son CODE, que sa route fournit et qui ne change
 * jamais ; une page créée en back-office, par son slug. Seules les pages
 * publiées sont rendues.
 */
final class PageRepository
{
    private const SELECT = <<<'SQL'
        SELECT p.id, p.code, p.page_type, p.parent_id, p.cover_media_id, p.attachment_path,
               t.locale, t.slug, t.title, t.body, t.blocks, t.meta_title, t.meta_description
        FROM pages p
        INNER JOIN page_translations t ON t.page_id = p.id
        SQL;

    public function __construct(private readonly PDO $pdo)
    {
    }

    public function findByCode(string $code): ?Page
    {
        $statement = $this->pdo->prepare(self::SELECT . ' WHERE p.code = :code AND p.is_published = 1');
        $statement->execute(['code' => $code]);

        return $this->hydrateAll($statement->fetchAll())[0] ?? null;
    }

    /**
     * Page libre à cette adresse. Le slug français vaut aussi en anglais tant que
     * la traduction manque, comme pour les œuvres (05-i18n-seo §3).
     */
    public function findBySlug(Locale $locale, Slug $slug): ?Page
    {
        $statement = $this->pdo->prepare(self::SELECT . <<<'SQL'
             WHERE p.is_published = 1 AND p.id = (
                SELECT s.page_id
                FROM page_translations s
                INNER JOIN pages q ON q.id = s.page_id AND q.code IS NULL
                WHERE s.slug = :slug AND s.locale IN (:locale, :reference)
                ORDER BY s.locale = :ordering DESC
                LIMIT 1
             )
            SQL);
        $statement->execute([
            'slug' => $slug->value,
            'locale' => $locale->value,
            'reference' => Locale::reference()->value,
            'ordering' => $locale->value,
        ]);

        return $this->hydrateAll($statement->fetchAll())[0] ?? null;
    }

    public function findById(int $id): ?Page
    {
        $statement = $this->pdo->prepare(self::SELECT . ' WHERE p.id = :id AND p.is_published = 1');
        $statement->execute(['id' => $id]);

        return $this->hydrateAll($statement->fetchAll())[0] ?? null;
    }

    /**
     * @return list<Page>
     */
    public function childrenOf(int $id): array
    {
        $statement = $this->pdo->prepare(
            self::SELECT . ' WHERE p.parent_id = :id AND p.is_published = 1 ORDER BY p.position ASC, p.id ASC'
        );
        $statement->execute(['id' => $id]);

        return $this->hydrateAll($statement->fetchAll());
    }

    /**
     * Pages parentes publiées, de la plus haute à la plus proche.
     *
     * @return list<Page>
     */
    public function ancestorsOf(Page $page): array
    {
        $ancetres = [];
        $vues = [$page->id];

        while ($page->parentId !== null && !in_array($page->parentId, $vues, true)) {
            $vues[] = $page->parentId;
            $page = $this->findById($page->parentId);
            if ($page === null) {
                break;
            }
            array_unshift($ancetres, $page);
        }

        return $ancetres;
    }

    /**
     * Toutes les pages publiées — pour le sitemap.
     *
     * @return list<Page>
     */
    public function findAllPublished(): array
    {
        $statement = $this->pdo->query(self::SELECT . ' WHERE p.is_published = 1 ORDER BY p.id ASC');

        return $statement === false ? [] : $this->hydrateAll($statement->fetchAll());
    }

    /**
     * @param array<int, array<string, mixed>> $rows
     * @return list<Page>
     */
    private function hydrateAll(array $rows): array
    {
        /** @var array<int, array{id: int, code: string|null, kind: TemplateKind, parent: int|null, cover: int|null, attachment: string|null,
         *                         translations: array<string, PageTranslation>}> $grouped */
        $grouped = [];

        foreach ($rows as $row) {
            $id = (int) $row['id'];

            $grouped[$id] ??= [
                'id' => $id,
                'code' => self::nullableString($row['code']),
                'kind' => TemplateKind::tryFrom((string) $row['page_type']) ?? TemplateKind::Page,
                'parent' => $row['parent_id'] === null ? null : (int) $row['parent_id'],
                'cover' => $row['cover_media_id'] === null ? null : (int) $row['cover_media_id'],
                'attachment' => self::nullableString($row['attachment_path']),
                'translations' => [],
            ];

            $locale = (string) $row['locale'];

            if (Locale::tryFrom($locale) === null) {
                continue;
            }

            $grouped[$id]['translations'][$locale] = new PageTranslation(
                locale: Locale::from($locale),
                slug: Slug::fromString((string) $row['slug']),
                title: (string) $row['title'],
                body: self::nullableString($row['body']),
                metaTitle: self::nullableString($row['meta_title']),
                metaDescription: self::nullableString($row['meta_description']),
                blocksJson: self::nullableString($row['blocks']),
            );
        }

        return array_values(array_map(
            static fn (array $data): Page => new Page(
                id: $data['id'],
                code: $data['code'],
                coverMediaId: $data['cover'],
                attachmentPath: $data['attachment'],
                translations: new Translations($data['translations']),
                kind: $data['kind'],
                parentId: $data['parent'],
            ),
            $grouped,
        ));
    }

    private static function nullableString(mixed $value): ?string
    {
        return $value === null ? null : (string) $value;
    }
}
