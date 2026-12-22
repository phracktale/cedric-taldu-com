<?php

declare(strict_types=1);

namespace APress\Core\Composition;

use DateTimeImmutable;

/**
 * Bibliothèque de blocs réutilisables du site.
 */
interface BlockLibrary
{
    /**
     * @param list<int> $ids
     * @return array<int, ContentBlock> par identifiant ; un bloc disparu est absent
     */
    public function findByIds(array $ids): array;

    /**
     * @param string $blocks JSON de blocs, DÉJÀ assaini, dans la langue de référence
     * @return int identifiant du bloc créé
     */
    public function create(string $name, string $blocks, DateTimeImmutable $now): int;
}
