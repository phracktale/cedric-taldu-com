<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Editorial;

use App\Domain\Editorial\TermsPdf;
use APress\Core\I18n\Locale;
use PHPUnit\Framework\TestCase;

/** Version PDF des CGV, par langue (lot A0) : un réglage, plus un nom de fichier dans le code. */
final class TermsPdfTest extends TestCase
{
    public function test_sans_reglage_aucun_document(): void
    {
        $this->assertNull(TermsPdf::fromStored([])->path(Locale::Fr));
    }

    public function test_chaque_langue_a_son_document(): void
    {
        $pdf = TermsPdf::fromStored(['fr' => 'documents/cgv-fr.pdf', 'en' => 'documents/cgv-en.pdf']);

        $this->assertSame('documents/cgv-fr.pdf', $pdf->path(Locale::Fr));
        $this->assertSame('documents/cgv-en.pdf', $pdf->path(Locale::En));
    }

    public function test_un_chemin_hors_des_documents_est_refuse(): void
    {
        foreach (['../.env', 'documents/../../.env', '/documents/a.pdf', 'documents/a.php', "documents/a.pdf\n", 'https://x.test/a.pdf', 3] as $chemin) {
            $this->assertNull(TermsPdf::fromStored(['fr' => $chemin])->path(Locale::Fr));
        }
    }
}
