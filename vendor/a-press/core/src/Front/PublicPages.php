<?php

declare(strict_types=1);

namespace APress\Core\Front;

/**
 * Accroche : pages publiques d'une extension, à générer et à inscrire au sitemap.
 */
interface PublicPages
{
    /**
     * @return iterable<PublicPage>
     */
    public function pages(): iterable;
}
