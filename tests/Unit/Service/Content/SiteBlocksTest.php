<?php

declare(strict_types=1);

namespace Tests\Unit\Service\Content;

use APress\Core\Composition\BlockType;
use APress\Core\Extension\Hooks;
use App\Service\Content\SiteBlocks;
use PHPUnit\Framework\TestCase;
use Tests\Support\Doubles\RecordingLogger;

/**
 * Le moteur de blocs vient du cœur A-Press (spec 12, lot T1). Le site n'y
 * ajoute que ses blocs propres et ceux de ses extensions.
 */
final class SiteBlocksTest extends TestCase
{
    public function test_le_site_ajoute_la_carte_aux_blocs_du_coeur(): void
    {
        $registre = SiteBlocks::registry(new Hooks(), new RecordingLogger());

        $this->assertTrue($registre->has('text'));
        $this->assertSame('Carte interactive', $registre->definition('map')?->label);
        $this->assertSame(['structure', 'base', 'dynamique'], array_keys($registre->categories()));
    }

    public function test_le_modele_d_appel_a_l_action_mene_a_la_galerie(): void
    {
        $modeles = SiteBlocks::registry(new Hooks(), new RecordingLogger())->presets();

        $this->assertSame(['hero', 'section-1', 'section-2', 'section-3', 'media-text', 'cta'], array_keys($modeles));
        $this->assertStringContainsString('"url":"\/fr\/galerie"', (string) json_encode($modeles['cta']['blocks']));
    }

    public function test_le_bloc_d_une_extension_active_entre_dans_la_palette(): void
    {
        $hooks = new Hooks();
        $hooks->addBlockType(new BlockType('agenda', 'Agenda', 'A', 'dynamique', []));

        $this->assertArrayHasKey('agenda', SiteBlocks::registry($hooks, new RecordingLogger())->toArray());
    }

    public function test_le_site_n_a_plus_de_moteur_de_blocs_a_lui(): void
    {
        $src = dirname(__DIR__, 4) . '/src';

        $retirees = ['Domain/Editorial/Block', 'Domain/Editorial/BlockCatalog', 'Domain/Editorial/ContentBlock',
            'Service/Content/BlockSanitizer', 'Service/Content/BlockPlacement', 'Service/Content/HtmlSanitizer'];

        foreach ($retirees as $classe) {
            $this->assertFileDoesNotExist($src . '/' . $classe . '.php');
        }
    }
}
