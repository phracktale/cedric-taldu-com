<?php

declare(strict_types=1);

namespace Tests\Integration;

use APress\Core\Composition\CoreBlocks;
use App\Repository\Admin\SiteMediaUsages;
use Tests\Support\DatabaseTestCase;
use Tests\Support\Factory\ArtworkFactory;
use Tests\Support\Factory\CategoryFactory;
use Tests\Support\Factory\MediaFactory;

/**
 * 04-back-office §7 : « Suppression refusée si le média est utilisé ; la liste
 * des usages est affichée. » Le site déclare les siens à la médiathèque du cœur.
 */
final class SiteMediaUsagesTest extends DatabaseTestCase
{
    public function test_les_liens_directs_sont_comptes_par_image(): void
    {
        $partagee = (new MediaFactory($this->pdo))->create();
        $libre = (new MediaFactory($this->pdo))->create();
        $galerie = (new CategoryFactory($this->pdo))->withCover($partagee)->translated('fr', 'encres', 'Encres')->create();
        (new ArtworkFactory($this->pdo))->withPrimaryMedia($partagee)->create($galerie);

        $this->assertSame([$partagee => 2], $this->usages()->countsFor([$partagee, $libre]));
        $this->assertCount(2, $this->usages()->usagesOf($partagee));
        $this->assertSame([], $this->usages()->usagesOf($libre));
    }

    public function test_sans_image_il_n_y_a_rien_a_compter(): void
    {
        $this->assertSame([], $this->usages()->countsFor([]));
    }

    private function usages(): SiteMediaUsages
    {
        return new SiteMediaUsages($this->pdo, CoreBlocks::registry());
    }
}
