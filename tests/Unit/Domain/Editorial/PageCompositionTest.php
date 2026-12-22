<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Editorial;

use APress\Core\Composition\Composition;
use App\Domain\Editorial\PageComposition;
use PHPUnit\Framework\TestCase;

/**
 * Composition d'une page (spec 12, lot T4). Les pages d'avant ce lot n'ont que
 * des blocs, ou rien : elles gardent leur mise en page.
 */
final class PageCompositionTest extends TestCase
{
    public function test_une_page_sans_composition_garde_sa_mise_en_page(): void
    {
        foreach ([null, '', '[]', 'illisible'] as $json) {
            $this->assertSame(['header', 'cover', 'body', 'pdf'], Composition::fields(PageComposition::nodes($json)));
        }
    }

    public function test_des_blocs_seuls_se_placent_entre_le_contenu_et_le_document(): void
    {
        $noeuds = PageComposition::nodes('[{"type":"heading","props":{"text":"Parcours"}}]');

        $this->assertSame(
            ['field:header', 'field:cover', 'field:body', 'heading', 'field:pdf'],
            array_column($noeuds, 'type'),
        );
    }

    public function test_une_composition_est_rendue_telle_quelle(): void
    {
        $noeuds = PageComposition::nodes('[{"type":"text"},{"type":"field:header"}]');

        $this->assertSame(['text', 'field:header'], array_column($noeuds, 'type'));
    }

    public function test_les_blocs_qui_se_suivent_forment_un_seul_segment(): void
    {
        $noeuds = PageComposition::nodes('[{"type":"field:header"},{"type":"text"},{"type":"quote"},{"type":"field:body"},{"type":"text"}]');

        $segments = PageComposition::segments($noeuds);

        $this->assertSame(['header', null, 'body', null], array_column($segments, 'section'));
        $this->assertCount(2, $segments[1]['blocks']);
        $this->assertCount(1, $segments[3]['blocks']);
    }
}
