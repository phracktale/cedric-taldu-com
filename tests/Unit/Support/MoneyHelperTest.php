<?php

declare(strict_types=1);

namespace Tests\Unit\Support;

use APress\Core\I18n\Locale;
use APress\Core\Money;
use PHPUnit\Framework\TestCase;

/** Le helper money() des gabarits du site. */
final class MoneyHelperTest extends TestCase
{
    public function test_le_helper_de_gabarit_formate_selon_la_langue(): void
    {
        $this->assertSame("45,00\u{A0}€", money(Money::fromCents(4500), Locale::Fr));
        $this->assertSame('€45.00', money(Money::fromCents(4500), Locale::En));
    }

    public function test_le_helper_de_gabarit_rend_une_chaine_vide_pour_un_prix_absent(): void
    {
        // artworks.price_cents est NULL quand l'œuvre n'est pas vendable :
        // le gabarit ne doit pas afficher « 0,00 € ».
        $this->assertSame('', money(null, Locale::Fr));
    }
}
