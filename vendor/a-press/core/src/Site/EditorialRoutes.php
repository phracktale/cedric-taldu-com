<?php

declare(strict_types=1);

namespace APress\Core\Site;

use APress\Core\Http\Controller\ContentBlockController;
use APress\Core\Http\Controller\EcoIndexController;
use APress\Core\Http\Controller\ExtensionController;
use APress\Core\Http\Controller\Front\BlogController;
use APress\Core\Http\Controller\Front\ContactController;
use APress\Core\Http\Controller\Front\DocumentController;
use APress\Core\Http\Controller\Front\HomeController;
use APress\Core\Http\Controller\Front\PageController as PublicPageController;
use APress\Core\Http\Controller\Front\SitemapController;
use APress\Core\Http\Controller\Front\StateController;
use APress\Core\Http\Controller\GenerationController;
use APress\Core\Http\Controller\GlobalController;
use APress\Core\Http\Controller\HistoryController;
use APress\Core\Http\Controller\HomeSectionController;
use APress\Core\Http\Controller\MapController;
use APress\Core\Http\Controller\MenuController;
use APress\Core\Http\Controller\MessageController;
use APress\Core\Http\Controller\PageController;
use APress\Core\Http\Controller\TemplateController;
use APress\Core\Http\Controller\ThemeController;
use APress\Core\Route;

/**
 * Routes du site éditorial. Les SEGMENTS sont traduits, pas seulement les slugs
 * (05-i18n-seo §2) : une entrée par langue, sous le même nom.
 */
final class EditorialRoutes
{
    /** Pages à code fixe → [segment français, segment anglais]. */
    private const PAGES = [
        'about' => ['a-propos', 'about'],
        'booklet' => ['livret', 'booklet'],
        'legal' => ['mentions-legales', 'legal-notice'],
        'privacy' => ['confidentialite', 'privacy'],
        'terms' => ['conditions-generales-de-vente', 'terms'],
    ];

    /**
     * @return list<Route>
     */
    public static function publicRoutes(): array
    {
        $slug = ['slug' => Route::SLUG];

        $pages = [];
        foreach (self::PAGES as $code => [$fr, $en]) {
            $pages[] = new Route('page.' . $code, 'GET', '/fr/' . $fr, [PublicPageController::class, $code], locale: 'fr');
            $pages[] = new Route('page.' . $code, 'GET', '/en/' . $en, [PublicPageController::class, $code], locale: 'en');
        }

        return [
            new Route('home', 'GET', '/fr/', [HomeController::class, 'show'], locale: 'fr'),
            new Route('home', 'GET', '/en/', [HomeController::class, 'show'], locale: 'en'),

            new Route('blog.index', 'GET', '/fr/actus', [BlogController::class, 'index'], locale: 'fr'),
            new Route('blog.index', 'GET', '/en/news', [BlogController::class, 'index'], locale: 'en'),
            new Route('blog.show', 'GET', '/fr/actus/{slug}', [BlogController::class, 'show'], locale: 'fr', requirements: $slug),
            new Route('blog.show', 'GET', '/en/news/{slug}', [BlogController::class, 'show'], locale: 'en', requirements: $slug),

            ...$pages,

            // Le POST est protégé par CSRF (défaut) ET par le SpamGuard.
            new Route('contact.form', 'GET', '/fr/contact', [ContactController::class, 'form'], locale: 'fr'),
            new Route('contact.form', 'GET', '/en/contact', [ContactController::class, 'form'], locale: 'en'),
            new Route('contact.submit', 'POST', '/fr/contact', [ContactController::class, 'submit'], locale: 'fr'),
            new Route('contact.submit', 'POST', '/en/contact', [ContactController::class, 'submit'], locale: 'en'),

            // Un seul fichier couvre les deux langues, via xhtml:link.
            new Route('sitemap', 'GET', '/sitemap.xml', [SitemapController::class, 'show']),
            // Document PDF d'une page, à une adresse stable par code de page.
            new Route('page.document', 'GET', '/documents/{code}.pdf', [DocumentController::class, 'show'], requirements: ['code' => '[a-z]+(?:-[0-9]+)?']),
            // État du visiteur pour les pages statiques, jamais mis en cache.
            new Route('state', 'GET', '/api/etat', [StateController::class, 'show']),
        ];
    }

    /**
     * Pages créées en back-office. Ces deux motifs acceptent tout segment : ils
     * passent APRÈS toutes les autres routes, extensions comprises.
     *
     * @return list<Route>
     */
    public static function freePages(): array
    {
        $slug = ['slug' => Route::SLUG];

        return [
            new Route('page.show', 'GET', '/fr/{slug}', [PublicPageController::class, 'free'], locale: 'fr', requirements: $slug),
            new Route('page.show', 'GET', '/en/{slug}', [PublicPageController::class, 'free'], locale: 'en', requirements: $slug),
        ];
    }

    /**
     * Écrans d'administration, tous fermés sans session.
     *
     * @return list<Route>
     */
    public static function admin(): array
    {
        $id = ['id' => Route::ID];
        $nom = ['name' => Route::SLUG];
        // Clef de module : validée sur liste fermée par le contrôleur (404 sinon).
        $section = ['section' => '[a-z0-9]{1,20}'];

        return [
            new Route('admin.page.index', 'GET', '/admin/pages', [PageController::class, 'index']),
            new Route('admin.page.new', 'GET', '/admin/pages/nouvelle', [PageController::class, 'new']),
            new Route('admin.page.create', 'POST', '/admin/pages', [PageController::class, 'create']),
            new Route('admin.page.edit', 'GET', '/admin/pages/{id}', [PageController::class, 'edit'], requirements: $id),
            new Route('admin.page.update', 'POST', '/admin/pages/{id}', [PageController::class, 'update'], requirements: $id),
            new Route('admin.page.publish', 'POST', '/admin/pages/{id}/publication', [PageController::class, 'togglePublication'], requirements: $id),
            // Changer de type ou de template réécrit la composition : l'avertissement, puis l'acte.
            new Route('admin.page.template', 'GET', '/admin/pages/{id}/template', [PageController::class, 'confirmTemplate'], requirements: $id),
            new Route('admin.page.template.apply', 'POST', '/admin/pages/{id}/template', [PageController::class, 'applyTemplate'], requirements: $id),
            new Route('admin.page.delete', 'POST', '/admin/pages/{id}/suppression', [PageController::class, 'delete'], requirements: $id),

            // Contenu des modules de l'accueil, ouvert depuis la page Accueil.
            new Route('admin.home.section.edit', 'GET', '/admin/accueil/{section}', [HomeSectionController::class, 'editSection'], requirements: $section),
            new Route('admin.home.section.update', 'POST', '/admin/accueil/{section}', [HomeSectionController::class, 'updateSection'], requirements: $section),

            new Route('admin.message.index', 'GET', '/admin/messages', [MessageController::class, 'index']),
            new Route('admin.message.show', 'GET', '/admin/messages/{id}', [MessageController::class, 'show'], requirements: $id),
            new Route('admin.message.status', 'POST', '/admin/messages/{id}/statut', [MessageController::class, 'updateStatus'], requirements: $id),
            new Route('admin.message.delete', 'POST', '/admin/messages/{id}/suppression', [MessageController::class, 'delete'], requirements: $id),
            new Route('admin.map.edit', 'GET', '/admin/carte', [MapController::class, 'edit']),
            new Route('admin.map.update', 'POST', '/admin/carte', [MapController::class, 'update']),

            new Route('admin.global.edit', 'GET', '/admin/global', [GlobalController::class, 'edit']),
            new Route('admin.global.update', 'POST', '/admin/global', [GlobalController::class, 'update']),
            new Route('admin.menu.edit', 'GET', '/admin/menu', [MenuController::class, 'edit']),
            new Route('admin.menu.update', 'POST', '/admin/menu', [MenuController::class, 'update']),

            new Route('admin.templates.index', 'GET', '/admin/templates', [TemplateController::class, 'index']),
            new Route('admin.templates.new', 'GET', '/admin/templates/nouvelle', [TemplateController::class, 'new']),
            new Route('admin.templates.create', 'POST', '/admin/templates', [TemplateController::class, 'create']),
            new Route('admin.templates.edit', 'GET', '/admin/templates/{id}', [TemplateController::class, 'edit'], requirements: $id),
            new Route('admin.templates.update', 'POST', '/admin/templates/{id}', [TemplateController::class, 'update'], requirements: $id),
            new Route('admin.templates.archive', 'POST', '/admin/templates/{id}/archivage', [TemplateController::class, 'archive'], requirements: $id),
            new Route('admin.templates.restore', 'POST', '/admin/templates/{id}/restauration', [TemplateController::class, 'restore'], requirements: $id),
            new Route('admin.templates.delete', 'POST', '/admin/templates/{id}/suppression', [TemplateController::class, 'delete'], requirements: $id),

            new Route('admin.block.index', 'GET', '/admin/blocs', [ContentBlockController::class, 'index']),
            new Route('admin.block.create', 'POST', '/admin/blocs', [ContentBlockController::class, 'create']),
            new Route('admin.block.edit', 'GET', '/admin/blocs/{id}', [ContentBlockController::class, 'edit'], requirements: $id),
            new Route('admin.block.update', 'POST', '/admin/blocs/{id}', [ContentBlockController::class, 'update'], requirements: $id),
            new Route('admin.block.delete', 'POST', '/admin/blocs/{id}/suppression', [ContentBlockController::class, 'delete'], requirements: $id),

            new Route('admin.generation', 'POST', '/admin/generation', [GenerationController::class, 'generate']),
            new Route('admin.ecoindex', 'GET', '/admin/ecoindex', [EcoIndexController::class, 'show']),
            new Route('admin.themes.index', 'GET', '/admin/themes', [ThemeController::class, 'index']),
            new Route('admin.themes.activate', 'POST', '/admin/themes/{name}/activer', [ThemeController::class, 'activate'], requirements: $nom),
            new Route('admin.extensions.index', 'GET', '/admin/extensions', [ExtensionController::class, 'index']),
            new Route('admin.extensions.activate', 'POST', '/admin/extensions/{name}/activer', [ExtensionController::class, 'activate'], requirements: $nom),
            new Route('admin.extensions.deactivate', 'POST', '/admin/extensions/{name}/desactiver', [ExtensionController::class, 'deactivate'], requirements: $nom),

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
        ];
    }
}
