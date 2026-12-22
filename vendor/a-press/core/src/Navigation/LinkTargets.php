<?php

declare(strict_types=1);

namespace APress\Core\Navigation;

/**
 * Accroche : destinations qu'une extension propose aux menus et aux boutons.
 */
interface LinkTargets
{
    /**
     * @return list<LinkTarget>
     */
    public function targets(): array;
}
