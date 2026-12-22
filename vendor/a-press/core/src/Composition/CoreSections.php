<?php

declare(strict_types=1);

namespace APress\Core\Composition;

/**
 * Sections universelles : celles qu'une page de tout site peut porter.
 */
final class CoreSections
{
    public static function registry(): SectionRegistry
    {
        [$page, $rubrique, $contact] = [TemplateKind::Page, TemplateKind::Rubrique, TemplateKind::Contact];
        $registry = new SectionRegistry();

        $registry->register(new SectionType('breadcrumb', 'Fil d’Ariane', [$page, $rubrique]));
        $registry->register(new SectionType('header', 'Titre', [$page, $rubrique, $contact], [$page, $rubrique, $contact]));
        $registry->register(new SectionType('cover', 'Image de couverture', [$page, $rubrique]));
        $registry->register(new SectionType('body', 'Contenu', [$page, $rubrique, $contact], [$page]));
        $registry->register(new SectionType('children', 'Pages de la rubrique', [$rubrique], [$rubrique]));
        $registry->register(new SectionType('form', 'Formulaire', [$contact], [$contact]));

        return $registry;
    }
}
