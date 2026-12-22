<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Editorial;

use App\Domain\Editorial\PageTree;
use PHPUnit\Framework\TestCase;

/**
 * Hiérarchie des pages, pour la liste et le choix de la page parente.
 */
final class PageTreeTest extends TestCase
{
    public function test_les_enfants_suivent_leur_parent_avec_leur_niveau(): void
    {
        $arbre = PageTree::flatten([self::page(1), self::page(2), self::page(3, 1), self::page(4, 3)]);

        $this->assertSame([1, 3, 4, 2], array_column($arbre, 'id'));
        $this->assertSame([0, 1, 2, 0], array_column($arbre, 'depth'));
    }

    public function test_une_boucle_ou_un_parent_disparu_ne_fait_perdre_aucune_page(): void
    {
        $arbre = PageTree::flatten([self::page(1, 2), self::page(2, 1), self::page(3, 99)]);

        $ids = array_column($arbre, 'id');
        sort($ids);
        $this->assertSame([1, 2, 3], $ids);
    }

    public function test_une_page_ne_se_range_ni_sous_elle_meme_ni_sous_sa_descendance(): void
    {
        $pages = [self::page(1), self::page(2, 1), self::page(3, 2), self::page(4)];

        $this->assertSame([4], array_column(PageTree::parentsFor(1, $pages), 'id'));
        $this->assertSame([1, 2, 3, 4], array_column(PageTree::parentsFor(null, $pages), 'id'));
    }

    /**
     * @return array<string, mixed>
     */
    private static function page(int $id, ?int $parent = null): array
    {
        return ['id' => $id, 'parent_id' => $parent];
    }
}
