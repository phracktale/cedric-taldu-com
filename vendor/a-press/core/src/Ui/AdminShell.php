<?php

declare(strict_types=1);

namespace APress\Core\Ui;

use APress\Core\Auth\AdminSession;
use APress\Core\Auth\AuditTrail;
use APress\Core\ClockInterface;
use APress\Core\Config;
use APress\Core\Content\ContentModel;
use APress\Core\Csrf;
use APress\Core\Extension\Hooks;
use APress\Core\Http\Middleware\SecurityHeaders;
use APress\Core\Request;
use APress\Core\Response;
use APress\Core\SessionInterface;
use APress\Core\StaticSite\GenerationStore;
use DateTimeImmutable;

/**
 * Cadre commun des pages d'administration du cœur : compte connecté, jeton
 * CSRF, menu (rubriques du modèle de contenu, puis entrées des extensions),
 * message de retour, et en-têtes d'une interface privée (no-store, noindex).
 */
final class AdminShell implements AdminPages
{
    private const FLASH = 'apress.flash';

    /** Écrans du site éditorial, rangés par rubrique du menu. */
    private const EDITORIAL = [
        'Contenus' => ['/admin/pages' => 'Pages', '/admin/medias' => 'Médiathèque'],
        'Modules' => ['/admin/messages' => 'Messages', '/admin/carte' => 'Carte interactive'],
        'Paramètres' => [
            '/admin/global' => 'Global',
            '/admin/menu' => 'Menu',
            '/admin/templates' => 'Templates',
            '/admin/blocs' => 'Blocs',
            '/admin/ecoindex' => 'EcoIndex',
            '/admin/themes' => 'Thèmes',
            '/admin/extensions' => 'Extensions',
            '/admin/historique' => 'Historique',
        ],
    ];

    public function __construct(
        private readonly AdminView $view,
        private readonly Config $config,
        private readonly Csrf $csrf,
        private readonly AdminSession $session,
        private readonly SessionInterface $store,
        private readonly AuditTrail $audit,
        private readonly ClockInterface $clock,
        private readonly ContentModel $model,
        private readonly Hooks $hooks,
        private readonly ?GenerationStore $generation = null,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public function page(Request $request, string $template, array $data = [], int $status = 200): Response
    {
        $user = $this->session->currentUser();
        $flash = $this->store->get(self::FLASH);
        $this->store->remove(self::FLASH);

        $html = $this->view->render($template, [
            'titre' => 'Administration',
            'utilisateur' => $user,
            'basePath' => $request->basePath,
            'csrfToken' => $this->csrf->token(),
            'chemin' => $request->path,
            'menu' => $user === null ? [] : $this->menu(),
            'flash' => $flash,
            'nonce' => $request->attribute(SecurityHeaders::NONCE_ATTRIBUTE) ?? '',
            'generation' => $user === null ? null : $this->generation?->load(),
            'isProduction' => $this->config->isProduction(),
            'env' => $this->config->env,
            'ressources' => $this->hooks->adminAssets(),
            ...$data,
        ], 'admin/layout');

        return Response::html($html, $status)
            ->withHeader('Cache-Control', 'no-store, no-cache, must-revalidate, private')
            ->withHeader('X-Robots-Tag', 'noindex, nofollow');
    }

    public function flash(string $message): void
    {
        $this->store->set(self::FLASH, $message);
    }

    public function audit(): AuditTrail
    {
        return $this->audit;
    }

    public function currentUserId(): ?int
    {
        return $this->session->currentUser()?->id;
    }

    public function now(): DateTimeImmutable
    {
        return $this->clock->now();
    }

    /**
     * @return list<array{label: string, items: list<array{chemin: string, libelle: string}>}>
     */
    private function menu(): array
    {
        $groups = [];
        foreach ($this->model->menu() as $key => $label) {
            $groups[$key] = ['label' => $label, 'items' => []];
        }

        foreach ($this->model->types() as $type) {
            $key = $type->menu ?? '_contenus';
            $groups[$key] ??= ['label' => 'Contenus', 'items' => []];
            $groups[$key]['items'][] = ['chemin' => '/admin/contenu/' . $type->name, 'libelle' => $type->label];
        }

        foreach ($this->hooks->adminMenu() as $item) {
            // Une rubrique nommée par l'extension se crée au besoin (« Galerie »).
            $label = $item->group === 'extensions' ? 'Extensions' : $item->group;
            $target = self::groupNamed($groups, $label) ?? '_' . $label;
            $groups[$target] ??= ['label' => $label, 'items' => []];
            $groups[$target]['items'][] = ['chemin' => $this->routePath($item->routeName), 'libelle' => $item->label];
        }

        // Un écran d'extension à la même adresse prend la place de celui du cœur.
        $pris = array_merge(...array_map(static fn (array $g): array => array_column($g['items'], 'chemin'), array_values($groups)));
        foreach (self::EDITORIAL as $label => $ecrans) {
            $target = self::groupNamed($groups, $label) ?? $label;
            $groups[$target] ??= ['label' => $label, 'items' => []];
            foreach (array_diff_key($ecrans, array_flip($pris)) as $chemin => $libelle) {
                $groups[$target]['items'][] = ['chemin' => $chemin, 'libelle' => $libelle];
            }
        }

        return array_values(array_filter($groups, static fn (array $g): bool => $g['items'] !== []));
    }

    /**
     * @param array<string, array{label: string, items: list<array{chemin: string, libelle: string}>}> $groups
     */
    private static function groupNamed(array $groups, ?string $label): ?string
    {
        foreach ($groups as $key => $group) {
            if ($group['label'] === $label) {
                return $key;
            }
        }

        return null;
    }

    private function routePath(string $routeName): string
    {
        foreach ($this->hooks->routes() as $route) {
            if ($route->name === $routeName) {
                return $route->path;
            }
        }

        return '/admin';
    }
}
