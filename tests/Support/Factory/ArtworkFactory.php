<?php

declare(strict_types=1);

namespace Tests\Support\Factory;

use APress\Galerie\Domain\ArtworkStatus;

/**
 * Œuvre de test.
 *
 * Forme attendue par tests/CLAUDE.md :
 *   ArtworkFactory::make()->available()->priced(45000)->create()
 *
 * Par defaut : publiee, disponible, tarifee et traduite en francais seulement.
 * C'est le cas nominal du catalogue, et il exerce le repli linguistique.
 */
final class ArtworkFactory extends Factory
{
    private ArtworkStatus $status = ArtworkStatus::Available;
    private bool $published = true;
    private ?int $priceCents = 45000;
    private ?int $year = 2026;
    private ?string $technique = 'Encre de Chine sur papier';
    private ?int $widthMm = 100;
    private ?int $heightMm = 165;
    private bool $signed = true;
    private bool $oversized = false;
    private ?int $weightGrams = 120;
    private bool $shippingOnQuote = false;
    /** @var array{0: string, 1: int|null}|null mode de stock et quantité (2026-10-27) */
    private ?array $stock = null;
    private int $position = 0;
    private ?int $worksPosition = null;
    private ?int $seriesId = null;
    private ?int $primaryMediaId = null;
    private ?string $publishedAt = null;
    private ?string $reference = null;
    private ?string $reservedUntil = null;
    private bool $printsNoWithdrawal = false;

    /** @var array<string, array{slug: string, title: string, description: string|null, detail: string|null}> */
    private array $translations = [];

    /**
     * Reference d'atelier imposee, pour eprouver la contrainte d'unicite. Par
     * defaut la fabrique en engendre une distincte a chaque appel.
     */
    public function withReference(string $reference): self
    {
        $this->reference = $reference;

        return $this;
    }

    public function status(ArtworkStatus $status): self
    {
        $this->status = $status;

        return $this;
    }

    public function available(): self
    {
        return $this->status(ArtworkStatus::Available);
    }

    public function sold(): self
    {
        return $this->status(ArtworkStatus::Sold);
    }

    public function reserved(): self
    {
        return $this->status(ArtworkStatus::Reserved);
    }

    public function draft(): self
    {
        return $this->status(ArtworkStatus::Draft)->published(false);
    }

    public function notForSale(): self
    {
        return $this->status(ArtworkStatus::NotForSale)->priced(null);
    }

    public function published(bool $published = true): self
    {
        $this->published = $published;

        return $this;
    }

    public function priced(?int $cents): self
    {
        $this->priceCents = $cents;

        return $this;
    }

    public function madeIn(?int $year): self
    {
        $this->year = $year;

        return $this;
    }

    public function usingTechnique(?string $technique): self
    {
        $this->technique = $technique;

        return $this;
    }

    public function measuring(?int $widthMm, ?int $heightMm): self
    {
        $this->widthMm = $widthMm;
        $this->heightMm = $heightMm;

        return $this;
    }

    public function signed(bool $signed = true): self
    {
        $this->signed = $signed;

        return $this;
    }

    public function atPosition(int $position): self
    {
        $this->position = $position;

        return $this;
    }

    /**
     * Rang dans l'ordre libre de la page « Toutes les œuvres » (demande du
     * 2026-10-12) — distinct du rang dans la galerie.
     */
    public function atWorksPosition(int $position): self
    {
        $this->worksPosition = $position;

        return $this;
    }

    public function inSeries(?int $seriesId): self
    {
        $this->seriesId = $seriesId;

        return $this;
    }

    public function withPrimaryMedia(?int $mediaId): self
    {
        $this->primaryMediaId = $mediaId;

        return $this;
    }

    /**
     * Date de publication explicite : l'ordre des œuvres liees et des dernieres
     * parutions en depend, et il ne doit pas dependre de l'heure du test.
     */
    public function publishedAt(string $instant): self
    {
        $this->publishedAt = $instant;

        return $this;
    }

    public function translated(
        string $locale,
        string $slug,
        string $title,
        ?string $description = null,
        ?string $detail = null,
    ): self {
        $this->translations[$locale] = [
            'slug' => $slug,
            'title' => $title,
            'description' => $description,
            'detail' => $detail,
        ];

        return $this;
    }

    /**
     * Œuvre hors gabarit (revue du 2026-09-24) : pas d'expédition automatique,
     * livraison organisée sur rendez-vous.
     */
    public function oversized(): self
    {
        $this->oversized = true;

        return $this;
    }

    /** Poids emballable, en grammes ; null = non renseigné (2026-10-26). */
    public function weighing(?int $grams): self
    {
        $this->weightGrams = $grams;

        return $this;
    }

    /** Port établi sur devis : pas de paiement en ligne (2026-10-26). */
    public function shippingOnQuote(): self
    {
        $this->shippingOnQuote = true;

        return $this;
    }

    /** Stock : 'original' (défaut), 'quantity' avec un nombre d'exemplaires, 'unlimited'. */
    public function stock(string $mode, ?int $quantity = null): self
    {
        $this->stock = [$mode, $quantity];

        return $this;
    }

    /**
     * Réservation de PAIEMENT (2026-10-27) : statut réservé avec échéance,
     * comme la pose StockRepository::reserve. reserved() seul, sans
     * échéance, est une réservation posée à la main en back-office.
     */
    public function reservedUntil(string $instant): self
    {
        $this->reservedUntil = $instant;

        return $this->status(ArtworkStatus::Reserved);
    }

    /**
     * Tirages imprimés à la demande par le prestataire, sans droit de
     * rétractation (2026-10-28).
     */
    public function printsWithoutWithdrawal(): self
    {
        $this->printsNoWithdrawal = true;

        return $this;
    }

    public function create(int $categoryId): int
    {
        $n = self::next();

        if ($this->translations === []) {
            $this->translated('fr', 'oeuvre-' . $n, 'Œuvre ' . $n);
        }

        $this->insert(
            'INSERT INTO artworks
                (category_id, series_id, reference, year, technique, width_mm, height_mm, is_signed,
                 price_cents, status, weight_grams, primary_media_id, position, is_published, published_at,
                 created_at, updated_at)
             VALUES
                (:category, :series, :reference, :year, :technique, :width, :height, :signed,
                 :price, :status, :weight, :media, :position, :published, :published_at, NOW(), NOW())',
            [
                'category' => $categoryId,
                'series' => $this->seriesId,
                'reference' => $this->reference ?? ('CT-TEST-' . str_pad((string) $n, 4, '0', STR_PAD_LEFT)),
                'year' => $this->year,
                'technique' => $this->technique,
                'width' => $this->widthMm,
                'height' => $this->heightMm,
                'signed' => $this->signed ? 1 : 0,
                'price' => $this->priceCents,
                'status' => $this->status->value,
                'weight' => $this->weightGrams,
                'media' => $this->primaryMediaId,
                'position' => $this->position,
                'published' => $this->published ? 1 : 0,
                'published_at' => $this->published ? ($this->publishedAt ?? '2026-01-01 00:00:00') : null,
            ],
        );

        $id = $this->lastInsertId();

        if ($this->oversized) {
            $this->insert('UPDATE artworks SET is_oversized = 1 WHERE id = :id', ['id' => $id]);
        }

        if ($this->shippingOnQuote) {
            $this->insert('UPDATE artworks SET shipping_on_quote = 1 WHERE id = :id', ['id' => $id]);
        }

        if ($this->stock !== null) {
            $this->insert(
                'UPDATE artworks SET stock_mode = :mode, stock_qty = :qty WHERE id = :id',
                ['mode' => $this->stock[0], 'qty' => $this->stock[1], 'id' => $id],
            );
        }

        if ($this->printsNoWithdrawal) {
            $this->insert('UPDATE artworks SET prints_no_withdrawal = 1 WHERE id = :id', ['id' => $id]);
        }

        if ($this->reservedUntil !== null) {
            $this->insert(
                'UPDATE artworks SET reserved_until = :until WHERE id = :id',
                ['until' => $this->reservedUntil, 'id' => $id],
            );
        }

        if ($this->worksPosition !== null) {
            $this->insert(
                'UPDATE artworks SET works_position = :rang WHERE id = :id',
                ['rang' => $this->worksPosition, 'id' => $id],
            );
        }

        foreach ($this->translations as $locale => $translation) {
            $this->insert(
                'INSERT INTO artwork_translations
                    (artwork_id, locale, slug, eyebrow, title, description, detail)
                 VALUES (:id, :locale, :slug, :eyebrow, :title, :description, :detail)',
                [
                    'id' => $id,
                    'locale' => $locale,
                    'slug' => $translation['slug'],
                    'eyebrow' => 'Œuvre originale · Pièce unique',
                    'title' => $translation['title'],
                    'description' => $translation['description'],
                    'detail' => $translation['detail'],
                ],
            );
        }

        return $id;
    }
}
