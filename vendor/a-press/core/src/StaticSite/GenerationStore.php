<?php

declare(strict_types=1);

namespace APress\Core\StaticSite;

use DateTimeImmutable;

/**
 * Où le site garde l'état de sa dernière génération.
 *
 * load() ne doit JAMAIS répondre depuis un cache : le générateur relit l'état
 * après avoir rendu toutes les pages, pour savoir si une invalidation est
 * survenue entre-temps.
 */
interface GenerationStore
{
    public function load(): GenerationState;

    public function save(GenerationState $state, DateTimeImmutable $now): void;
}
