<?php

declare(strict_types=1);

namespace Tests\Unit\Service\Prodigi;

use App\Service\Fulfillment\PrintFormat;
use App\Service\Prodigi\ProdigiCatalog;
use PHPUnit\Framework\TestCase;

/**
 * Formats Prodigi proposés à l'ajout automatique de tirages.
 */
final class ProdigiCatalogTest extends TestCase
{
    public function test_chaque_format_porte_une_reference_une_taille_et_un_poids(): void
    {
        $formats = ProdigiCatalog::formats();

        $this->assertSame(
            ['GLOBAL-HGE-12X16', 'GLOBAL-HGE-16X20', 'GLOBAL-HGE-24X36'],
            array_map(static fn (PrintFormat $f): string => $f->reference, $formats),
        );
        foreach ($formats as $format) {
            $this->assertNotSame('', $format->size);
            $this->assertGreaterThan(0, $format->weightGrams);
        }
    }

    public function test_le_champ_de_prix_ne_contient_aucun_caractere_special(): void
    {
        // Le nom du champ finit dans un formulaire : les tirets de la référence y
        // deviendraient des clés PHP fantaisistes.
        $this->assertSame('prix_GLOBAL_HGE_16X20', ProdigiCatalog::formats()[1]->field());
    }

    public function test_le_sku_boutique_est_prefixe_par_l_oeuvre(): void
    {
        // La même référence sert plusieurs œuvres ; le SKU boutique, lui, est
        // globalement unique.
        $format = ProdigiCatalog::formats()[1];

        $this->assertSame('CT7-HGE-16X20', $format->shopSku(7));
        $this->assertNotSame($format->shopSku(7), $format->shopSku(8));
    }
}
