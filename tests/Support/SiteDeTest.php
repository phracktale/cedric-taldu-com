<?php

declare(strict_types=1);

namespace Tests\Support;

use PDO;

/**
 * Les réglages d'un site d'artiste en service, pour les tests qui traversent
 * les pages. Le code n'a plus de valeurs à lui (13-a-press-cms-complet, lot A0) :
 * sans ces réglages, un site est vierge.
 */
final class SiteDeTest
{
    public const REGLAGES = [
        'site.identity' => [
            'name' => 'Cédric Taldu',
            'tagline' => ['fr' => 'artiste plasticien — Amiens', 'en' => 'visual artist — Amiens, France'],
            'role' => ['fr' => 'Artiste plasticien, Amiens, Hauts-de-France', 'en' => 'Visual artist, Amiens, France'],
            'city' => 'Amiens',
            'since' => 2025,
            'home_title' => [
                'fr' => 'Cédric Taldu | Artiste peintre et dessinateur à Amiens',
                'en' => 'Cédric Taldu | Visual artist in Amiens, France',
            ],
            'socials' => [],
        ],
        'shop.seller' => [
            'name' => 'Cédric Taldu',
            'address' => "25 allée des Lilas\n80470 Dreuil-lès-Amiens\nFrance",
            'siret' => '495 376 436 00046',
            'email' => 'contact@cedrictaldu.com',
            'extra' => 'Maison des artistes n° T174380',
        ],
        'shipping.hand_delivery' => ['lat' => 49.8942, 'lng' => 2.2957, 'radius_km' => 30, 'place' => 'Amiens'],
        'shop.terms_pdf' => [
            'fr' => 'documents/cgv-cedric-taldu-fr.pdf',
            'en' => 'documents/cgv-cedric-taldu-en.pdf',
        ],
    ];

    public static function installer(PDO $pdo): void
    {
        $ecriture = $pdo->prepare('REPLACE INTO settings (`key`, value, updated_at) VALUES (:k, :v, NOW())');
        foreach (self::REGLAGES as $cle => $valeur) {
            $ecriture->execute(['k' => $cle, 'v' => json_encode($valeur, JSON_THROW_ON_ERROR)]);
        }
    }

    /** Un site tout juste installé : aucun de ces réglages. */
    public static function vider(PDO $pdo): void
    {
        $effacement = $pdo->prepare('DELETE FROM settings WHERE `key` = :k');
        foreach (array_keys(self::REGLAGES) as $cle) {
            $effacement->execute(['k' => $cle]);
        }
    }

    /** Le texte des CGV de l'artiste, tel que la migration 0009 l'a posé. */
    public static function installerLesCgv(PDO $pdo): void
    {
        self::jouer($pdo, '0009_cgv_contenu.sql');
    }

    /** Joue une migration, une instruction à la fois : exec() ne signale que l'erreur de la première. */
    public static function jouer(PDO $pdo, string $migration): void
    {
        $sql = (string) file_get_contents(dirname(__DIR__, 2) . '/migrations/' . $migration);
        foreach (preg_split('/;\s*\n/', (string) preg_replace('/^--.*$/m', '', $sql)) ?: [] as $instruction) {
            if (trim($instruction) !== '') {
                $pdo->exec($instruction);
            }
        }
    }
}
