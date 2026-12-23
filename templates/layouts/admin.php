<?php

/**
 * Mise en page du back-office : prépare les données du cadre WordPress, que
 * porte le cœur A-Press (gabarit admin/cadre, feuille apress/cadre.css).
 *
 * C'est la SEULE : il n'y a pas de thème d'administration. Le back-office
 * n'emprunte pas la charte du site qu'il administre.
 *
 * Garanties : pas de <script> ni de <style> sans nonce (CSP stricte et sans
 * unsafe-inline), toute sortie échappée par le cadre, déconnexion en POST avec
 * jeton.
 *
 * @var array<string, mixed>          $data
 * @var APress\Core\I18n\UrlGenerator $url
 * @var string                        $content rendu de la page, deja echappe
 * @var callable                      $partial
 */

declare(strict_types=1);

use APress\Core\Admin\AdminUser;
use APress\Core\Editorial\SiteIdentity;
use APress\Core\StaticSite\GenerationState;
use App\Service\View\AdminMenu;

$base = is_string($data['basePath'] ?? null) ? $data['basePath'] : '';
$chemin = is_string($data['chemin'] ?? null) ? $data['chemin'] : '';
$utilisateur = ($data['utilisateur'] ?? null) instanceof AdminUser ? $data['utilisateur'] : null;
$site = ($data['site'] ?? null) instanceof SiteIdentity ? $data['site'] : SiteIdentity::fromStored([]);
$siteNom = $site->name !== '' ? $site->name : 'Mon site';

/** @var list<array{chemin: string, libelle: string, groupe?: string}> $menuExtensions */
$menuExtensions = is_array($data['menuExtensions'] ?? null) ? $data['menuExtensions'] : [];
// Scripts et feuilles des extensions, sous assets/apress/<extension>/.
/** @var list<string> $ressources */
$ressources = is_array($data['ressources'] ?? null) ? $data['ressources'] : [];
$fichiers = static fn (string $type): array => array_map(
    static fn (string $fichier): string => $url->asset('apress/' . $fichier),
    array_values(array_filter($ressources, static fn (string $fichier): bool => str_ends_with($fichier, $type))),
);
?>
<?= $partial('admin/cadre', [
    'titre' => is_string($data['titre'] ?? null) ? $data['titre'] : 'Administration',
    'siteNom' => $siteNom,
    // Le cadre en dernier : ses règles ont le dernier mot sur l'habillage.
    'feuilles' => [$url->asset('apress/bureau.css'), $url->asset('css/admin.css'), ...$fichiers('.css'), $url->asset('apress/editeur.css'), $url->asset('apress/cadre.css')],
    'script' => $url->asset('apress/bureau.js'),
    'scripts' => $fichiers('.js'),
    'nonce' => $data['nonce'] ?? '',
    'base' => $base,
    'classe' => 'admin',
    'accueil' => ['url' => $base . '/admin', 'libelle' => $siteNom, 'courant' => $chemin === '/admin'],
    'siteUrl' => $url->route('home', ['locale' => 'fr']),
    'env' => ($data['isProduction'] ?? true) === false ? ($data['env'] ?? '') : '',
    'compte' => $utilisateur === null ? null : [
        'nom' => $utilisateur->displayName,
        'role' => $utilisateur->role->label(),
        'url' => $base . '/admin/compte/2fa',
        'liens' => [
            ['url' => $base . '/admin/compte/2fa', 'libelle' => 'Double authentification'],
            ['url' => $base . '/admin/compte/mot-de-passe', 'libelle' => 'Mot de passe'],
        ],
        'deconnexion' => $base . '/admin/deconnexion',
        'jeton' => is_string($data['csrfToken'] ?? null) ? $data['csrfToken'] : '',
    ],
    'menu' => $utilisateur === null ? [] : AdminMenu::cadre($base, $chemin, $menuExtensions),
    'contenu' => $content,
    'pied' => ($data['generation'] ?? null) instanceof GenerationState
        ? $partial('admin/partials/barre-generation', $data)
        : '',
]) ?>
