<?php

declare(strict_types=1);

namespace Tests\Unit\Service\StaticSite;

use APress\Core\StaticSite\GenerationStore;
use APress\Core\StaticSite\PageCatalog;
use APress\Core\StaticSite\StaticHeaders;
use App\Http\Middleware\SecurityHeaders;
use App\Service\StaticSite\SettingsGenerationStore;
use App\Service\StaticSite\SitePageCatalog;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\TestCase;

/**
 * Le générateur statique est celui du cœur A-Press (spec 12, §8). Le site n'en
 * fournit que ce que lui seul connaît : ses pages, l'endroit où l'état est
 * enregistré et ses en-têtes de sécurité.
 */
#[CoversNothing]
final class GenerateurDuCoeurTest extends TestCase
{
    public function test_le_site_ne_garde_que_ses_deux_implementations(): void
    {
        $fichiers = array_map(basename(...), (array) glob(dirname(__DIR__, 4) . '/src/Service/StaticSite/*.php'));

        $this->assertSame(['SettingsGenerationStore.php', 'SitePageCatalog.php'], $fichiers);
        $this->assertDirectoryDoesNotExist(dirname(__DIR__, 4) . '/src/Domain/EcoIndex');
    }

    public function test_le_site_remplit_les_trois_contrats_du_coeur(): void
    {
        $this->assertContains(GenerationStore::class, class_implements(SettingsGenerationStore::class) ?: []);
        $this->assertContains(PageCatalog::class, class_implements(SitePageCatalog::class) ?: []);
        $this->assertContains(StaticHeaders::class, class_implements(SecurityHeaders::class) ?: []);
    }
}
