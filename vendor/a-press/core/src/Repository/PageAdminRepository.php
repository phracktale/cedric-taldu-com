<?php

declare(strict_types=1);

namespace APress\Core\Repository;

use APress\Core\Editorial\EventStatus;
use APress\Core\I18n\Locale;
use APress\Core\Slug;
use Closure;
use DateTimeImmutable;
use DateTimeZone;
use PDO;

/**
 * Écriture et lecture NON FILTRÉE des pages (04-back-office §9, spec 12).
 *
 * Huit pages ont un code, posé par les migrations 0007 et 0037 : elles ne se
 * suppriment pas. Les autres se créent et se suppriment librement ; rangées sous
 * Actus, ce sont les actus, avec leur exposition.
 *
 * @phpstan-type EventFields array{date: ?string, end: ?string, place: ?string, street: ?string,
 *     postal_code: ?string, city: ?string, country: ?string, status: ?string, organizer: ?string,
 *     organizer_url: ?string, price_cents: ?int, url: ?string}
 */
final class PageAdminRepository
{
    /**
     * Pages qui ne peuvent jamais être dépubliées : réglementaires (04-back-office
     * §9), ou dont tout le site dépend.
     */
    public const ALWAYS_PUBLISHED = ['home', 'news', 'contact', 'legal', 'privacy', 'terms'];

    /** Contenu versionné par l'historique — ni la publication, ni le rangement, ni le PDF. */
    private const CONTENT = [
        'page_type', 'template_id', 'cover_media_id', 'event_date', 'event_end_date', 'event_place', 'event_street',
        'event_postal_code', 'event_city', 'event_country', 'event_url', 'event_status', 'event_organizer',
        'event_organizer_url', 'event_price_cents', 'translations',
    ];

    private const SELECT = <<<'SQL'
        SELECT p.id, p.code, p.page_type, p.template_id, p.parent_id, p.position, p.cover_media_id, p.attachment_path, p.is_published,
               p.published_at, p.event_date, p.event_end_date, p.event_place, p.event_street, p.event_postal_code, p.event_city,
               p.event_country, p.event_url, p.event_status, p.event_organizer, p.event_organizer_url, p.event_price_cents,
               r.code AS parent_code,
               t.locale, t.slug, t.title, t.excerpt, t.body, t.event_description, t.blocks, t.meta_title, t.meta_description
        FROM pages p
        LEFT JOIN pages r ON r.id = p.parent_id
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
     * Dans l'ordre voulu entre pages sœurs ; PageTree en tire la hiérarchie. Les
     * actus vont de la plus récente à la plus ancienne, les brouillons en tête.
     *
     * @return list<array<string, mixed>>
     */
    public function findAll(): array
    {
        $statement = $this->pdo->query(self::SELECT . <<<'SQL'
             ORDER BY CASE WHEN r.code = 'news' THEN 0 ELSE p.position END ASC,
                      CASE WHEN r.code = 'news' THEN p.published_at IS NULL ELSE 0 END DESC,
                      CASE WHEN r.code = 'news' THEN p.published_at END DESC,
                      CASE WHEN r.code = 'news' THEN -CAST(p.id AS SIGNED) ELSE p.id END ASC
            SQL);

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

    /** Page à code fixe : `home`, `news`, `contact`… */
    public function idOfCode(string $code): ?int
    {
        $statement = $this->pdo->prepare('SELECT id FROM pages WHERE code = :code');
        $statement->execute(['code' => $code]);
        $id = $statement->fetchColumn();

        return $id === false ? null : (int) $id;
    }

    /** Page issue de l'actu qui portait ce numéro avant le lot T5. */
    public function idOfFormerPost(int $id): ?int
    {
        $statement = $this->pdo->prepare('SELECT id FROM pages WHERE legacy_post_id = :id');
        $statement->execute(['id' => $id]);
        $page = $statement->fetchColumn();

        return $page === false ? null : (int) $page;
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
            'published_at' => null,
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
     * @param EventFields|null $event exposition d'une actu ; null : celle en place est gardée
     */
    public function update(int $id, array $translations, ?int $coverMediaId, DateTimeImmutable $now, ?array $event = null): void
    {
        $before = $this->findById($id);
        $this->write($id, $translations, $coverMediaId, $now);
        if ($event !== null) {
            $this->writeEvent($id, $event);
        }
        $this->keepIfChanged($id, $before, 'update', $now);
    }

    /** Date de publication, en UTC ; null : visible dès que la page est publiée. */
    public function schedule(int $id, ?DateTimeImmutable $publishedAt): void
    {
        $statement = $this->pdo->prepare('UPDATE pages SET published_at = :at WHERE id = :id');
        $statement->execute(['at' => $publishedAt === null ? null : self::toSql($publishedAt), 'id' => $id]);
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
                'published_at' => self::nullableString($state['published_at'] ?? null),
            ], $now);
            $this->replaceTranslations($id, $translations);
            $this->writeEvent($id, self::eventOf($state));

            return;
        }

        $statement = $this->pdo->prepare('UPDATE pages SET page_type = :kind, template_id = :template WHERE id = :id');
        $statement->execute(['kind' => $kind, 'template' => $templateId, 'id' => $id]);
        $this->write($id, $translations, $cover, $now);
        $this->writeEvent($id, self::eventOf($state));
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
                (id, code, page_type, template_id, parent_id, position, cover_media_id, attachment_path, is_published, published_at,
                 created_at, updated_at)
             VALUES (:id, :code, :page_type, :template_id, :parent_id, :position, :cover_media_id, :attachment_path, :is_published, :published_at,
                     :now, :now2)'
        );
        $statement->execute([...$row, 'now' => self::toSql($now), 'now2' => self::toSql($now)]);
    }

    /**
     * @param EventFields $event
     */
    private function writeEvent(int $id, array $event): void
    {
        $statement = $this->pdo->prepare(
            'UPDATE pages
             SET event_date = :eventDate, event_end_date = :eventEnd, event_place = :eventPlace,
                 event_street = :eventStreet, event_postal_code = :eventPostal, event_city = :eventCity,
                 event_country = :eventCountry, event_url = :eventUrl, event_status = :eventStatus,
                 event_organizer = :eventOrganizer, event_organizer_url = :eventOrganizerUrl, event_price_cents = :eventPrice
             WHERE id = :id'
        );
        $statement->execute([...self::eventParameters($event), 'id' => $id]);
    }

    /**
     * Exposition gardée par une version. Avant le 2026-10-26, l'adresse tenait en
     * un seul champ : elle est rendue à la rue.
     *
     * @param  array<string, mixed> $state
     * @return EventFields
     */
    private static function eventOf(array $state): array
    {
        $texte = static fn (string $cle): ?string => is_string($state[$cle] ?? null) ? $state[$cle] : null;

        return [
            'date' => $texte('event_date'),
            'end' => $texte('event_end_date'),
            'place' => $texte('event_place'),
            'street' => $texte('event_street') ?? $texte('event_address'),
            'postal_code' => $texte('event_postal_code'),
            'city' => $texte('event_city'),
            'country' => $texte('event_country'),
            'status' => $texte('event_status'),
            'organizer' => $texte('event_organizer'),
            'organizer_url' => $texte('event_organizer_url'),
            'price_cents' => is_int($state['event_price_cents'] ?? null) ? $state['event_price_cents'] : null,
            'url' => $texte('event_url'),
        ];
    }

    /**
     * @param  EventFields $event
     * @return array<string, int|string|null>
     */
    private static function eventParameters(array $event): array
    {
        return [
            'eventDate' => self::nullableDate($event['date']),
            'eventEnd' => self::nullableDate($event['end']),
            'eventPlace' => self::blankToNull($event['place']),
            'eventStreet' => self::blankToNull($event['street']),
            'eventPostal' => self::blankToNull($event['postal_code']),
            'eventCity' => self::blankToNull($event['city']),
            'eventCountry' => strtoupper(self::blankToNull($event['country']) ?? 'FR'),
            'eventUrl' => self::blankToNull($event['url']),
            'eventStatus' => (EventStatus::tryFrom((string) $event['status']) ?? EventStatus::Scheduled)->value,
            'eventOrganizer' => self::blankToNull($event['organizer']),
            'eventOrganizerUrl' => self::blankToNull($event['organizer_url']),
            'eventPrice' => $event['price_cents'],
        ];
    }

    private static function blankToNull(?string $value): ?string
    {
        $value = $value === null ? '' : trim($value);

        return $value === '' ? null : $value;
    }

    /** Une date au format AAAA-MM-JJ, ou null si absente ou malformée. */
    private static function nullableDate(?string $value): ?string
    {
        $value = $value === null ? '' : trim($value);

        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) === 1 ? $value : null;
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
     * @param  array<string, mixed> $page
     * @return array<string, mixed>
     */
    private static function content(array $page): array
    {
        return array_intersect_key($page, array_flip(self::CONTENT));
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
                (page_id, locale, slug, title, excerpt, body, event_description, blocks, meta_title, meta_description)
             VALUES (:id, :locale, :slug, :title, :excerpt, :body, :event_description, :blocks, :meta_title, :meta_description)'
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
                'excerpt' => $fields['excerpt'] ?? null,
                'body' => $fields['body'] ?? null,
                'event_description' => $fields['event_description'] ?? null,
                'blocks' => $fields['blocks'] ?? null,
                'meta_title' => $fields['meta_title'] ?? null,
                'meta_description' => $fields['meta_description'] ?? null,
            ]);
        }
    }

    /**
     * Bascule la publication et renvoie le nouvel état. Refuse de dépublier une
     * page dont le site dépend : elle reste publiée, et l'état renvoyé le dit.
     *
     * La première publication date la page, sauf si elle est programmée ;
     * dépublier garde la date.
     */
    public function togglePublication(int $id, ?string $code, DateTimeImmutable $now): bool
    {
        $read = $this->pdo->prepare('SELECT is_published FROM pages WHERE id = :id');
        $read->execute(['id' => $id]);
        $current = (bool) $read->fetchColumn();

        $target = !$current;

        if (!$target && in_array($code, self::ALWAYS_PUBLISHED, true)) {
            return true;
        }

        $update = $this->pdo->prepare(
            'UPDATE pages SET is_published = :p, published_at = IF(:p2 = 1, COALESCE(published_at, :date), published_at), updated_at = :now
              WHERE id = :id'
        );
        $update->execute(['p' => (int) $target, 'p2' => (int) $target, 'date' => self::toSql($now), 'now' => self::toSql($now), 'id' => $id]);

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
                'parent_code' => self::nullableString($row['parent_code']),
                'is_published' => (bool) $row['is_published'],
                'published_at' => self::nullableString($row['published_at']),
                'event_date' => self::nullableString($row['event_date']),
                'event_end_date' => self::nullableString($row['event_end_date']),
                'event_place' => self::nullableString($row['event_place']),
                'event_street' => self::nullableString($row['event_street']),
                'event_postal_code' => self::nullableString($row['event_postal_code']),
                'event_city' => self::nullableString($row['event_city']),
                'event_country' => (string) $row['event_country'],
                'event_url' => self::nullableString($row['event_url']),
                'event_status' => (string) $row['event_status'],
                'event_organizer' => self::nullableString($row['event_organizer']),
                'event_organizer_url' => self::nullableString($row['event_organizer_url']),
                'event_price_cents' => self::nullableInt($row['event_price_cents']),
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
                'excerpt' => self::nullableString($row['excerpt']),
                'body' => self::nullableString($row['body']),
                'event_description' => self::nullableString($row['event_description']),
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
