<?php

declare(strict_types=1);

namespace APress\Core\Media;

/** Un endroit où une image sert, et l'écran où l'en retirer. */
final class MediaUsage
{
    /**
     * @param string $adminPath chemin sans le préfixe du site (« /admin/pages/3 »)
     */
    public function __construct(
        public readonly string $label,
        public readonly string $adminPath,
    ) {
    }
}
