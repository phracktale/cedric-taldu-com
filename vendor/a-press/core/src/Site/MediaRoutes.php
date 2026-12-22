<?php

declare(strict_types=1);

namespace APress\Core\Site;

use APress\Core\Http\Controller\MediaController;
use APress\Core\Route;

/**
 * Routes de la médiathèque. CoreRoutes les donne à tout site monté par
 * Application ; un site qui écrit sa propre table de routes les reprend ici.
 */
final class MediaRoutes
{
    /**
     * @return list<Route>
     */
    public static function all(): array
    {
        $id = ['id' => Route::ID];

        return [
            new Route('admin.media.index', 'GET', '/admin/medias', [MediaController::class, 'index']),
            new Route('admin.media.upload', 'POST', '/admin/medias', [MediaController::class, 'upload']),
            // Avant /admin/medias/{id} : « choix » n'est pas un identifiant.
            new Route('admin.media.picker', 'GET', '/admin/medias/choix', [MediaController::class, 'picker']),
            new Route('admin.media.edit', 'GET', '/admin/medias/{id}', [MediaController::class, 'edit'], requirements: $id),
            new Route('admin.media.update', 'POST', '/admin/medias/{id}', [MediaController::class, 'update'], requirements: $id),
            new Route('admin.media.replace', 'POST', '/admin/medias/{id}/remplacement', [MediaController::class, 'replace'], requirements: $id),
            new Route('admin.media.crop', 'POST', '/admin/medias/{id}/recadrage', [MediaController::class, 'crop'], requirements: $id),
            new Route('admin.media.restore', 'POST', '/admin/medias/{id}/original', [MediaController::class, 'restoreOriginal'], requirements: $id),
            new Route('admin.media.delete', 'POST', '/admin/medias/{id}/suppression', [MediaController::class, 'delete'], requirements: $id),
        ];
    }
}
