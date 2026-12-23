<?php

/**
 * Routes de l'extension Galerie. Segments publics traduits, comme les slugs.
 *
 * @return list<APress\Core\Route>
 */

declare(strict_types=1);

use APress\Core\Route;
use APress\Galerie\Http\Admin;
use APress\Galerie\Http\Front;

$slug = ['slug' => Route::SLUG];
$id = ['id' => Route::ID];
$idEtSerie = ['id' => Route::ID, 'serie' => Route::ID];

return [
    new Route('gallery.index', 'GET', '/fr/galerie', [Front\GalleryController::class, 'index'], locale: 'fr'),
    new Route('gallery.index', 'GET', '/en/gallery', [Front\GalleryController::class, 'index'], locale: 'en'),
    new Route('artwork.index', 'GET', '/fr/oeuvres', [Front\GalleryController::class, 'works'], locale: 'fr'),
    new Route('artwork.index', 'GET', '/en/works', [Front\GalleryController::class, 'works'], locale: 'en'),
    new Route('category.show', 'GET', '/fr/galerie/{slug}', [Front\CategoryController::class, 'show'], locale: 'fr', requirements: $slug),
    new Route('category.show', 'GET', '/en/gallery/{slug}', [Front\CategoryController::class, 'show'], locale: 'en', requirements: $slug),
    new Route('artwork.show', 'GET', '/fr/oeuvre/{slug}', [Front\ArtworkController::class, 'show'], locale: 'fr', requirements: $slug),
    new Route('artwork.show', 'GET', '/en/artwork/{slug}', [Front\ArtworkController::class, 'show'], locale: 'en', requirements: $slug),

    new Route('admin.category.index', 'GET', '/admin/galeries', [Admin\CategoryController::class, 'index']),
    new Route('admin.category.legacy', 'GET', '/admin/rubriques', [Admin\CategoryController::class, 'legacy']),
    new Route('admin.category.create', 'GET', '/admin/galeries/nouvelle', [Admin\CategoryController::class, 'create']),
    new Route('admin.gallery_page.edit', 'GET', '/admin/galeries/page', [Admin\GalleryPageController::class, 'edit']),
    new Route('admin.gallery_page.update', 'POST', '/admin/galeries/page', [Admin\GalleryPageController::class, 'update']),
    new Route('admin.category.store', 'POST', '/admin/galeries', [Admin\CategoryController::class, 'store']),
    new Route('admin.category.edit', 'GET', '/admin/galeries/{id}', [Admin\CategoryController::class, 'edit'], requirements: $id),
    new Route('admin.category.update', 'POST', '/admin/galeries/{id}', [Admin\CategoryController::class, 'update'], requirements: $id),
    new Route('admin.category.publish', 'POST', '/admin/galeries/{id}/publication', [Admin\CategoryController::class, 'togglePublication'], requirements: $id),
    new Route('admin.category.move', 'POST', '/admin/galeries/{id}/position', [Admin\CategoryController::class, 'move'], requirements: $id),
    new Route('admin.category.delete', 'POST', '/admin/galeries/{id}/suppression', [Admin\CategoryController::class, 'delete'], requirements: $id),
    new Route('admin.series.store', 'POST', '/admin/galeries/{id}/series', [Admin\CategoryController::class, 'storeSeries'], requirements: $id),
    new Route('admin.series.delete', 'POST', '/admin/galeries/{id}/series/{serie}/suppression', [Admin\CategoryController::class, 'deleteSeries'], requirements: $idEtSerie),
    new Route('admin.artwork.index', 'GET', '/admin/oeuvres', [Admin\ArtworkController::class, 'index']),
    new Route('admin.artwork.create', 'GET', '/admin/oeuvres/nouvelle', [Admin\ArtworkController::class, 'create']),
    new Route('admin.artwork.store', 'POST', '/admin/oeuvres', [Admin\ArtworkController::class, 'store']),
    new Route('admin.artwork.sort', 'POST', '/admin/oeuvres/classement', [Admin\ArtworkController::class, 'sortMode']),
    new Route('admin.artwork.reorder', 'POST', '/admin/oeuvres/ordre', [Admin\ArtworkController::class, 'reorder']),
    new Route('admin.artwork.edit', 'GET', '/admin/oeuvres/{id}', [Admin\ArtworkController::class, 'edit'], requirements: $id),
    new Route('admin.artwork.update', 'POST', '/admin/oeuvres/{id}', [Admin\ArtworkController::class, 'update'], requirements: $id),
    new Route('admin.artwork.publish', 'POST', '/admin/oeuvres/{id}/publication', [Admin\ArtworkController::class, 'togglePublication'], requirements: $id),
    new Route('admin.artwork.move', 'POST', '/admin/oeuvres/{id}/position', [Admin\ArtworkController::class, 'move'], requirements: $id),
    new Route('admin.artwork.delete', 'POST', '/admin/oeuvres/{id}/suppression', [Admin\ArtworkController::class, 'delete'], requirements: $id),
    new Route('admin.layouts.edit', 'GET', '/admin/mise-en-page', [Admin\LayoutController::class, 'edit']),
    new Route('admin.layouts.update', 'POST', '/admin/mise-en-page', [Admin\LayoutController::class, 'update']),
];
