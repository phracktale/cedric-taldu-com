<?php

declare(strict_types=1);

namespace APress\Boutique\Domain\Shipping;

use InvalidArgumentException;

/**
 * Zone de remise en main propre (revue du 2026-09-24).
 *
 * L'artiste se déplace jusqu'à l'acheteur, frais de déplacement offerts, dans
 * un rayon autour d'un point d'origine ; au-delà, l'œuvre est expédiée.
 * Réglage `shipping.hand_delivery` : { lat, lng, radius_km, place }. Sans point
 * d'origine valide ni ville, la remise en main propre n'est pas proposée.
 */
final class HandDeliveryZone
{
    public const SETTING = 'shipping.hand_delivery';

    private const DEFAULT_RADIUS = 30;
    private const MIN_RADIUS = 1;
    private const MAX_RADIUS = 200;

    private function __construct(
        public readonly ?GeoPoint $origin,
        public readonly int $radiusKm,
        public readonly string $placeName,
    ) {
    }

    /**
     * @param array<string, mixed> $setting
     */
    public static function fromSetting(array $setting): self
    {
        $place = is_string($setting['place'] ?? null) ? mb_substr(trim($setting['place']), 0, 80) : '';

        try {
            $origin = new GeoPoint(self::number($setting['lat'] ?? null), self::number($setting['lng'] ?? null));
        } catch (InvalidArgumentException) {
            $origin = null;
        }

        $radius = $setting['radius_km'] ?? self::DEFAULT_RADIUS;
        $radius = is_int($radius) || (is_string($radius) && ctype_digit($radius)) ? (int) $radius : self::DEFAULT_RADIUS;

        return new self($origin, max(self::MIN_RADIUS, min(self::MAX_RADIUS, $radius)), $place);
    }

    public function isConfigured(): bool
    {
        return $this->origin !== null && $this->placeName !== '';
    }

    public function covers(GeoPoint $point): bool
    {
        return $this->origin !== null && $this->isConfigured() && $this->origin->distanceKm($point) <= $this->radiusKm;
    }

    /**
     * @throws InvalidArgumentException valeur absente ou non numérique
     */
    private static function number(mixed $value): float
    {
        if (is_int($value) || is_float($value) || (is_string($value) && is_numeric($value))) {
            return (float) $value;
        }

        throw new InvalidArgumentException('Coordonnée absente.');
    }
}
