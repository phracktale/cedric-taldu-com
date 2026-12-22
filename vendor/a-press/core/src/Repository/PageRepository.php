<?php

declare(strict_types=1);

namespace APress\Core\Repository;

use APress\Core\ClockInterface;
use APress\Core\Composition\TemplateKind;
use APress\Core\Editorial\Page;
use APress\Core\Editorial\PageTranslation;
use APress\Core\I18n\Locale;
use APress\Core\Slug;
use APress\Core\I18n\Translations;
use DateTimeImmutable;
use DateTimeZone;
use PDO;

/**
 * Accès public aux pages éditoriales (02-front §6).
 *
 * Une page fixe se lit par son CODE, que sa route fournit et qui ne change
 * jamais ; une page créée en back-office, par son slug. Seules les pages
 * publiées sont rendues, à partir de leur date de publication si elles en ont une.
 */
final class PageRepository
{
    private const SELECT = <<<'SQL'
        SELECT p.id, p.code, p.page_type, p.parent_id, p.cover_media_id, p.attachment_path, r.code AS parent_code,
               t.locale, t.slug, t.title, t.body, t.blocks, t.meta_title, t.meta_description
        FROM pages p
        INNER JOIN page_translations t ON t.page_id = p.id
        LEFT JOIN pages r ON r.id = p.parent_id
        SQL;

    /** Publiée, et sa date de publication passée si elle en a une. Littéral figé. */
    private const VISIBLE = 'p.is_published = 1 AND (p.published_at IS NULL OR p.published_at <= :now)';

    public function __construct(private readonly PDO $pdo, private readonly ClockInterface $clock)
    {
    }

    public function findByCode(string $code): ?Page
    {
        $statement = $this->pdo->prepare(self::SELECT . ' WHERE p.code = :code AND ' . self::VISIBLE);
        $statement->execute(['code' => $code, 'now' => $this->now()]);

        return $this->hydrateAll($statement->fetchAll())[0] ?? null;
    }

    /**
     * Page libre à cette adresse. Le slug français vaut aussi en anglais tant que
     * la traduction manque, comme pour les œuvres (05-i18n-seo §3). Une actu n'y
     * est pas : son adresse est sous Actus.
     */
    public function findBySlug(Locale $locale, Slug $slug): ?Page
    {
        $statement = $this->pdo->prepare(self::SELECT . ' WHERE ' . self::VISIBLE . <<<'SQL'
             AND p.id = (
                SELECT s.page_id
                FROM page_translations s
                INNER JOIN pages q ON q.id = s.page_id AND q.code IS NULL
                LEFT JOIN pages m ON m.id = q.parent_id
                WHERE s.slug = :slug AND s.locale IN (:locale, :reference)
                  AND (m.code IS NULL OR m.code <> 'news')
                ORDER BY s.locale = :ordering DESC
                LIMIT 1
             )
            SQL);
        $statement->execute([
            'slug' => $slug->value,
            'locale' => $locale->value,
            'reference' => Locale::reference()->value,
            'ordering' => $locale->value,
            'now' => $this->now(),
        ]);

        return $this->hydrateAll($statement->fetchAll())[0] ?? null;
    }

    public function findById(int $id): ?Page
    {
        $statement = $this->pdo->prepare(self::SELECT . ' WHERE p.id = :id AND ' . self::VISIBLE);
        $statement->execute(['id' => $id, 'now' => $this->now()]);

        return $this->hydrateAll($statement->fetchAll())[0] ?? null;
    }

    /**
     * @return list<Page>
     */
    public function childrenOf(int $id): array
    {
        $statement = $this->pdo->prepare(
            self::SELECT . ' WHERE p.parent_id = :id AND ' . self::VISIBLE . ' ORDER BY p.position ASC, p.id ASC'
        );
        $statement->execute(['id' => $id, 'now' => $this->now()]);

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
        $statement = $this->pdo->prepare(self::SELECT . ' WHERE ' . self::VISIBLE . ' ORDER BY p.id ASC');
        $statement->execute(['now' => $this->now()]);

        return $this->hydrateAll($statement->fetchAll());
    }

    /**
     * Pages créées en back-office et visibles, hors actus : celles qu'un menu
     * peut viser.
     *
     * @return array<int, Page> par identifiant
     */
    public function findFree(): array
    {
        $statement = $this->pdo->prepare(
            self::SELECT . ' WHERE ' . self::VISIBLE . " AND p.code IS NULL AND (r.code IS NULL OR r.code <> 'news') ORDER BY p.id ASC"
        );
        $statement->execute(['now' => $this->now()]);

        return array_column($this->hydrateAll($statement->fetchAll()), null, 'id');
    }

    /**
     * Pages à code fixe que ce site possède, et leur visibilité.
     *
     * @return array<string, bool> code → visible
     */
    public function fixedCodes(): array
    {
        $statement = $this->pdo->prepare(
            'SELECT p.code, (' . self::VISIBLE . ') AS visible FROM pages p WHERE p.code IS NOT NULL ORDER BY p.id ASC'
        );
        $statement->execute(['now' => $this->now()]);

        $codes = [];
        foreach ($statement->fetchAll() as $row) {
            $codes[(string) $row['code']] = (bool) $row['visible'];
        }

        return $codes;
    }

    /** Une page est-elle devenue visible après cet instant, sa date étant venue ? */
    public function becameVisibleSince(DateTimeImmutable $moment): bool
    {
        $statement = $this->pdo->prepare(
            'SELECT COUNT(*) FROM pages p WHERE p.is_published = 1 AND p.published_at > :since AND p.published_at <= :now'
        );
        $statement->execute(['since' => self::utc($moment), 'now' => $this->now()]);

        return (int) $statement->fetchColumn() > 0;
    }

    private function now(): string
    {
        return self::utc($this->clock->now());
    }

    private static function utc(DateTimeImmutable $moment): string
    {
        return $moment->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
    }

    /**
     * @param array<int, array<string, mixed>> $rows
     * @return list<Page>
     */
    private function hydrateAll(array $rows): array
    {
        /** @var array<int, array{id: int, code: string|null, kind: TemplateKind, parent: int|null, parentCode: string|null, cover: int|null, attachment: string|null,
         *                         translations: array<string, PageTranslation>}> $grouped */
        $grouped = [];

        foreach ($rows as $row) {
            $id = (int) $row['id'];

            $grouped[$id] ??= [
                'id' => $id,
                'code' => self::nullableString($row['code']),
                'kind' => TemplateKind::tryFrom((string) $row['page_type']) ?? TemplateKind::Page,
                'parent' => $row['parent_id'] === null ? null : (int) $row['parent_id'],
                'parentCode' => self::nullableString($row['parent_code']),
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
                parentCode: $data['parentCode'],
            ),
            $grouped,
        ));
    }

    private static function nullableString(mixed $value): ?string
    {
        return $value === null ? null : (string) $value;
    }
}
