<?php

/**
 * Mise en page des écrans du cœur : prépare les données du cadre commun
 * (admin/cadre) — rubriques du modèle de contenu, puis extensions.
 * Surchargeable par un thème ou par le site (templates/admin/layout.php).
 *
 * @var array<string, mixed>      $data
 * @var APress\Core\Ui\UrlBuilder $url
 * @var callable                  $partial
 * @var string                    $content
 */

declare(strict_types=1);

use APress\Core\Admin\AdminUser;
use APress\Core\StaticSite\GenerationState;

$chemin = is_string($data['chemin'] ?? null) ? $data['chemin'] : '';
$utilisateur = ($data['utilisateur'] ?? null) instanceof AdminUser ? $data['utilisateur'] : null;
/** @var list<array{label: string, items: list<array{chemin: string, libelle: string}>}> $groupes */
$groupes = is_array($data['menu'] ?? null) ? $data['menu'] : [];

$courant = static fn (string $c): bool => $chemin === $c || str_starts_with($chemin, $c . '/');

// Scripts et feuilles des extensions (Hooks::addAdminAsset).
/** @var list<string> $ressources */
$ressources = is_array($data['ressources'] ?? null) ? $data['ressources'] : [];
$feuilles = array_values(array_filter($ressources, static fn (string $f): bool => str_ends_with($f, '.css')));
$scripts = array_values(array_filter($ressources, static fn (string $f): bool => str_ends_with($f, '.js')));

$menu = [];
foreach ($groupes as $groupe) {
    $entrees = [];
    foreach ($groupe['items'] as $item) {
        $entrees[] = ['url' => $url->path($item['chemin']), 'libelle' => $item['libelle'], 'courant' => $courant($item['chemin'])];
    }
    $menu[] = [
        'libelle' => $groupe['label'],
        'url' => $entrees[0]['url'],
        'courant' => in_array(true, array_column($entrees, 'courant'), true),
        'entrees' => $entrees,
    ];
}
?>
<?= $partial('admin/cadre', [
    'titre' => $data['titre'] ?? 'Administration',
    'feuilles' => array_map($url->asset(...), ['admin.css', 'bureau.css', ...$feuilles, 'editeur.css', 'cadre.css']),
    'script' => $url->asset('admin.js'),
    'scripts' => array_map($url->asset(...), $scripts),
    'nonce' => $data['nonce'] ?? '',
    'base' => $data['basePath'] ?? '',
    'accueil' => ['url' => $url->admin(), 'libelle' => 'Administration', 'courant' => $chemin === '/admin'],
    'siteUrl' => $url->path('/'),
    'env' => ($data['isProduction'] ?? true) === false ? ($data['env'] ?? '') : '',
    'compte' => $utilisateur === null ? null : [
        'nom' => $utilisateur->displayName,
        'role' => $utilisateur->role->label(),
        'url' => $url->admin(),
        'deconnexion' => $url->admin('deconnexion'),
        'jeton' => is_string($data['csrfToken'] ?? null) ? $data['csrfToken'] : '',
    ],
    'menu' => $menu,
    'flash' => $data['flash'] ?? null,
    'contenu' => $content,
    'pied' => ($data['generation'] ?? null) instanceof GenerationState ? $partial('admin/partials/barre-generation', $data) : '',
]) ?>
