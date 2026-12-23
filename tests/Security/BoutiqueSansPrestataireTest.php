<?php

declare(strict_types=1);

namespace Tests\Security;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * La boutique ne connaît aucun imprimeur (13-a-press-cms-complet, lot A4) : elle
 * parle à un contrat, `PrintOnDemand`, que l'extension du prestataire remplit.
 *
 * Seules exceptions : les noms historiques des colonnes et du circuit en base,
 * lus par les dépôts. Les renommer demanderait de réécrire des données en ligne.
 */
final class BoutiqueSansPrestataireTest extends TestCase
{
    /** Code du prestataire, sorti de la boutique à la seconde livraison du lot. */
    private const PRESTATAIRE = '#src/Service/Prodigi/|src/Http/Controller/Front/(Prodigi|PrintAsset)#';

    private const COLONNES = '/prodigi_(sku|sizing|order_id|status|submitted_at|auto)\b/';

    /**
     * @return iterable<string, array{string}>
     */
    public static function dossiers(): iterable
    {
        foreach (['src', 'templates', 'themes', 'resources', 'extensions/boutique'] as $dossier) {
            yield $dossier => [$dossier];
        }
    }

    #[DataProvider('dossiers')]
    public function test_la_boutique_ne_nomme_aucun_prestataire(string $dossier): void
    {
        $racine = dirname(__DIR__, 2);
        $fautes = [];
        $fichiers = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($racine . '/' . $dossier, \FilesystemIterator::SKIP_DOTS),
        );

        foreach ($fichiers as $fichier) {
            /** @var \SplFileInfo $fichier */
            $chemin = str_replace('\\', '/', substr($fichier->getPathname(), strlen($racine) + 1));
            if (preg_match(self::PRESTATAIRE, $chemin) === 1) {
                continue;
            }

            $sql = str_starts_with($chemin, 'src/Repository/') || $chemin === 'src/Domain/Shop/ProcessingMode.php';
            foreach (file($fichier->getPathname()) ?: [] as $n => $ligne) {
                $lue = $sql ? (string) preg_replace(self::COLONNES, '', $ligne) : $ligne;
                if (stripos($lue, 'prodigi') !== false) {
                    $fautes[] = $chemin . ':' . ($n + 1);
                }
            }
        }

        $this->assertSame([], $fautes);
    }
}
