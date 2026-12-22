<?php

declare(strict_types=1);

namespace APress\Core\Front;

use APress\Core\Analytics\MatomoConfig;
use APress\Core\ClockInterface;
use APress\Core\Config;
use APress\Core\Contact\ContactPage;
use APress\Core\Csrf;
use APress\Core\Editorial\HomeSectionForm;
use APress\Core\Editorial\MapSettings;
use APress\Core\Editorial\SiteIdentity;
use APress\Core\Http\Middleware\SecurityHeaders;
use APress\Core\I18n\Locale;
use APress\Core\Navigation\LinkDirectory;
use APress\Core\Navigation\MenuRenderer;
use APress\Core\Navigation\NavMenu;
use APress\Core\Repository\SettingRepository;
use APress\Core\Request;
use APress\Core\StaticSite\Generator;

/**
 * Contexte commun à toutes les pages publiques.
 *
 * Rassemble ce dont la mise en page a besoin quelle que soit la page : langue,
 * nonce de la CSP, préfixe de chemin, menus, environnement — et ce que les
 * extensions y ajoutent ({@see PageContext}).
 */
final class Chrome
{
    /** Styles d'entrée de menu active proposés à l'artiste ; le premier est le défaut. */
    public const ACTIVE_STYLES = ['souligne', 'gras', 'inverse', 'couleur'];

    /**
     * Partie du site à laquelle appartient chaque route publique du cœur.
     *
     * @var array<string, string>
     */
    private const SECTIONS = [
        'page.about' => 'about',
        'blog.index' => 'news',
        'blog.show' => 'news',
        'page.booklet' => 'booklet',
        'contact.form' => 'contact',
        'contact.submit' => 'contact',
    ];

    /**
     * @param iterable<PageContext> $contexts
     */
    public function __construct(
        private readonly Config $config,
        private readonly ClockInterface $clock,
        private readonly Csrf $csrf,
        private readonly SettingRepository $settings,
        private readonly MenuRenderer $menus,
        private readonly LinkDirectory $links,
        private readonly iterable $contexts = [],
        private readonly ?MatomoConfig $matomo = null,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function base(Request $request, Locale $locale): array
    {
        // Rendu pour le site statique (retours du 2026-09-25, point 7) : la page
        // sera la même pour tous, elle ne porte donc rien de la session —
        // etat.js complète le jeton et la pastille chez le visiteur.
        $statique = $request->attribute(Generator::ATTRIBUTE) === '1';
        $cles = array_keys($this->links->all());
        $parties = self::SECTIONS;
        $ajouts = [];
        foreach ($this->contexts as $contexte) {
            $parties += $contexte->menuSections();
            $ajouts += $contexte->data($request, $locale, $statique);
        }

        return [
            ...$ajouts,
            'locale' => $locale,
            'nonce' => $request->attribute(SecurityHeaders::NONCE_ATTRIBUTE) ?? '',
            'basePath' => $request->basePath,
            'env' => $this->config->env,
            'isProduction' => $this->config->isProduction(),
            'isStatic' => $statique,
            'year' => $this->clock->now()->format('Y'),
            // Des formulaires postent depuis le front : le jeton doit être
            // disponible à tout gabarit public qui en porte un.
            'csrfToken' => $statique ? '' : $this->csrf->token(),
            // Mesure d'audience (Matomo auto-hébergé), null si non configurée.
            'matomo' => $this->matomo,
            // Renseignés par chaque contrôleur : le lien de changement de langue
            // doit mener à la page ÉQUIVALENTE, pas à l'accueil.
            'localeSwitch' => [],
            'alternates' => [],
            'canonical' => null,
            // Entrée de menu active, déduite de la route, et son style (réglage).
            'currentSection' => $parties[$request->attribute('route') ?? ''] ?? null,
            'navActiveStyle' => $this->activeStyle(),
            // Menus composés par glisser-déposer en back-office (retours du 2026-09-25).
            'menuItems' => $this->menus->resolve(
                NavMenu::fromStored($this->settings->json(NavMenu::MAIN_SETTING), $this->links->defaultMain(), $cles),
                $locale,
            ),
            'footerItems' => $this->menus->resolve(
                NavMenu::fromStored($this->settings->json(NavMenu::FOOTER_SETTING), $this->links->defaultFooter(), $cles),
                $locale,
            ),
            // Variables de thème choisies en back-office, servies dans un <style>
            // à nonce (la CSP interdit les attributs style). Couleur #rrggbb seule.
            'themeCss' => $this->themeCss(),
            'metaDescription' => null,
            // Carte interactive, rendue par le bloc « Carte » (retours du 2026-09-25).
            'map' => MapSettings::fromStored($this->settings->json(MapSettings::SETTING)),
            // Coordonnées, reprises en bas du menu mobile (demande du 2026-10-13).
            'contactInfo' => $this->contactPage(),
        ];
    }

    /**
     * Coordonnées (Contenus › Pages › Contact, retour client du 2026-09-29).
     */
    public function contactPage(): ContactPage
    {
        return ContactPage::fromStored($this->settings->json(ContactPage::SETTING));
    }

    /**
     * Identité du site (Paramètres › Global, retours du 2026-09-25).
     */
    public function identity(): SiteIdentity
    {
        return SiteIdentity::fromStored($this->settings->json(SiteIdentity::SETTING));
    }

    /**
     * Style d'entrée active choisi en back-office (`nav.active_style`).
     *
     * Une valeur inconnue retombe sur le défaut : elle finit dans un attribut
     * HTML, seule une valeur de la liste fermée peut y parvenir.
     */
    private function activeStyle(): string
    {
        $style = $this->settings->json('nav.active_style')['style'] ?? null;

        return in_array($style, self::ACTIVE_STYLES, true) ? $style : self::ACTIVE_STYLES[0];
    }

    private function themeCss(): string
    {
        $couleur = HomeSectionForm::color($this->settings->json('nav.active_style')['color'] ?? null);
        $declarations = $couleur === null ? '' : '--actif: ' . $couleur . '; ';
        $regles = '';

        foreach ($this->contexts as $contexte) {
            $variables = $contexte->cssVariables();
            $declarations .= $variables === '' ? '' : $variables . ' ';
            $regles .= $contexte->css();
        }

        return ($declarations === '' ? '' : ':root { ' . $declarations . '} ') . $regles;
    }
}
