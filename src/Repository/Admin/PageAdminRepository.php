<?php

declare(strict_types=1);

namespace App\Repository\Admin;

use App\Domain\Locale;
use App\Domain\Slug;
use Closure;
use DateTimeImmutable;
use DateTimeZone;
use PDO;

/**
 * Écriture et lecture NON FILTRÉE des pages (04-back-office §9, spec 12).
 *
 * Cinq pages ont un code, posé par la migration 0007 : elles ne se suppriment
 * pas, et `legal`, `privacy` et `terms` ne se dépublient pas, pour raisons
 * réglementaires. Les autres se créent et se suppriment librement.
 */
final class PageAdminRepository
{
    /** Pages qui ne peuvent jamais être dépubliées (04-back-office §9). */
    public const ALWAYS_PUBLISHED = ['legal', 'privacy', 'terms'];

    private const SELECT = <<<'SQL'
        SELECT p.id, p.code, p.page_type, p.template_id, p.parent_id, p.position, p.cover_media_id, p.attachment_path, p.is_published,
               t.locale, t.slug, t.title, t.body, t.blocks, t.meta_title, t.meta_description
        FROM pages p
        LEFT JOIN page_translations t ON t.page_id = p.id
        SQL;

    /**
     * @param (Closure(): ?int)|null $actor auteur d'une modification (historique)
     */
    public function __construct(
        private readonly PDO $pdo,
        // Historique (demande du 2026-09-30) : le contenu de la page gardé avant modification.
        private readonly ?RevisionRepository $revisions = null,
        private readonly ?Closure $actor = null,
    ) {
    }

    /**
     * Dans l'ordre voulu entre pages sœurs ; PageTree en tire la hiérarchie.
     *
     * @return list<array<string, mixed>>
     */
    public function findAll(): array
    {
        $statement = $this->pdo->query(self::SELECT . ' ORDER BY p.position ASC, p.id ASC');

        return $statement === false ? [] : $this->hydrateAll($statement->fetchAll());
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findById(int $id): ?array
    {
        $statement = $this->pdo->prepare(self::SELECT . ' WHERE p.id = :id');
        $statement->execute(['id' => $id]);

        return $this->hydrateAll($statement->fetchAll())[0] ?? null;
    }

    /**
     * Page libre, non publiée, en dernière position sous sa page parente.
     *
     * @param array<string, array<string, string|null>> $translations
     */
    public function insert(string $kind, ?int $templateId, ?int $parentId, array $translations, DateTimeImmutable $now): int
    {
        $rang = $this->pdo->prepare('SELECT COALESCE(MAX(position), 0) + 1 FROM pages WHERE parent_id <=> :parent');
        $rang->execute(['parent' => $parentId]);

        $this->insertRow([
            'id' => null,
            'code' => null,
            'page_type' => $kind,
            'template_id' => $templateId,
            'parent_id' => $parentId,
            'position' => (int) $rang->fetchColumn(),
            'cover_media_id' => null,
            'attachment_path' => null,
            'is_published' => 0,
        ], $now);
        $id = (int) $this->pdo->lastInsertId();
        $this->replaceTranslations($id, $translations);

        return $id;
    }

    /**
     * Supprime une page libre ; l'historique garde de quoi la restaurer. Ses
     * pages enfants remontent à la racine (clef étrangère).
     */
    public function delete(int $id, DateTimeImmutable $now): void
    {
        $before = $this->findById($id);

        if ($before === null || $before['code'] !== null) {
            return;
        }

        $this->remember($id, $before, 'delete', $now);
        $this->pdo->prepare('DELETE FROM pages WHERE id = :id')->execute(['id' => $id]);
    }

    public function place(int $id, ?int $parentId, int $position, DateTimeImmutable $now): void
    {
        $statement = $this->pdo->prepare('UPDATE pages SET parent_id = :parent, position = :position, updated_at = :now WHERE id = :id');
        $statement->execute(['parent' => $parentId, 'position' => $position, 'now' => self::toSql($now), 'id' => $id]);
    }

    /**
     * Réécrit la composition d'après une template, dans chaque langue de la page.
     *
     * @param array<string, string> $compositions JSON assaini par langue
     */
    public function applyTemplate(int $id, string $kind, int $templateId, array $compositions, DateTimeImmutable $now): void
    {
        $before = $this->findById($id);

        $page = $this->pdo->prepare('UPDATE pages SET page_type = :kind, template_id = :template, updated_at = :now WHERE id = :id');
        $page->execute(['kind' => $kind, 'template' => $templateId, 'now' => self::toSql($now), 'id' => $id]);

        $textes = $this->pdo->prepare('UPDATE page_translations SET blocks = :blocks WHERE page_id = :id AND locale = :locale');
        foreach ($compositions as $locale => $json) {
            $textes->execute(['blocks' => $json, 'id' => $id, 'locale' => $locale]);
        }

        $this->keepIfChanged($id, $before, 'update', $now);
    }

    public function slugTaken(Locale $locale, Slug $slug, ?int $exceptId = null): bool
    {
        $statement = $this->pdo->prepare(
            'SELECT COUNT(*) FROM page_translations WHERE locale = :locale AND slug = :slug AND page_id <> :except'
        );
        $statement->execute(['locale' => $locale->value, 'slug' => $slug->value, 'except' => $exceptId ?? 0]);

        return (int) $statement->fetchColumn() > 0;
    }

    /**
     * @param array<string, array<string, string|null>> $translations
     */
    public function update(int $id, array $translations, ?int $coverMediaId, DateTimeImmutable $now): void
    {
        $before = $this->findById($id);
        $this->write($id, $translations, $coverMediaId, $now);
        $this->keepIfChanged($id, $before, 'update', $now);
    }

    /**
     * Remet une page dans l'état qu'une version a gardé : textes, composition,
     * type et couverture. La publication et le document PDF ne changent pas, sauf
     * si la page avait été supprimée : elle revient alors tout entière.
     *
     * @param array<string, mixed>                       $state
     * @param array<string, array<string, string|null>> $translations textes de la
     *        version, adresses déjà rendues disponibles
     */
    public function restore(int $id, array $state, array $translations, DateTimeImmutable $now): void
    {
        $before = $this->findById($id);
        // Une version d'avant le lot T4 ne connaît pas le type : c'était une page.
        $kind = is_string($state['page_type'] ?? null) ? $state['page_type'] : 'page';
        $templateId = is_int($state['template_id'] ?? null) ? $state['template_id'] : null;
        $cover = $this->existing('media', $state['cover_media_id'] ?? null);

        if ($before === null) {
            $this->insertRow([
                'id' => $id,
                'code' => null,
                'page_type' => $kind,
                'template_id' => $templateId,
                'parent_id' => $this->existing('pages', $state['parent_id'] ?? null),
                'position' => is_int($state['position'] ?? null) ? $state['position'] : 0,
                'cover_media_id' => $cover,
                'attachment_path' => is_string($state['attachment_path'] ?? null) ? $state['attachment_path'] : null,
                'is_published' => ($state['is_published'] ?? false) === true ? 1 : 0,
            ], $now);
            $this->replaceTranslations($id, $translations);

            return;
        }

        $statement = $this->pdo->prepare('UPDATE pages SET page_type = :kind, template_id = :template WHERE id = :id');
        $statement->execute(['kind' => $kind, 'template' => $templateId, 'id' => $id]);
        $this->write($id, $translations, $cover, $now);
        $this->keepIfChanged($id, $before, 'restore', $now);
    }

    /**
     * @param array<string, array<string, string|null>> $translations
     */
    private function write(int $id, array $translations, ?int $coverMediaId, DateTimeImmutable $now): void
    {
        $statement = $this->pdo->prepare('UPDATE pages SET cover_media_id = :cover, updated_at = :now WHERE id = :id');
        $statement->execute(['cover' => $coverMediaId, 'now' => self::toSql($now), 'id' => $id]);

        $this->replaceTranslations($id, $translations);
    }

    /**
     * @param array<string, int|string|null> $row
     */
    private function insertRow(array $row, DateTimeImmutable $now): void
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO pages
                (id, code, page_type, template_id, parent_id, position, cover_media_id, attachment_path, is_published, created_at, updated_at)
             VALUES (:id, :code, :page_type, :template_id, :parent_id, :position, :cover_media_id, :attachment_path, :is_published, :now, :now2)'
        );
        $statement->execute([...$row, 'now' => self::toSql($now), 'now2' => self::toSql($now)]);
    }

    /** Identifiant d'une ligne qui existe encore, ou null. */
    private function existing(string $table, mixed $id): ?int
    {
        $statement = $this->pdo->prepare(
            $table === 'media' ? 'SELECT id FROM media WHERE id = :id' : 'SELECT id FROM pages WHERE id = :id'
        );
        $statement->execute(['id' => is_int($id) ? $id : 0]);

        return is_int($id) && $statement->fetchColumn() !== false ? $id : null;
    }

    /**
     * @param array<string, mixed>|null $before
     */
    private function keepIfChanged(int $id, ?array $before, string $action, DateTimeImmutable $now): void
    {
        $after = $this->findById($id);

        if ($before !== null && ($after === null || self::content($after) !== self::content($before))) {
            $this->remember($id, $before, $action, $now);
        }
    }

    /**
     * @param array<string, mixed> $state
     */
    private function remember(int $id, array $state, string $action, DateTimeImmutable $now): void
    {
        $translations = is_array($state['translations'] ?? null) ? $state['translations'] : [];
        $fr = is_array($translations['fr'] ?? null) ? $translations['fr'] : [];

        $this->revisions?->record(
            'page',
            (string) $id,
            is_string($fr['title'] ?? null) ? $fr['title'] : (string) ($state['code'] ?? 'Page'),
            $action,
            $state,
            $this->actor === null ? null : ($this->actor)(),
            $now,
        );
    }

    /**
     * Contenu versionné — ni la publication, ni le rangement, ni le PDF.
     *
     * @param  array<string, mixed> $page
     * @return array<string, mixed>
     */
    private static function content(array $page): array
    {
        return array_intersect_key($page, array_flip(['page_type', 'template_id', 'cover_media_id', 'translations']));
    }

    /**
     * Document PDF de la page (chemin relatif à storage/, ou null) — le livret
     * à télécharger (retour client du 2026-09-29).
     */
    public function updateAttachment(int $id, ?string $path, DateTimeImmutable $now): void
    {
        $statement = $this->pdo->prepare('UPDATE pages SET attachment_path = :path, updated_at = :now WHERE id = :id');
        $statement->execute(['path' => $path, 'now' => self::toSql($now), 'id' => $id]);
    }

    /**
     * @param array<string, array<string, string|null>> $translations
     */
    public function replaceTranslations(int $pageId, array $translations): void
    {
        $delete = $this->pdo->prepare('DELETE FROM page_translations WHERE page_id = :id');
        $delete->execute(['id' => $pageId]);

        $insert = $this->pdo->prepare(
            'INSERT INTO page_translations
                (page_id, locale, slug, title, body, blocks, meta_title, meta_description)
             VALUES (:id, :locale, :slug, :title, :body, :blocks, :meta_title, :meta_description)'
        );

        foreach ($translations as $locale => $fields) {
            if (Locale::tryFrom($locale) === null) {
                continue;
            }

            $insert->execute([
                'id' => $pageId,
                'locale' => $locale,
                'slug' => $fields['slug'] ?? '',
                'title' => $fields['title'] ?? '',
                'body' => $fields['body'] ?? null,
                'blocks' => $fields['blocks'] ?? null,
                'meta_title' => $fields['meta_title'] ?? null,
                'meta_description' => $fields['meta_description'] ?? null,
            ]);
        }
    }

    /**
     * Bascule la publication et renvoie le nouvel état. Refuse de dépublier une
     * page réglementaire : elle reste alors publiée, et l'état renvoyé le dit.
     */
    public function togglePublication(int $id, ?string $code, DateTimeImmutable $now): bool
    {
        $read = $this->pdo->prepare('SELECT is_published FROM pages WHERE id = :id');
        $read->execute(['id' => $id]);
        $current = (bool) $read->fetchColumn();

        $target = !$current;

        // Une page réglementaire ne se dépublie jamais : la demande est ignorée.
        if (!$target && in_array($code, self::ALWAYS_PUBLISHED, true)) {
            return true;
        }

        $update = $this->pdo->prepare('UPDATE pages SET is_published = :p, updated_at = :now WHERE id = :id');
        $update->execute(['p' => $target ? 1 : 0, 'now' => self::toSql($now), 'id' => $id]);

        return $target;
    }

    // -------------------------------------------------------------- interne

    /**
     * @param  array<int, array<string, mixed>> $rows
     * @return list<array<string, mixed>>
     */
    private function hydrateAll(array $rows): array
    {
        /** @var array<int, array<string, mixed>> $grouped */
        $grouped = [];

        foreach ($rows as $row) {
            $id = (int) $row['id'];

            $grouped[$id] ??= [
                'id' => $id,
                'code' => self::nullableString($row['code']),
                'page_type' => (string) $row['page_type'],
                'template_id' => self::nullableInt($row['template_id']),
                'parent_id' => self::nullableInt($row['parent_id']),
                'position' => (int) $row['position'],
                'cover_media_id' => self::nullableInt($row['cover_media_id']),
                'attachment_path' => self::nullableString($row['attachment_path']),
                'is_published' => (bool) $row['is_published'],
                'translations' => [],
            ];

            if ($row['locale'] === null) {
                continue;
            }

            /** @var array<string, array<string, string|null>> $translations */
            $translations = $grouped[$id]['translations'];

            $translations[(string) $row['locale']] = [
                'slug' => self::nullableString($row['slug']),
                'title' => self::nullableString($row['title']),
                'body' => self::nullableString($row['body']),
                'blocks' => self::nullableString($row['blocks']),
                'meta_title' => self::nullableString($row['meta_title']),
                'meta_description' => self::nullableString($row['meta_description']),
            ];

            $grouped[$id]['translations'] = $translations;
        }

        return array_values($grouped);
    }

    private static function nullableInt(mixed $value): ?int
    {
        return $value === null ? null : (int) $value;
    }

    private static function nullableString(mixed $value): ?string
    {
        return $value === null ? null : (string) $value;
    }

    private static function toSql(DateTimeImmutable $value): string
    {
        return $value->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
    }
}
