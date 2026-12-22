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
    'nav.gallery' => 'Galerie',
    'nav.gallery_open' => 'Afficher les galeries',
    'gallery.intro' => 'Les œuvres, rassemblées par technique et par recherche.',
    'gallery.all_works' => 'Voir toutes les œuvres',
    'gallery.all_works_title' => 'Toutes les œuvres',
    'nav.cart' => 'Panier',

    // Pied de page
    'footer.terms' => 'CGV',
    'footer.contact' => 'Contact',

    // Bandeau de préproduction

    // Panier
    'cart.title' => 'Votre panier',
    'cart.empty' => 'Votre panier est vide.',
    'cart.item' => 'Article',
    'cart.quantity' => 'Quantité',
    'cart.amount' => 'Montant',
    'cart.remove' => 'Retirer',
    'cart.update' => 'Mettre à jour',
    'cart.subtotal' => 'Sous-total',
    'cart.reminder' => 'Les frais de port et la TVA éventuelle sont calculés à l’étape suivante.',
    'cart.checkout' => 'Passer la commande',
    'cart.added' => 'Ajouté au panier.',
    'cart.view' => 'Voir le panier',
    'cart.confirm_title' => 'Confirmer l’ajout',
    'cart.confirm_intro' => 'Confirmez l’ajout de cet article à votre panier.',
    'cart.confirm_button' => 'Ajouter au panier',

    // Formulaires (éléments partagés)

    // Tunnel de commande
    'checkout.title' => 'Votre commande',
    'checkout.summary' => 'Récapitulatif',
    'checkout.your_details' => 'Vos coordonnées',
    'checkout.name' => 'Nom',
    'checkout.email' => 'Adresse e-mail',
    'checkout.phone' => 'Téléphone (facultatif)',
    'checkout.delivery_method' => 'Mode de remise',
    'checkout.shipping' => 'Expédition :carrier',
    'checkout.pickup' => 'Remise en main propre (:place et :radius km alentour)',
    'checkout.appointment' => 'Livraison sur rendez-vous (œuvre hors gabarit)',
    'checkout.appointment_price' => 'À convenir',
    'checkout.appointment_notice' => 'Œuvre hors gabarit : pas d’expédition automatique. Après la commande, nous convenons ensemble des modalités de livraison, par téléphone ou visio.',
    'checkout.shipping_address' => 'Adresse de livraison',
    'checkout.address' => 'Adresse',
    'checkout.address_line2' => 'Complément (facultatif)',
    'checkout.postal_code' => 'Code postal',
    'checkout.city' => 'Ville',
    'checkout.country' => 'Pays',
    'checkout.note' => 'Note (facultative)',
    'checkout.accept_terms' => 'J’accepte les conditions générales de vente',
    'checkout.privacy' => '— vos données servent à traiter la commande :',
    'checkout.privacy_link' => 'politique de confidentialité',
    'checkout.read' => '(lire)',
    'checkout.pdf' => '(PDF)',
    'checkout.pay' => 'Procéder au paiement',
    'checkout.delivery' => 'Livraison',
    'checkout.travel_free' => 'Frais de déplacement offerts',
    'checkout.on_request' => 'Sur devis',
    // Port sur devis (2026-10-26) : le tunnel l'explique au lieu de renvoyer au panier.
    'checkout.quote_required' => 'Les frais de port de « :oeuvre » sont établis sur devis : écrivez-nous pour la commander, nous vous répondrons avec le montant.',
    'checkout.quote_contact' => 'Demander le devis de port',
    'checkout.quote_rejected' => 'Les frais de port de cette commande sont établis sur devis : écrivez-nous pour la commander.',
    'checkout.shipping_cost' => 'Frais de port',
    'checkout.total' => 'Total',
    'checkout.delivery_estimate' => 'Réception estimée entre le :from et le :to.',
    'checkout.no_withdrawal' => 'Sans droit de rétractation (article L221-28 du Code de la consommation) : :items, imprimé à la demande pour vous.',
    'checkout.pickup_notice' => 'Remise en main propre sur rendez-vous, après confirmation du paiement, dans un rayon de :radius km autour de l’atelier (:place). Au-delà, choisissez l’expédition.',
    'checkout.shipping_note' => 'Tarif pour la France ; ajusté selon la destination.',
    'checkout.payment_secure' => 'Paiement sécurisé par carte bancaire via Stripe.',

    // Confirmation de commande
    'confirmation.pending_title' => 'Paiement en cours de confirmation',
    'confirmation.pending_text' => 'Votre paiement est en cours de traitement. Cette page se met à jour automatiquement.',
    'confirmation.paid_title' => 'Merci pour votre commande',
    'confirmation.paid_text' => 'Votre paiement a bien été reçu. Un e-mail de confirmation vous a été envoyé.',
    'confirmation.failed_title' => 'Commande non aboutie',
    'confirmation.failed_text' => 'Le paiement n’a pas abouti. Aucun montant ne vous a été prélevé.',
    'confirmation.reference' => 'Référence',
    'confirmation.total' => 'Total',
    'confirmation.back_home' => 'Retour à l’accueil',

    // Accueil
    'home.hero_cta' => 'Voir les œuvres',
    'home.showcase_label' => 'Œuvres en vitrine',
    'home.galleries_eyebrow' => 'Galeries',
    'home.galleries_title' => 'Le travail, par technique',
    'home.gallery_link' => 'Voir :name',
    'home.studio_portrait' => 'Portrait d’atelier',
    'home.studio_cta' => 'Parcours et démarche',
    'home.shop_cta' => 'Voir les œuvres disponibles',
    'home.triptych_cta' => 'Lire le livret',
    'home.news_eyebrow' => 'Actualités',
    'home.news_title' => 'Expositions et travail en cours',

    // Fiche œuvre
    'artwork.zoom' => 'Cliquer pour agrandir',
    'artwork.acquire' => 'Acquérir cette œuvre',
    'artwork.ask_question' => 'Poser une question',
    'artwork.prints' => 'Reproductions',
    'artwork.editions_remaining' => ':count exemplaire(s) restant(s)',
    'artwork.add_to_cart' => 'Ajouter au panier',
    'artwork.related' => 'De la même série',
    'artwork.oversized' => 'Hors gabarit — livraison organisée sur rendez-vous, par téléphone ou visio.',
    'artwork.available_in_shop' => 'Disponible en boutique',
    'artwork.original_available' => 'Original disponible',
    'artwork.original_heading' => 'Œuvre originale — pièce unique',
    'artwork.acquire_original' => 'Acquérir l’œuvre originale',
    // Exemplaires vendus en quantité (2026-10-27).
    'artwork.copies_heading' => 'En vente',
    'artwork.add_to_cart' => 'Ajouter au panier',
    'artwork.prints_heading' => 'Tirages de cette œuvre',
    'artwork.fine_art_heading' => 'Tirage Fine Art',
    'artwork.fine_art_desc' => 'Impression d’art à la demande — choix du format.',
    'artwork.prints_no_withdrawal' => 'Ces tirages sont imprimés à la demande pour vous par notre prestataire : ils ne bénéficient pas du droit de rétractation (article L221-28 du Code de la consommation).',
    'artwork.limited_heading' => 'Édition limitée rehaussée à la main',
    'artwork.limited_desc' => 'Numérotée, signée et reprise à l’encre par l’artiste.',

    // Rubrique
    'category.series' => 'Séries',
    'category.all' => 'Toutes',
    'category.works' => 'Œuvres',
    'category.pagination' => 'Pagination',
    'category.empty' => 'Aucune œuvre à afficher pour l’instant.',

    // Contact
    'contact.about' => 'Votre question concerne l’œuvre :',
    'nav.account' => 'Mon compte',
    'account.login_intro' => 'Indiquez l’adresse e-mail utilisée pour vos commandes : nous vous envoyons un lien de connexion, sans mot de passe.',
    'account.email' => 'Adresse e-mail',
    'account.send_link' => 'Recevoir le lien',
    'account.link_sent' => 'Si cette adresse a passé commande, un lien de connexion vient de lui être envoyé. Il est valable 20 minutes.',
    'account.throttled' => 'Trop de demandes : réessayez dans quelques minutes.',
    'account.invalid_link' => 'Ce lien n’est plus valable. Demandez-en un nouveau ci-dessous.',
    'account.orders' => 'Mes commandes',
    'account.no_orders' => 'Aucune commande pour le moment.',
    'account.order' => 'Commande',
    'account.date' => 'Date',
    'account.status' => 'Statut',
    'account.newsletter_title' => 'Newsletter',
    'account.newsletter_on' => 'Vous recevez les actualités de l’atelier.',
    'account.newsletter_off' => 'Vous ne recevez pas les actualités de l’atelier.',
    'account.subscribe' => 'M’abonner',
    'account.unsubscribe' => 'Me désinscrire',
    'account.logout' => 'Se déconnecter',
    'account.back' => 'Retour à mes commandes',
    'account.items' => 'Articles',
    'account.shipping_address' => 'Livraison',
    'account.billing_address' => 'Facturation',
    'account.billing_same' => 'Identique à l’adresse de livraison.',
    'account.payment' => 'Paiement',
    'account.paid_on' => 'Payée le',
    'account.payment_ref' => 'Référence de transaction',
    'account.tracking' => 'Suivi',
    'account.invoice' => 'Télécharger la facture (PDF)',
    'newsletter.consent' => 'Je souhaite recevoir les actualités de l’atelier (expositions, nouvelles œuvres). '
        . 'Désinscription possible à tout moment.',
    'newsletter.unsubscribe_title' => 'Se désinscrire de la newsletter',
    'newsletter.unsubscribe_intro' => 'Vous ne recevrez plus les actualités de l’atelier à l’adresse :email.',
    'newsletter.unsubscribe_confirm' => 'Confirmer la désinscription',
    'newsletter.unsubscribed' => 'C’est fait : vous êtes désinscrit de la newsletter.',
    'newsletter.invalid_link' => 'Ce lien de désinscription n’est pas valide.',

    // Journal / actus
    // Retours Search Console du 2026-10-26.
];
