<?php

declare(strict_types=1);

namespace Tests\Unit\Service\StaticSite;

use APress\Core\StaticSite\GenerationStore;
use APress\Core\StaticSite\PageCatalog;
use APress\Core\StaticSite\StaticHeaders;
use APress\Core\Http\Middleware\SecurityHeaders;
use APress\Core\StaticSite\SettingsGenerationStore;
use APress\Core\StaticSite\SitePageCatalog;
use APress\Core\Front\PublicPages;
use APress\Galerie\Site\GalleryPages;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\TestCase;

/**
 * Le générateur statique est celui du cœur A-Press (spec 12, §8). Le site n'en
 * fournit que ce que lui seul connaît : ses pages et ses en-têtes de sécurité.
 */
#[CoversNothing]
final class GenerateurDuCoeurTest extends TestCase
{
    public function test_le_site_ne_garde_rien_du_generateur(): void
    {
        $this->assertSame([], (array) glob(dirname(__DIR__, 4) . '/src/Service/StaticSite/*.php'));
        $this->assertDirectoryDoesNotExist(dirname(__DIR__, 4) . '/src/Domain/EcoIndex');
    }

    public function test_le_site_declare_ses_pages_au_catalogue(): void
    {
        $this->assertContains(PublicPages::class, class_implements(GalleryPages::class) ?: []);
    }

    public function test_le_coeur_remplit_ses_trois_contrats(): void
    {
        $this->assertContains(GenerationStore::class, class_implements(SettingsGenerationStore::class) ?: []);
        $this->assertContains(PageCatalog::class, class_implements(SitePageCatalog::class) ?: []);
        $this->assertContains(StaticHeaders::class, class_implements(SecurityHeaders::class) ?: []);
    }
}
