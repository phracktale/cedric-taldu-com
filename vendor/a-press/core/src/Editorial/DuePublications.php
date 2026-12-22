<?php

declare(strict_types=1);

namespace APress\Core\Editorial;

use APress\Core\StaticSite\GenerationStore;
use APress\Core\StaticSite\Invalidator;
use APress\Core\Repository\PageRepository;
use DateTimeImmutable;
use Exception;

/**
 * Publication programmée (spec 12, lot T5). Rien ne tourne en tâche de fond sur
 * un mutualisé : la première visite après l'heure dite périme le site statique,
 * et PHP sert les pages à jour jusqu'à la génération suivante.
 */
final class DuePublications
{
    public function __construct(
        private readonly GenerationStore $store,
        private readonly PageRepository $pages,
        private readonly Invalidator $invalidator,
    ) {
    }

    public function apply(): void
    {
        $etat = $this->store->load();

        if ($etat->at === null || $etat->stale) {
            return;
        }

        try {
            $genere = new DateTimeImmutable($etat->at);
        } catch (Exception) {
            return;
        }

        if ($this->pages->becameVisibleSince($genere)) {
            $this->invalidator->invalidate();
        }
    }
}
