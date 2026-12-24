<?php

declare(strict_types=1);

namespace APress\Core\Extension;

use APress\Core\Composition\BlockType;
use APress\Core\Contact\ContactDetails;
use APress\Core\Contact\ContactListener;
use APress\Core\Contact\ContactSubjects;
use APress\Core\Contact\MailingList;
use APress\Core\Container;
use APress\Core\Editorial\HomeBlockData;
use APress\Core\Editorial\HomeSection;
use APress\Core\Front\PageContext;
use APress\Core\Front\PublicPages;
use APress\Core\Front\VisitorState;
use APress\Core\Media\ImageWidths;
use APress\Core\Media\MediaPanels;
use APress\Core\Media\MediaUsageProvider;
use APress\Core\Navigation\LinkTargets;
use APress\Core\Route;
use APress\Core\Ui\DashboardPanel;
use LogicException;

/**
 * Ce que les extensions actives ajoutent au site, collecté au démarrage.
 *
 * Les points d'accroche sont typés : une extension ajoute un objet Route, une
 * entrée de menu ou une fabrique de service, jamais une chaîne libre qu'un
 * site devrait interpréter.
 */
final class Hooks
{
    /**
     * Contrats du cœur qu'un service d'extension peut remplir : voir contribute().
     * Une extension peut en définir d'autres pour celles qui dépendent d'elle.
     */
    public const CONTRACTS = [
        PublicPages::class,
        LinkTargets::class,
        PageContext::class,
        VisitorState::class,
        HomeBlockData::class,
        ContactSubjects::class,
        ContactListener::class,
        ContactDetails::class,
        MailingList::class,
        MediaUsageProvider::class,
        MediaPanels::class,
        ImageWidths::class,
        DashboardPanel::class,
        StartupCheck::class,
    ];

    /** @var array<string, list<string>> contrat → ids de services */
    private array $contributors = [];

    /** @var list<HomeSection> */
    private array $homeSections = [];

    /** @var array<string, string> */
    private array $settingTitles = [];

    /** @var array<string, array{label: string, blocks: list<array<string, mixed>>}> */
    private array $blockPresets = [];

    /** @var list<string> */
    private array $publicWrites = [];

    /** @var array<string, callable(Container): mixed> */
    private array $sharedData = [];

    /** @var list<Route> */
    private array $routes = [];

    /** @var list<AdminMenuItem> */
    private array $adminMenu = [];

    /** @var array<string, callable> */
    private array $services = [];

    /** @var list<string> */
    private array $booted = [];

    /** @var list<string> */
    private array $templateDirectories = [];

    /** @var list<string> */
    private array $editorPanels = [];

    /** @var list<BlockType> */
    private array $blockTypes = [];

    /** @var list<string> */
    private array $langDirectories = [];

    /** @var list<string> */
    private array $adminAssets = [];

    /** @var list<string> */
    private array $publicStyles = [];

    /** @var list<string> */
    private array $publicScripts = [];

    /** @var list<string> */
    private array $headerTools = [];

    /**
     * Reprend tout ce que l'extension $name a déclaré. Fait en une fois, après
     * un register() réussi : une extension en panne ne laisse rien derrière elle.
     */
    public function absorb(self $own, string $name): void
    {
        foreach ($own->services as $id => $factory) {
            $this->addService($id, $factory);
        }
        foreach ($own->contributors as $contract => $ids) {
            $this->contributors[$contract] = [...($this->contributors[$contract] ?? []), ...$ids];
        }
        $prefixed = static fn (string $file): string => $name . '/' . $file;
        $this->routes = [...$this->routes, ...$own->routes];
        $this->adminMenu = [...$this->adminMenu, ...$own->adminMenu];
        $this->editorPanels = [...$this->editorPanels, ...$own->editorPanels];
        $this->blockTypes = [...$this->blockTypes, ...$own->blockTypes];
        $this->homeSections = [...$this->homeSections, ...$own->homeSections];
        $this->publicWrites = [...$this->publicWrites, ...$own->publicWrites];
        $this->templateDirectories = [...$this->templateDirectories, ...$own->templateDirectories];
        $this->langDirectories = [...$this->langDirectories, ...$own->langDirectories];
        $this->adminAssets = [...$this->adminAssets, ...array_map($prefixed, $own->adminAssets)];
        $this->publicStyles = [...$this->publicStyles, ...array_map($prefixed, $own->publicStyles)];
        $this->publicScripts = [...$this->publicScripts, ...array_map($prefixed, $own->publicScripts)];
        $this->headerTools = [...$this->headerTools, ...$own->headerTools];
        $this->blockPresets = [...$this->blockPresets, ...$own->blockPresets];
        $this->settingTitles = [...$this->settingTitles, ...$own->settingTitles];
        $this->sharedData = [...$this->sharedData, ...$own->sharedData];
    }

    /**
     * Dossier de libellés {fr,en}.php : ExtensionManager y inscrit le dossier
     * lang/ de chaque extension démarrée. Le site garde le dernier mot.
     */
    public function addLangDirectory(string $directory): void
    {
        $this->langDirectories[] = $directory;
    }

    /**
     * @return list<string>
     */
    public function langDirectories(): array
    {
        return $this->langDirectories;
    }

    /**
     * Script (.js) ou feuille (.css) du dossier assets/ de l'extension, chargé
     * sur tous les écrans d'administration. Publié par Assets::publish().
     */
    public function addAdminAsset(string $file): void
    {
        $this->adminAssets[] = $file;
    }

    /**
     * @return list<string> chemins sous assets/apress/
     */
    public function adminAssets(): array
    {
        return $this->adminAssets;
    }

    /**
     * Feuille du thème neutre pour les pages de l'extension. Un thème de site
     * qui a sa propre mise en page ne la charge pas.
     */
    public function addPublicStyle(string $file): void
    {
        $this->publicStyles[] = $file;
    }

    /**
     * @return list<string> chemins sous assets/apress/
     */
    public function publicStyles(): array
    {
        return $this->publicStyles;
    }

    /**
     * Module JavaScript du thème neutre pour les pages de l'extension. Comme pour
     * les feuilles, un thème de site charge les siens.
     */
    public function addPublicScript(string $file): void
    {
        $this->publicScripts[] = $file;
    }

    /**
     * @return list<string> chemins sous assets/apress/
     */
    public function publicScripts(): array
    {
        return $this->publicScripts;
    }

    /**
     * Partiel affiché en haut de chaque page par l'en-tête neutre, avant les
     * langues : le lien du panier, par exemple. Il reçoit les données de la page.
     */
    public function addHeaderTool(string $template): void
    {
        $this->headerTools[] = $template;
    }

    /**
     * @return list<string>
     */
    public function headerTools(): array
    {
        return $this->headerTools;
    }

    /**
     * Dossier de gabarits d'une extension. ExtensionManager y inscrit le
     * dossier templates/ de chaque extension démarrée qui en a un ; le site le
     * place entre le thème actif et ses propres gabarits.
     */
    public function addTemplateDirectory(string $directory): void
    {
        $this->templateDirectories[] = $directory;
    }

    /**
     * @return list<string>
     */
    public function templateDirectories(): array
    {
        return $this->templateDirectories;
    }

    /**
     * Appelé par ExtensionManager une fois register() réussi. Le site s'en sert
     * pour masquer ce qui dépend d'une extension inactive (lien vers le panier…).
     */
    public function markBooted(string $name): void
    {
        $this->booted[] = $name;
    }

    public function isBooted(string $name): bool
    {
        return in_array($name, $this->booted, true);
    }

    /**
     * @return list<string>
     */
    public function booted(): array
    {
        return $this->booted;
    }

    public function addRoute(Route $route): void
    {
        $this->routes[] = $route;
    }

    public function addAdminMenuItem(AdminMenuItem $item): void
    {
        $this->adminMenu[] = $item;
    }

    /**
     * Panneau ajouté sous « Publier » dans l'éditeur d'une entrée : l'id d'un
     * service (déclaré par addService) qui implémente EditorPanel.
     */
    public function addEditorPanel(string $serviceId): void
    {
        $this->editorPanels[] = $serviceId;
    }

    /**
     * @return list<string> ids de services, dans l'ordre de déclaration
     */
    public function editorPanels(): array
    {
        return $this->editorPanels;
    }

    /**
     * Type de bloc proposé dans la palette et accepté par l'assainisseur.
     */
    public function addBlockType(BlockType $type): void
    {
        $this->blockTypes[] = $type;
    }

    /**
     * @return list<BlockType> à passer à BlockRegistry::adopt()
     */
    public function blockTypes(): array
    {
        return $this->blockTypes;
    }

    /**
     * Répond à une accroche du cœur (pages publiques, cibles de menu, contexte
     * des pages…) par un service, déclaré avec addService() ou connu du site.
     *
     * @param string $contract l'une des interfaces de CONTRACTS, ou celle d'une
     *                         extension dont le manifeste dépend
     */
    public function contribute(string $contract, string $serviceId): void
    {
        if (!interface_exists($contract)) {
            throw new LogicException(sprintf('« %s » n’est pas une accroche.', $contract));
        }

        $this->contributors[$contract][] = $serviceId;
    }

    /**
     * @return list<string> ids de services, dans l'ordre de déclaration
     */
    public function contributors(string $contract): array
    {
        return $this->contributors[$contract] ?? [];
    }

    /**
     * Module au contenu unique, réglé une fois pour tout le site, et son bloc.
     */
    public function addHomeSection(HomeSection $section): void
    {
        $this->homeSections[] = $section;
    }

    /**
     * @return list<HomeSection>
     */
    public function homeSections(): array
    {
        return $this->homeSections;
    }

    /**
     * Modèle de départ d'un bloc réutilisable ; un nom du cœur le remplace.
     *
     * @param list<array<string, mixed>> $blocks
     */
    public function addBlockPreset(string $name, string $label, array $blocks): void
    {
        $this->blockPresets[$name] = ['label' => $label, 'blocks' => $blocks];
    }

    /**
     * @return array<string, array{label: string, blocks: list<array<string, mixed>>}>
     */
    public function blockPresets(): array
    {
        return $this->blockPresets;
    }

    /**
     * Nom lisible d'un réglage de l'extension, pour l'historique des versions.
     */
    public function addSettingTitle(string $key, string $title): void
    {
        $this->settingTitles[$key] = $title;
    }

    /**
     * @return array<string, string>
     */
    public function settingTitles(): array
    {
        return $this->settingTitles;
    }

    /**
     * Valeur donnée à TOUS les gabarits sous `$data[$name]`, calculée au premier
     * rendu qui la demande.
     *
     * @param callable(Container): mixed $value
     */
    public function shareWithTemplates(string $name, callable $value): void
    {
        $this->sharedData[$name] = $value;
    }

    /**
     * @return array<string, callable(Container): mixed>
     */
    public function sharedData(): array
    {
        return $this->sharedData;
    }

    /**
     * Routes d'écriture hors administration qui changent une page publique (une
     * vente) : elles périment le site statique. Un nom, ou un préfixe finissant
     * par un point.
     */
    public function addPublicWrite(string $route): void
    {
        $this->publicWrites[] = $route;
    }

    /**
     * @return list<string>
     */
    public function publicWrites(): array
    {
        return $this->publicWrites;
    }

    public function addService(string $id, callable $factory): void
    {
        if (array_key_exists($id, $this->services)) {
            throw new LogicException(sprintf('Service « %s » déclaré deux fois par les extensions.', $id));
        }

        $this->services[$id] = $factory;
    }

    /**
     * @return list<Route>
     */
    public function routes(): array
    {
        return $this->routes;
    }

    /**
     * @return list<AdminMenuItem> triées par position, puis par ordre de déclaration
     */
    public function adminMenu(): array
    {
        $items = $this->adminMenu;
        usort($items, static fn (AdminMenuItem $a, AdminMenuItem $b): int => $a->position <=> $b->position);

        return $items;
    }

    /**
     * @return array<string, callable>
     */
    public function services(): array
    {
        return $this->services;
    }
}
