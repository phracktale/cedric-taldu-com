<?php

declare(strict_types=1);

namespace APress\Prodigi;

use APress\Boutique\Service\Fulfillment\PrintFormat;

/**
 * Formats Prodigi que l'artiste propose, en une seule liste : le back-office
 * s'en sert pour ajouter les tirages d'une œuvre. L'artiste ne saisit qu'un
 * prix par taille, jamais une référence ni un cadrage.
 */
final class ProdigiCatalog
{
    /**
     * Hahnemühle German Etching, tailles en pouces (12×16, 16×20, 24×36)
     * converties en centimètres pour l'affichage ; poids indicatif en grammes.
     *
     * @var array<string, array{size: string, weight: int}>
     */
    private const FORMATS = [
        'GLOBAL-HGE-12X16' => ['size' => '30 × 40 cm', 'weight' => 300],
        'GLOBAL-HGE-16X20' => ['size' => '40 × 50 cm', 'weight' => 500],
        'GLOBAL-HGE-24X36' => ['size' => '60 × 90 cm', 'weight' => 900],
    ];

    /** Modes de mise à l'échelle de l'API ; par défaut, remplir la zone. */
    public const SIZINGS = [
        'fillPrintArea' => 'Remplir (recadre)',
        'fitPrintArea' => 'Contenir (marge)',
        'stretchToPrintArea' => 'Étirer',
    ];

    /**
     * @return list<PrintFormat>
     */
    public static function formats(): array
    {
        $formats = [];

        foreach (self::FORMATS as $sku => $spec) {
            $formats[] = new PrintFormat($sku, str_replace('GLOBAL-', '', $sku), $spec['size'], $spec['weight']);
        }

        return $formats;
    }
}
