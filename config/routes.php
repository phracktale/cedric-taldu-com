<?php

/**
 * Table de routes.
 *
 * Aucune decouverte automatique : la liste se lit d'un coup d'œil, et les tests
 * de securite la parcourent — CsrfTest verifie que chaque route non-GET est
 * protegee, AuthTest qu'aucune route d'administration n'est ouverte, BasePathTest
 * rejoue chaque route sous prefixe.
 *
 * Les SEGMENTS sont traduits, pas seulement les slugs (05-i18n-seo §2) :
 * « /fr/galerie/encres » contre « /en/gallery/inks ». Une entree par langue,
 * sous le meme nom de route.
 *
 * @return list<APress\Core\Route>
 */

declare(strict_types=1);

use APress\Core\Route;
use App\Http\Controller\Admin\AccountController;
use App\Http\Controller\Admin\ArtworkController as AdminArtworkController;
use App\Http\Controller\Admin\AuthController;
use App\Http\Controller\Admin\PasswordController;
use App\Http\Controller\Admin\CategoryController as AdminCategoryController;
use App\Http\Controller\Admin\DashboardController;
use APress\Core\Site\EditorialRoutes;
use APress\Core\Site\MediaRoutes;
use App\Http\Controller\Admin\AppearanceController;
use App\Http\Controller\Admin\LegacyController;
use App\Http\Controller\Admin\GalleryPageController;
use App\Http\Controller\Admin\LayoutController;
use App\Http\Controller\Admin\NewsletterController as AdminNewsletterController;
use App\Http\Controller\Front\NewsletterController;
use App\Http\Controller\Front\ArtworkController;
use App\Http\Controller\Front\CategoryController;
use App\Http\Controller\Front\GalleryController;

$slug = ['slug' => Route::SLUG];
$id = ['id' => Route::ID];
$nom = ['name' => Route::SLUG];
// Clef de section : validée sur liste blanche par le contrôleur (404 sinon).
$section = ['section' => '[a-z0-9]{1,20}'];
// Jeton des liens « mot de passe oublié » : 32 octets en hexadécimal.
$jeton = ['token' => '[0-9a-f]{64}'];
$idEtSerie = ['id' => Route::ID, 'serie' => Route::ID];

return [
    // Accueil, actus, pages à code fixe, contact, sitemap : portés par le cœur.
    ...EditorialRoutes::publicRoutes(),

    // Rubrique
    // Page mère « Galerie » et toutes les œuvres (revue du 2026-09-24).
    new Route('gallery.index', 'GET', '/fr/galerie', [GalleryController::class, 'index'], locale: 'fr'),
    new Route('gallery.index', 'GET', '/en/gallery', [GalleryController::class, 'index'], locale: 'en'),
    new Route('artwork.index', 'GET', '/fr/oeuvres', [GalleryController::class, 'works'], locale: 'fr'),
    new Route('artwork.index', 'GET', '/en/works', [GalleryController::class, 'works'], locale: 'en'),
    new Route('category.show', 'GET', '/fr/galerie/{slug}', [CategoryController::class, 'show'], locale: 'fr', requirements: $slug),
    new Route('category.show', 'GET', '/en/gallery/{slug}', [CategoryController::class, 'show'], locale: 'en', requirements: $slug),

    // Fiche œuvre
    new Route('artwork.show', 'GET', '/fr/oeuvre/{slug}', [ArtworkController::class, 'show'], locale: 'fr', requirements: $slug),
    new Route('artwork.show', 'GET', '/en/artwork/{slug}', [ArtworkController::class, 'show'], locale: 'en', requirements: $slug),

    // Actus (blog) — liste paginée et article. Segments traduits (05-i18n §2).

    // Pages éditoriales à code fixe (segments traduits, 05-i18n §2).

    // Désinscription de la newsletter par lien signé (revue du 2026-09-24).
    new Route('newsletter.unsubscribe.confirm', 'GET', '/fr/newsletter/desinscription', [NewsletterController::class, 'confirm'], locale: 'fr'),
    new Route('newsletter.unsubscribe.confirm', 'GET', '/en/newsletter/unsubscribe', [NewsletterController::class, 'confirm'], locale: 'en'),
    new Route('newsletter.unsubscribe', 'POST', '/fr/newsletter/desinscription', [NewsletterController::class, 'unsubscribe'], locale: 'fr'),
    new Route('newsletter.unsubscribe', 'POST', '/en/newsletter/unsubscribe', [NewsletterController::class, 'unsubscribe'], locale: 'en'),

    // Contact — général ou rattaché à une œuvre (?oeuvre={slug}). Le POST est
    // protégé par CSRF (défaut) ET par le SpamGuard.

    // Sitemap : non localise (un seul fichier couvre les deux langues via
    // xhtml:link). En prod il repond a la racine, en preprod sous le prefixe.

    // Document PDF d'une page (le livret), à une adresse stable par code de page.

    // État du visiteur pour les pages statiques (jeton CSRF, pastille du
    // panier), lu par etat.js. Non localisé, jamais mis en cache.

    // ----------------------------------------------------------- back-office
    //
    // Non localise : l'interface d'administration est en francais seulement
    // (04-back-office, en-tete). Toute route sous /admin est FERMEE par defaut ;
    // `guest: true` ouvre la connexion, et rien d'autre. AuthTest parcourt cette
    // table et verifie qu'aucune autre ne l'est.

    new Route('admin.login', 'GET', '/admin/connexion', [AuthController::class, 'showLogin'], guest: true),
    new Route('admin.login.submit', 'POST', '/admin/connexion', [AuthController::class, 'login'], guest: true),
    new Route('admin.2fa', 'GET', '/admin/connexion/2fa', [AuthController::class, 'showTwoFactor'], guest: true),
    new Route('admin.2fa.submit', 'POST', '/admin/connexion/2fa', [AuthController::class, 'verifyTwoFactor'], guest: true),
    new Route('admin.logout', 'POST', '/admin/deconnexion', [AuthController::class, 'logout'], guest: true),
    // Mot de passe oublié (2026-10-19) : ouvert par nature à qui n'a plus de session.
    new Route('admin.password.forgot', 'GET', '/admin/mot-de-passe-oublie', [PasswordController::class, 'showForgot'], guest: true),
    new Route('admin.password.forgot.submit', 'POST', '/admin/mot-de-passe-oublie', [PasswordController::class, 'requestReset'], guest: true),
    new Route('admin.password.reset', 'GET', '/admin/mot-de-passe/{token}', [PasswordController::class, 'showReset'], guest: true, requirements: $jeton),
    new Route('admin.password.reset.submit', 'POST', '/admin/mot-de-passe/{token}', [PasswordController::class, 'reset'], guest: true, requirements: $jeton),

    new Route('admin.dashboard', 'GET', '/admin', [DashboardController::class, 'show']),

    new Route('admin.account.2fa', 'GET', '/admin/compte/2fa', [AccountController::class, 'showTwoFactor']),
    new Route('admin.account.2fa.enable', 'POST', '/admin/compte/2fa', [AccountController::class, 'enableTwoFactor']),
    new Route('admin.account.2fa.disable', 'POST', '/admin/compte/2fa/retrait', [AccountController::class, 'disableTwoFactor']),
    new Route('admin.account.password', 'GET', '/admin/compte/mot-de-passe', [PasswordController::class, 'showChange']),
    new Route('admin.account.password.update', 'POST', '/admin/compte/mot-de-passe', [PasswordController::class, 'change']),

    // Rubriques et series
    new Route('admin.category.index', 'GET', '/admin/galeries', [AdminCategoryController::class, 'index']),
    // Ancienne adresse (« rubriques », avant les retours du 2026-09-25).
    new Route('admin.category.legacy', 'GET', '/admin/rubriques', [AdminCategoryController::class, 'legacy']),
    new Route('admin.category.create', 'GET', '/admin/galeries/nouvelle', [AdminCategoryController::class, 'create']),
    // Texte explicatif de la page Galerie (compte rendu client du 2026-10-12).
    new Route('admin.gallery_page.edit', 'GET', '/admin/galeries/page', [GalleryPageController::class, 'edit']),
    new Route('admin.gallery_page.update', 'POST', '/admin/galeries/page', [GalleryPageController::class, 'update']),
    new Route('admin.category.store', 'POST', '/admin/galeries', [AdminCategoryController::class, 'store']),
    new Route('admin.category.edit', 'GET', '/admin/galeries/{id}', [AdminCategoryController::class, 'edit'], requirements: $id),
    new Route('admin.category.update', 'POST', '/admin/galeries/{id}', [AdminCategoryController::class, 'update'], requirements: $id),
    new Route('admin.category.publish', 'POST', '/admin/galeries/{id}/publication', [AdminCategoryController::class, 'togglePublication'], requirements: $id),
    new Route('admin.category.move', 'POST', '/admin/galeries/{id}/position', [AdminCategoryController::class, 'move'], requirements: $id),
    new Route('admin.category.delete', 'POST', '/admin/galeries/{id}/suppression', [AdminCategoryController::class, 'delete'], requirements: $id),
    new Route('admin.series.store', 'POST', '/admin/galeries/{id}/series', [AdminCategoryController::class, 'storeSeries'], requirements: $id),
    new Route('admin.series.delete', 'POST', '/admin/galeries/{id}/series/{serie}/suppression', [AdminCategoryController::class, 'deleteSeries'], requirements: $idEtSerie),

    // Œuvres
    new Route('admin.artwork.index', 'GET', '/admin/oeuvres', [AdminArtworkController::class, 'index']),
    new Route('admin.artwork.create', 'GET', '/admin/oeuvres/nouvelle', [AdminArtworkController::class, 'create']),
    new Route('admin.artwork.store', 'POST', '/admin/oeuvres', [AdminArtworkController::class, 'store']),
    // Classement de la page « Toutes les œuvres » et ordre par glisser-déposer
    // (demande du 2026-10-12).
    new Route('admin.artwork.sort', 'POST', '/admin/oeuvres/classement', [AdminArtworkController::class, 'sortMode']),
    new Route('admin.artwork.reorder', 'POST', '/admin/oeuvres/ordre', [AdminArtworkController::class, 'reorder']),
    new Route('admin.artwork.edit', 'GET', '/admin/oeuvres/{id}', [AdminArtworkController::class, 'edit'], requirements: $id),
    new Route('admin.artwork.update', 'POST', '/admin/oeuvres/{id}', [AdminArtworkController::class, 'update'], requirements: $id),
    new Route('admin.artwork.publish', 'POST', '/admin/oeuvres/{id}/publication', [AdminArtworkController::class, 'togglePublication'], requirements: $id),
    new Route('admin.artwork.move', 'POST', '/admin/oeuvres/{id}/position', [AdminArtworkController::class, 'move'], requirements: $id),
    new Route('admin.artwork.delete', 'POST', '/admin/oeuvres/{id}/suppression', [AdminArtworkController::class, 'delete'], requirements: $id),

    // Bibliothèque de blocs réutilisables (retours du 2026-09-25).

    // Écrans devenus des pages (spec 12, lot T5) : leurs adresses y mènent.
    new Route('admin.legacy.home', 'GET', '/admin/accueil', [LegacyController::class, 'home']),
    new Route('admin.legacy.contact', 'GET', '/admin/contact', [LegacyController::class, 'contact']),
    new Route('admin.legacy.news', 'GET', '/admin/actus', [LegacyController::class, 'news']),
    new Route('admin.legacy.post.create', 'GET', '/admin/actus/nouvel-article', [LegacyController::class, 'newPost']),
    new Route('admin.legacy.post.edit', 'GET', '/admin/actus/{id}', [LegacyController::class, 'post'], requirements: $id),

    // Contenu des blocs de l'accueil, ouvert depuis la page Accueil.

    // Apparence du site (revue du 2026-09-24) : entrée active, CTA de fin d'actualité.
    new Route('admin.appearance.edit', 'GET', '/admin/apparence', [AppearanceController::class, 'edit']),
    new Route('admin.appearance.update', 'POST', '/admin/apparence', [AppearanceController::class, 'update']),
    new Route('admin.newsletter.index', 'GET', '/admin/newsletter', [AdminNewsletterController::class, 'index']),
    new Route('admin.newsletter.export', 'GET', '/admin/newsletter/export', [AdminNewsletterController::class, 'export']),
    new Route('admin.newsletter.unsubscribe', 'POST', '/admin/newsletter/desinscription', [AdminNewsletterController::class, 'unsubscribe']),
    // Extensions A-Press (lot 2) : activer / désactiver, réservé aux réglages.
    // Thèmes A-Press (lot 4) : habillage du back-office.
    // Paramètres › Global : identité du site (retours du 2026-09-25).
    // Paramètres › Historique des versions (demande du 2026-09-30).
    // Carte interactive (retours du 2026-09-25).
    // Boutique › Mise en page : compositions galerie, œuvre… (spec 12, lot T2).
    new Route('admin.layouts.edit', 'GET', '/admin/mise-en-page', [LayoutController::class, 'edit']),
    new Route('admin.layouts.update', 'POST', '/admin/mise-en-page', [LayoutController::class, 'update']),
    // Paramètres › Templates : templates de page (spec 12, lot T2).


    // Changer de type ou de template réécrit la composition : l'avertissement, puis l'acte.

    // Messages de contact (boîte de réception)

    // Mediatheque
    ...MediaRoutes::all(),

    // Pages, menus, blocs, contact, réglages : portés par le cœur (spec 13, lot A2).
    ...EditorialRoutes::admin(),

    // Pages créées en back-office. Ces deux motifs acceptent tout segment : ils
    // passent APRÈS toutes les autres routes, extensions comprises (services.php).
];
