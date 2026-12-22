<?php

declare(strict_types=1);

namespace Tests\Security;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Le code ne nomme aucun artiste (13-a-press-cms-complet, lot A0) : nom, ville
 * et adresses vivent dans les réglages, l'environnement et le thème. Une valeur
 * oubliée ici ferait écrire le site d'un artiste au nom d'un autre, ou partir
 * ses messages chez lui.
 */
final class CodeSansArtisteTest extends TestCase
{
    /**
     * @return iterable<string, array{string}>
     */
    public static function dossiers(): iterable
    {
        foreach (['src', 'config', 'templates', 'extensions', 'resources'] as $dossier) {
            yield $dossier => [$dossier];
        }
    }

    #[DataProvider('dossiers')]
    public function test_aucun_nom_ni_ville_d_artiste(string $dossier): void
    {
        $racine = dirname(__DIR__, 2);
        $fautes = [];
        $fichiers = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($racine . '/' . $dossier, \FilesystemIterator::SKIP_DOTS),
        );

        foreach ($fichiers as $fichier) {
            /** @var \SplFileInfo $fichier */
            foreach (file($fichier->getPathname()) ?: [] as $n => $ligne) {
                if (preg_match('/taldu|amiens|hauts-de-france/i', $ligne) === 1) {
                    $fautes[] = substr($fichier->getPathname(), strlen($racine) + 1) . ':' . ($n + 1);
                }
            }
        }

        $this->assertSame([], $fautes);
    }
}
