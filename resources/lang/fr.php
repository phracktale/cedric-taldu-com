<?php

/**
 * Catalogue de traduction — français (05-i18n-seo §4).
 *
 * Tableau PLAT de clés. `en.php` porte EXACTEMENT les mêmes clés : le test de
 * parité (tests/Unit/Service/I18n/TranslationCatalogTest) échoue sinon. Les
 * clés sont regroupées par domaine (`nav.*`, `shop.*`, …) pour se retrouver.
 *
 * @return array<string, string>
 */

declare(strict_types=1);

return [
    // Navigation et ossature
    'gallery.intro' => 'Les œuvres, rassemblées par technique et par recherche.',

    // Pied de page
    'footer.terms' => 'CGV',
    'footer.contact' => 'Contact',

    // Accueil
    'home.hero_cta' => 'Voir les œuvres',
    'home.galleries_title' => 'Le travail, par technique',
    'home.studio_portrait' => 'Portrait d’atelier',
    'home.studio_cta' => 'Parcours et démarche',
    'home.triptych_cta' => 'Lire le livret',
    'home.news_eyebrow' => 'Actualités',
    'home.news_title' => 'Expositions et travail en cours',

    // Contact
    'contact.about' => 'Votre question concerne l’œuvre :',
    'newsletter.consent' => 'Je souhaite recevoir les actualités de l’atelier (expositions, nouvelles œuvres). '
        . 'Désinscription possible à tout moment.',
    'newsletter.unsubscribe_title' => 'Se désinscrire de la newsletter',
    'newsletter.unsubscribe_intro' => 'Vous ne recevrez plus les actualités de l’atelier à l’adresse :email.',
    'newsletter.unsubscribe_confirm' => 'Confirmer la désinscription',
    'newsletter.unsubscribed' => 'C’est fait : vous êtes désinscrit de la newsletter.',
    'newsletter.invalid_link' => 'Ce lien de désinscription n’est pas valide.',
];
