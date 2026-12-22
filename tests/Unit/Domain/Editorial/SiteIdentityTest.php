<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Editorial;

use App\Domain\Editorial\SiteIdentity;
use APress\Core\I18n\Locale;
use PHPUnit\Framework\TestCase;

/**
 * Paramètres › Global (retours du 2026-09-25) : l'identité du site — nom de
 * l'artiste, accroche, métier, ville, réseaux — n'est plus écrite en dur. Sans
 * réglage, elle est vide (lot A0).
 */
final class SiteIdentityTest extends TestCase
{
    public function test_sans_reglage_le_site_n_a_pas_de_nom(): void
    {
        $site = SiteIdentity::fromStored([]);

        $this->assertSame('', $site->name);
        $this->assertSame('', $site->tagline(Locale::Fr));
        $this->assertSame('', $site->role(Locale::En));
        $this->assertSame('', $site->jobTitle());
        $this->assertSame('', $site->city);
        $this->assertSame((int) date('Y'), $site->since);
        $this->assertSame('', $site->homeTitle(Locale::Fr));
        $this->assertSame([], $site->socialLinks());
    }

    public function test_un_metier_sans_nom_fait_un_titre_sans_separateur(): void
    {
        $this->assertSame('Peintre', SiteIdentity::fromStored(['role' => ['fr' => 'Peintre']])->homeTitle(Locale::Fr));
    }

    public function test_la_saisie_complete_l_identite(): void
    {
        [$site, $erreurs] = SiteIdentity::fromForm([
            'nom' => 'Marie Dupont',
            'accroche_fr' => 'peintre — Lille', 'accroche_en' => '',
            'metier_fr' => 'Peintre, Lille', 'metier_en' => 'Painter, Lille',
            'ville' => 'Lille', 'depuis' => '2019',
            'titre_accueil_fr' => '', 'titre_accueil_en' => '',
            'reseau_0' => 'https://www.instagram.com/mariedupont', 'reseau_1' => '', 'reseau_2' => 'https://exemple.art/', 'reseau_3' => '',
        ]);

        $this->assertSame([], $erreurs);
        $this->assertSame('Marie Dupont', $site->name);
        // Anglais vide : repli sur le français.
        $this->assertSame('peintre — Lille', $site->tagline(Locale::En));
        // Titre d'accueil vide : nom et métier.
        $this->assertSame('Marie Dupont | Peintre, Lille', $site->homeTitle(Locale::Fr));
        $this->assertSame([
            ['url' => 'https://www.instagram.com/mariedupont', 'label' => 'Instagram'],
            ['url' => 'https://exemple.art/', 'label' => 'exemple.art'],
        ], $site->socialLinks());
        $this->assertSame($site->toArray(), SiteIdentity::fromStored($site->toArray())->toArray());
    }

    public function test_les_saisies_invalides_sont_signalees(): void
    {
        [, $erreurs] = SiteIdentity::fromForm([
            'nom' => '', 'ville' => 'Lille', 'depuis' => '1850',
            'reseau_0' => 'javascript:alert(1)',
        ]);

        $this->assertSame([
            'Nom : obligatoire.',
            'Première année : entre 1900 et l’année en cours.',
            'Réseau « javascript:alert(1) » : une adresse en https://.',
        ], $erreurs);
    }
}
