<?php

declare(strict_types=1);

namespace APress\Core\Media;

/**
 * Accroche « usages d'un média » : qui se sert d'images le déclare ici.
 *
 * La médiathèque refuse de supprimer une image employée. Un contenu qui
 * n'annonce pas ses images les laisserait donc disparaître de ses pages.
 */
interface MediaUsageProvider
{
    /**
     * @return list<MediaUsage>
     */
    public function usagesOf(int $mediaId): array;

    /**
     * Comptes rapides pour la liste de la médiathèque.
     *
     * @param  list<int> $mediaIds
     * @return array<int, int> identifiant => nombre d'usages, sans les images libres
     */
    public function countsFor(array $mediaIds): array;
}
