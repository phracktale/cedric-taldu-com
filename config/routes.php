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
use App\Http\Controller\Admin\MediaController;
use App\Http\Controller\Admin\MessageController as AdminMessageController;
use App\Http\Controller\Admin\HomeController as AdminHomeController;
use App\Http\Controller\Admin\AppearanceController;
use App\Http\Controller\Admin\MenuController;
use App\Http\Controller\Admin\GenerationController;
use App\Http\Controller\Admin\HistoryController;
use App\Http\Controller\Admin\MapController;
use App\Http\Controller\Admin\ContactPageController;
use App\Http\Controller\Admin\GalleryPageController;
use App\Http\Controller\Admin\GlobalController;
use App\Http\Controller\Admin\ContentBlockController;
use App\Http\Controller\Admin\EcoIndexController;
use App\Http\Controller\Admin\LayoutController;
use App\Http\Controller\Admin\TemplateController;
use App\Http\Controller\Admin\ExtensionController;
use App\Http\Controller\Admin\ThemeController;
use App\Http\Controller\Admin\NewsletterController as AdminNewsletterController;
use App\Http\Controller\Front\NewsletterController;
use App\Http\Controller\Admin\PageController as AdminPageController;
use App\Http\Controller\Admin\PostController as AdminPostController;
use App\Http\Controller\Front\ArtworkController;
use App\Http\Controller\Front\BlogController;
use App\Http\Controller\Front\CategoryController;
use App\Http\Controller\Front\GalleryController;
use App\Http\Controller\Front\ContactController;
use App\Http\Controller\Front\HomeController;
use App\Http\Controller\Front\PageController;
use App\Http\Controller\Front\SitemapController;
use App\Http\Controller\Front\DocumentController;
use App\Http\Controller\Front\StateController;

$slug = ['slug' => Route::SLUG];
$id = ['id' => Route::ID];
$nom = ['name' => Route::SLUG];
// Clef de section : validée sur liste blanche par le contrôleur (404 sinon).
$section = ['section' => '[a-z0-9]{1,20}'];
// Jeton des liens « mot de passe oublié » : 32 octets en hexadécimal.
$jeton = ['token' => '[0-9a-f]{64}'];
$idEtSerie = ['id' => Route::ID, 'serie' => Route::ID];

return [
    // Accueil
    new Route('home', 'GET', '/fr/', [HomeController::class, 'show'], locale: 'fr'),
    new Route('home', 'GET', '/en/', [HomeController::class, 'show'], locale: 'en'),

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
    new Route('blog.index', 'GET', '/fr/actus', [BlogController::class, 'index'], locale: 'fr'),
    new Route('blog.index', 'GET', '/en/news', [BlogController::class, 'index'], locale: 'en'),
    new Route('blog.show', 'GET', '/fr/actus/{slug}', [BlogController::class, 'show'], locale: 'fr', requirements: $slug),
    new Route('blog.show', 'GET', '/en/news/{slug}', [BlogController::class, 'show'], locale: 'en', requirements: $slug),

    // Pages éditoriales à code fixe (segments traduits, 05-i18n §2).
    new Route('page.about', 'GET', '/fr/a-propos', [PageController::class, 'about'], locale: 'fr'),
    new Route('page.about', 'GET', '/en/about', [PageController::class, 'about'], locale: 'en'),
    new Route('page.booklet', 'GET', '/fr/livret', [PageController::class, 'booklet'], locale: 'fr'),
    new Route('page.booklet', 'GET', '/en/booklet', [PageController::class, 'booklet'], locale: 'en'),
    new Route('page.legal', 'GET', '/fr/mentions-legales', [PageController::class, 'legal'], locale: 'fr'),
    new Route('page.legal', 'GET', '/en/legal-notice', [PageController::class, 'legal'], locale: 'en'),
    new Route('page.privacy', 'GET', '/fr/confidentialite', [PageController::class, 'privacy'], locale: 'fr'),
    new Route('page.privacy', 'GET', '/en/privacy', [PageController::class, 'privacy'], locale: 'en'),
    new Route('page.terms', 'GET', '/fr/conditions-generales-de-vente', [PageController::class, 'terms'], locale: 'fr'),
    new Route('page.terms', 'GET', '/en/terms', [PageController::class, 'terms'], locale: 'en'),

    // Désinscription de la newsletter par lien signé (revue du 2026-09-24).
    new Route('newsletter.unsubscribe.confirm', 'GET', '/fr/newsletter/desinscription', [NewsletterController::class, 'confirm'], locale: 'fr'),
    new Route('newsletter.unsubscribe.confirm', 'GET', '/en/newsletter/unsubscribe', [NewsletterController::class, 'confirm'], locale: 'en'),
    new Route('newsletter.unsubscribe', 'POST', '/fr/newsletter/desinscription', [NewsletterController::class, 'unsubscribe'], locale: 'fr'),
    new Route('newsletter.unsubscribe', 'POST', '/en/newsletter/unsubscribe', [NewsletterController::class, 'unsubscribe'], locale: 'en'),

    // Contact — général ou rattaché à une œuvre (?oeuvre={slug}). Le POST est
    // protégé par CSRF (défaut) ET par le SpamGuard.
    new Route('contact.form', 'GET', '/fr/contact', [ContactController::class, 'form'], locale: 'fr'),
    new Route('contact.form', 'GET', '/en/contact', [ContactController::class, 'form'], locale: 'en'),
    new Route('contact.submit', 'POST', '/fr/contact', [ContactController::class, 'submit'], locale: 'fr'),
    new Route('contact.submit', 'POST', '/en/contact', [ContactController::class, 'submit'], locale: 'en'),

    // Sitemap : non localise (un seul fichier couvre les deux langues via
    // xhtml:link). En prod il repond a la racine, en preprod sous le prefixe.
    new Route('sitemap', 'GET', '/sitemap.xml', [SitemapController::class, 'show']),

    // Document PDF d'une page (le livret), à une adresse stable par code de page.
    new Route('page.document', 'GET', '/documents/{code}.pdf', [DocumentController::class, 'show'], requirements: ['code' => '[a-z]+(?:-[0-9]+)?']),

    // État du visiteur pour les pages statiques (jeton CSRF, pastille du
    // panier), lu par etat.js. Non localisé, jamais mis en cache.
    new Route('state', 'GET', '/api/etat', [StateController::class, 'show']),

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

    // Actus (blog) — CRUD. La contrainte $id empêche « nouvel-article » d'être
    // capté par la route {id}.
    // Bibliothèque de blocs réutilisables (retours du 2026-09-25).
    new Route('admin.block.index', 'GET', '/admin/blocs', [ContentBlockController::class, 'index']),
    new Route('admin.block.create', 'POST', '/admin/blocs', [ContentBlockController::class, 'create']),
    new Route('admin.block.edit', 'GET', '/admin/blocs/{id}', [ContentBlockController::class, 'edit'], requirements: $id),
    new Route('admin.block.update', 'POST', '/admin/blocs/{id}', [ContentBlockController::class, 'update'], requirements: $id),
    new Route('admin.block.delete', 'POST', '/admin/blocs/{id}/suppression', [ContentBlockController::class, 'delete'], requirements: $id),

    new Route('admin.post.index', 'GET', '/admin/actus', [AdminPostController::class, 'index']),
    new Route('admin.post.create', 'GET', '/admin/actus/nouvel-article', [AdminPostController::class, 'create']),
    new Route('admin.post.store', 'POST', '/admin/actus', [AdminPostController::class, 'store']),
    new Route('admin.post.edit', 'GET', '/admin/actus/{id}', [AdminPostController::class, 'edit'], requirements: $id),
    new Route('admin.post.update', 'POST', '/admin/actus/{id}', [AdminPostController::class, 'update'], requirements: $id),
    new Route('admin.post.publish', 'POST', '/admin/actus/{id}/publication', [AdminPostController::class, 'togglePublication'], requirements: $id),
    new Route('admin.post.delete', 'POST', '/admin/actus/{id}/suppression', [AdminPostController::class, 'delete'], requirements: $id),

    // Pages éditoriales à code fixe : édition seule, ni création ni suppression.
    // On les adresse par id (comme le reste du back-office) ; le code reste la
    // clef métier, porté par la ligne.
    new Route('admin.home.edit', 'GET', '/admin/accueil', [AdminHomeController::class, 'edit']),
    new Route('admin.home.update', 'POST', '/admin/accueil', [AdminHomeController::class, 'update']),
    new Route('admin.home.section.edit', 'GET', '/admin/accueil/{section}', [AdminHomeController::class, 'editSection'], requirements: $section),
    new Route('admin.home.section.update', 'POST', '/admin/accueil/{section}', [AdminHomeController::class, 'updateSection'], requirements: $section),

    // Apparence du site (revue du 2026-09-24) : entrée active, CTA de fin d'actualité.
    new Route('admin.appearance.edit', 'GET', '/admin/apparence', [AppearanceController::class, 'edit']),
    new Route('admin.appearance.update', 'POST', '/admin/apparence', [AppearanceController::class, 'update']),
    new Route('admin.newsletter.index', 'GET', '/admin/newsletter', [AdminNewsletterController::class, 'index']),
    new Route('admin.newsletter.export', 'GET', '/admin/newsletter/export', [AdminNewsletterController::class, 'export']),
    new Route('admin.newsletter.unsubscribe', 'POST', '/admin/newsletter/desinscription', [AdminNewsletterController::class, 'unsubscribe']),
    // Extensions A-Press (lot 2) : activer / désactiver, réservé aux réglages.
    // Thèmes A-Press (lot 4) : habillage du back-office.
    new Route('admin.themes.index', 'GET', '/admin/themes', [ThemeController::class, 'index']),
    new Route('admin.themes.activate', 'POST', '/admin/themes/{name}/activer', [ThemeController::class, 'activate'], requirements: $nom),
    new Route('admin.extensions.index', 'GET', '/admin/extensions', [ExtensionController::class, 'index']),
    new Route('admin.extensions.activate', 'POST', '/admin/extensions/{name}/activer', [ExtensionController::class, 'activate'], requirements: $nom),
    new Route('admin.extensions.deactivate', 'POST', '/admin/extensions/{name}/desactiver', [ExtensionController::class, 'deactivate'], requirements: $nom),
    new Route('admin.menu.edit', 'GET', '/admin/menu', [MenuController::class, 'edit']),
    new Route('admin.menu.update', 'POST', '/admin/menu', [MenuController::class, 'update']),
    // Paramètres › Global : identité du site (retours du 2026-09-25).
    new Route('admin.global.edit', 'GET', '/admin/global', [GlobalController::class, 'edit']),
    new Route('admin.global.update', 'POST', '/admin/global', [GlobalController::class, 'update']),
    // Contenus › Contact (retour client du 2026-09-29).
    new Route('admin.contact.edit', 'GET', '/admin/contact', [ContactPageController::class, 'edit']),
    new Route('admin.contact.update', 'POST', '/admin/contact', [ContactPageController::class, 'update']),
    // Paramètres › Historique des versions (demande du 2026-09-30).
    new Route('admin.history.index', 'GET', '/admin/historique', [HistoryController::class, 'index']),
    new Route('admin.history.purge', 'POST', '/admin/historique/purge', [HistoryController::class, 'purge']),
    new Route('admin.history.restore', 'POST', '/admin/historique/{id}/restaurer', [HistoryController::class, 'restore'], requirements: $id),
    new Route(
        'admin.history.show',
        'GET',
        '/admin/historique/{type}/{key}',
        [HistoryController::class, 'show'],
        requirements: ['type' => '[a-z0-9_]{1,30}', 'key' => '[a-z0-9_.]{1,190}'],
    ),
    // Carte interactive (retours du 2026-09-25).
    new Route('admin.map.edit', 'GET', '/admin/carte', [MapController::class, 'edit']),
    new Route('admin.map.update', 'POST', '/admin/carte', [MapController::class, 'update']),
    new Route('admin.generation', 'POST', '/admin/generation', [GenerationController::class, 'generate']),
    new Route('admin.ecoindex', 'GET', '/admin/ecoindex', [EcoIndexController::class, 'show']),
    // Boutique › Mise en page : compositions galerie, œuvre… (spec 12, lot T2).
    new Route('admin.layouts.edit', 'GET', '/admin/mise-en-page', [LayoutController::class, 'edit']),
    new Route('admin.layouts.update', 'POST', '/admin/mise-en-page', [LayoutController::class, 'update']),
    // Paramètres › Templates : templates de page (spec 12, lot T2).
    new Route('admin.templates.index', 'GET', '/admin/templates', [TemplateController::class, 'index']),
    new Route('admin.templates.new', 'GET', '/admin/templates/nouvelle', [TemplateController::class, 'new']),
    new Route('admin.templates.create', 'POST', '/admin/templates', [TemplateController::class, 'create']),
    new Route('admin.templates.edit', 'GET', '/admin/templates/{id}', [TemplateController::class, 'edit'], requirements: $id),
    new Route('admin.templates.update', 'POST', '/admin/templates/{id}', [TemplateController::class, 'update'], requirements: $id),
    new Route('admin.templates.archive', 'POST', '/admin/templates/{id}/archivage', [TemplateController::class, 'archive'], requirements: $id),
    new Route('admin.templates.restore', 'POST', '/admin/templates/{id}/restauration', [TemplateController::class, 'restore'], requirements: $id),
    new Route('admin.templates.delete', 'POST', '/admin/templates/{id}/suppression', [TemplateController::class, 'delete'], requirements: $id),

    new Route('admin.page.index', 'GET', '/admin/pages', [AdminPageController::class, 'index']),
    new Route('admin.page.new', 'GET', '/admin/pages/nouvelle', [AdminPageController::class, 'new']),
    new Route('admin.page.create', 'POST', '/admin/pages', [AdminPageController::class, 'create']),
    new Route('admin.page.edit', 'GET', '/admin/pages/{id}', [AdminPageController::class, 'edit'], requirements: $id),
    new Route('admin.page.update', 'POST', '/admin/pages/{id}', [AdminPageController::class, 'update'], requirements: $id),
    new Route('admin.page.publish', 'POST', '/admin/pages/{id}/publication', [AdminPageController::class, 'togglePublication'], requirements: $id),

    // Changer de type ou de template réécrit la composition : l'avertissement, puis l'acte.
    new Route('admin.page.template', 'GET', '/admin/pages/{id}/template', [AdminPageController::class, 'confirmTemplate'], requirements: $id),
    new Route('admin.page.template.apply', 'POST', '/admin/pages/{id}/template', [AdminPageController::class, 'applyTemplate'], requirements: $id),
    new Route('admin.page.delete', 'POST', '/admin/pages/{id}/suppression', [AdminPageController::class, 'delete'], requirements: $id),

    // Messages de contact (boîte de réception)
    new Route('admin.message.index', 'GET', '/admin/messages', [AdminMessageController::class, 'index']),
    new Route('admin.message.show', 'GET', '/admin/messages/{id}', [AdminMessageController::class, 'show'], requirements: $id),
    new Route('admin.message.status', 'POST', '/admin/messages/{id}/statut', [AdminMessageController::class, 'updateStatus'], requirements: $id),
    new Route('admin.message.delete', 'POST', '/admin/messages/{id}/suppression', [AdminMessageController::class, 'delete'], requirements: $id),

    // Mediatheque
    new Route('admin.media.index', 'GET', '/admin/medias', [MediaController::class, 'index']),
    new Route('admin.media.upload', 'POST', '/admin/medias', [MediaController::class, 'upload']),
    // Sélecteur d'images de l'éditeur de blocs (JSON), revue du 2026-09-24.
    new Route('admin.media.picker', 'GET', '/admin/medias/choix', [MediaController::class, 'picker']),
    new Route('admin.media.edit', 'GET', '/admin/medias/{id}', [MediaController::class, 'edit'], requirements: $id),
    new Route('admin.media.update', 'POST', '/admin/medias/{id}', [MediaController::class, 'update'], requirements: $id),
    new Route('admin.media.replace', 'POST', '/admin/medias/{id}/remplacement', [MediaController::class, 'replace'], requirements: $id),
    new Route('admin.media.crop', 'POST', '/admin/medias/{id}/recadrage', [MediaController::class, 'crop'], requirements: $id),
    new Route('admin.media.restore', 'POST', '/admin/medias/{id}/original', [MediaController::class, 'restoreOriginal'], requirements: $id),
    new Route('admin.media.delete', 'POST', '/admin/medias/{id}/suppression', [MediaController::class, 'delete'], requirements: $id),

    // Pages créées en back-office. Ces deux motifs acceptent tout segment : ils
    // passent APRÈS toutes les autres routes, extensions comprises (services.php).
    new Route('page.show', 'GET', '/fr/{slug}', [PageController::class, 'free'], locale: 'fr', requirements: $slug),
    new Route('page.show', 'GET', '/en/{slug}', [PageController::class, 'free'], locale: 'en', requirements: $slug),
];
