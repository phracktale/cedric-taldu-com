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
use App\Http\Controller\Admin\AuthController;
use App\Http\Controller\Admin\PasswordController;
use App\Http\Controller\Admin\DashboardController;
use APress\Core\Site\EditorialRoutes;
use APress\Core\Site\MediaRoutes;
use App\Http\Controller\Admin\AppearanceController;
use App\Http\Controller\Admin\LegacyController;
use App\Http\Controller\Admin\NewsletterController as AdminNewsletterController;
use App\Http\Controller\Front\NewsletterController;

$id = ['id' => Route::ID];
$nom = ['name' => Route::SLUG];
// Clef de section : validée sur liste blanche par le contrôleur (404 sinon).
$section = ['section' => '[a-z0-9]{1,20}'];
// Jeton des liens « mot de passe oublié » : 32 octets en hexadécimal.
$jeton = ['token' => '[0-9a-f]{64}'];

return [
    // Accueil, actus, pages à code fixe, contact, sitemap : portés par le cœur.
    ...EditorialRoutes::publicRoutes(),

    // Désinscription de la newsletter par lien signé (revue du 2026-09-24).
    new Route('newsletter.unsubscribe.confirm', 'GET', '/fr/newsletter/desinscription', [NewsletterController::class, 'confirm'], locale: 'fr'),
    new Route('newsletter.unsubscribe.confirm', 'GET', '/en/newsletter/unsubscribe', [NewsletterController::class, 'confirm'], locale: 'en'),
    new Route('newsletter.unsubscribe', 'POST', '/fr/newsletter/desinscription', [NewsletterController::class, 'unsubscribe'], locale: 'fr'),
    new Route('newsletter.unsubscribe', 'POST', '/en/newsletter/unsubscribe', [NewsletterController::class, 'unsubscribe'], locale: 'en'),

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

    // Écrans devenus des pages (spec 12, lot T5) : leurs adresses y mènent.
    new Route('admin.legacy.home', 'GET', '/admin/accueil', [LegacyController::class, 'home']),
    new Route('admin.legacy.contact', 'GET', '/admin/contact', [LegacyController::class, 'contact']),
    new Route('admin.legacy.news', 'GET', '/admin/actus', [LegacyController::class, 'news']),
    new Route('admin.legacy.post.create', 'GET', '/admin/actus/nouvel-article', [LegacyController::class, 'newPost']),
    new Route('admin.legacy.post.edit', 'GET', '/admin/actus/{id}', [LegacyController::class, 'post'], requirements: $id),

    // Apparence du site (revue du 2026-09-24) : entrée active, CTA de fin d'actualité.
    new Route('admin.appearance.edit', 'GET', '/admin/apparence', [AppearanceController::class, 'edit']),
    new Route('admin.appearance.update', 'POST', '/admin/apparence', [AppearanceController::class, 'update']),
    new Route('admin.newsletter.index', 'GET', '/admin/newsletter', [AdminNewsletterController::class, 'index']),
    new Route('admin.newsletter.export', 'GET', '/admin/newsletter/export', [AdminNewsletterController::class, 'export']),
    new Route('admin.newsletter.unsubscribe', 'POST', '/admin/newsletter/desinscription', [AdminNewsletterController::class, 'unsubscribe']),
    // Mediatheque
    ...MediaRoutes::all(),

    // Pages, menus, blocs, contact, réglages : portés par le cœur (spec 13, lot A2).
    ...EditorialRoutes::admin(),

    // Pages créées en back-office. Ces deux motifs acceptent tout segment : ils
    // passent APRÈS toutes les autres routes, extensions comprises (services.php).
];
