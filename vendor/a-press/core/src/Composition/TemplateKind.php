<?php

declare(strict_types=1);

namespace APress\Core\Composition;

/**
 * Type de page auquel une template s'applique.
 */
enum TemplateKind: string
{
    case Page = 'page';
    case Rubrique = 'rubrique';
    case Contact = 'contact';

    public function label(): string
    {
        return match ($this) {
            self::Page => 'Page',
            self::Rubrique => 'Rubrique',
            self::Contact => 'Contact',
        };
    }
}
