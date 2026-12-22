<?php

declare(strict_types=1);

namespace App\Domain\Editorial;

/**
 * Blocs du site nés des sections de l'accueil (spec 12, lot T5).
 *
 * Chacun montre un contenu unique, réglé une fois pour tout le site (réglages
 * `home.*`) ou tiré de la base : il se pose où l'on veut, il dit partout la même
 * chose. Type de bloc → section, qui nomme le partiel `partials/home/{section}`
 * et le formulaire de contenu.
 */
final class HomeBlock
{
    /** Dans l'ordre d'origine de l'accueil (02-front-public §2). */
    public const TYPES = [
        'accueil-banniere' => 'hero',
        'vitrine' => 'vitrine',
        'triptyque' => 'triptyque',
        'galeries' => 'galeries',
        'bande-boutique' => 'boutique',
        'atelier' => 'atelier',
        'derniers-articles' => 'actus',
        'accueil-contact' => 'contact',
    ];

    public const LABELS = [
        'hero' => 'Bannière d’accueil',
        'vitrine' => 'Vitrine (3 œuvres)',
        'triptyque' => 'Triptyque',
        'galeries' => 'Grille des galeries',
        'boutique' => 'Bande boutique',
        'atelier' => 'Atelier (portrait, bio)',
        'actus' => 'Dernières actus',
        'contact' => 'Invitation à écrire',
    ];
}
