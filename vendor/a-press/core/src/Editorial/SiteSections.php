<?php

declare(strict_types=1);

namespace APress\Core\Editorial;

use APress\Core\Composition\CoreSections;
use APress\Core\Composition\SectionRegistry;
use APress\Core\Composition\SectionType;
use APress\Core\Composition\TemplateKind;

/**
 * Sections des templates de ce site : celles du cœur, plus le document PDF des
 * pages, la carte et la mention RGPD de la page contact, la fin d'une actu.
 */
final class SiteSections
{
    public static function registry(): SectionRegistry
    {
        $registry = CoreSections::registry();

        $registry->register(new SectionType('pdf', 'Document PDF', [TemplateKind::Page, TemplateKind::Rubrique], illustration: 'document'));
        $registry->register(new SectionType('map', 'Carte', [TemplateKind::Contact]));
        $registry->register(new SectionType('rgpd', 'Mention sur les données', [TemplateKind::Contact], illustration: 'body'));

        // Actus (lot T5) : ce qui suit l'article, réglé dans Apparence.
        $registry->register(new SectionType('cta', 'Bouton de fin d’actualité', [TemplateKind::Page], illustration: 'button'));
        $registry->register(new SectionType('back', 'Retour à la rubrique', [TemplateKind::Page], illustration: 'breadcrumb'));

        return $registry;
    }
}
