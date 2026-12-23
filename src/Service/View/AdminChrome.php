<?php

declare(strict_types=1);

namespace App\Service\View;

use APress\Core\ClockInterface;
use APress\Core\Config;
use APress\Core\Csrf;
use APress\Core\Request;
use APress\Core\Response;
use APress\Core\View\View;
use APress\Core\Http\Middleware\SecurityHeaders;
use APress\Core\Auth\AdminSession;
use APress\Core\Auth\AuditTrail;
use APress\Core\StaticSite\GenerationStore;
use APress\Core\Ui\AdminPages;
use Closure;
use DateTimeImmutable;

/**
 * Contexte commun a toutes les pages du back-office.
 *
 * Pendant de Chrome pour le front, avec trois differences qui tiennent au fait
 * qu'il s'agit d'une interface privee :
 *
 *  - `Cache-Control: no-store` sur TOUTE reponse. Une page d'administration en
 *    cache partage, c'est un jeton CSRF servi a plusieurs visiteurs et une fiche
 *    de commande lisible apres deconnexion.
 *  - Le jeton CSRF est fourni au gabarit : chaque formulaire le porte.
 *  - L'interface est en francais seulement (04-back-office, en-tete) : aucune
 *    negociation de langue, aucun hreflang.
 */
final class AdminChrome implements AdminPages
{
    public function __construct(
        private readonly View $view,
        private readonly Config $config,
        private readonly Csrf $csrf,
        private readonly AdminSession $session,
        private readonly AuditTrail $audit,
        private readonly ClockInterface $clock,
        // Barre fixe de la génération statique (retours du 2026-09-25, point 7).
        private readonly ?GenerationStore $generation = null,
        // Entrées de menu des extensions actives (A-Press, lot 2). Calculées à
        // la demande : une page qui ne rend pas le menu ne démarre rien.
        private readonly ?Closure $extensionMenu = null,
        // Scripts et feuilles des extensions (Hooks::adminAssets), à la demande aussi.
        private readonly ?Closure $extensionAssets = null,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public function page(Request $request, string $template, array $data = [], int $status = 200): Response
    {
        $user = $this->session->currentUser();

        $html = $this->view->render($template, [
            'nonce' => $request->attribute(SecurityHeaders::NONCE_ATTRIBUTE) ?? '',
            'basePath' => $request->basePath,
            'env' => $this->config->env,
            'isProduction' => $this->config->isProduction(),
            'csrfToken' => $this->csrf->token(),
            'utilisateur' => $user,
            'titre' => 'Administration',
            'chemin' => $request->path,
            'generation' => $user === null ? null : $this->generation?->load(),
            'menuExtensions' => $user === null || $this->extensionMenu === null ? [] : ($this->extensionMenu)(),
            'ressources' => $user === null || $this->extensionAssets === null ? [] : ($this->extensionAssets)(),
            ...$data,
        ], layout: 'layouts/admin');

        return Response::html($html, $status)
            ->withHeader('Cache-Control', 'no-store, no-cache, must-revalidate, private')
            // 09-environnements §7 : le back-office n'est jamais indexe, quel
            // que soit l'environnement — la preprod comme la production.
            ->withHeader('X-Robots-Tag', 'noindex, nofollow');
    }

    public function audit(): AuditTrail
    {
        return $this->audit;
    }

    /**
     * Acteur a inscrire au journal d'audit.
     *
     * Null est possible en theorie — une action d'administration sans session —
     * mais AuthGuard l'exclut sur toute route fermee. Le journal accepte
     * l'absence d'acteur plutot que de refuser la trace : mieux vaut savoir
     * qu'une action a eu lieu sans savoir qui, que de ne rien savoir.
     */
    public function currentUserId(): ?int
    {
        return $this->session->currentUser()?->id;
    }

    public function now(): DateTimeImmutable
    {
        return $this->clock->now();
    }
}
