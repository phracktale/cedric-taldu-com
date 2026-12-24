<?php

declare(strict_types=1);

namespace APress\Boutique;

use APress\Boutique\Domain\Catalog\PrintSettings;
use APress\Boutique\Domain\Order\TermsPdf;
use APress\Boutique\Service\Payment\StripeStartupCheck;
use APress\Boutique\Site\CartContext;
use APress\Boutique\Site\CartState;
use APress\Boutique\Site\PrintQualityPanel;
use APress\Boutique\Site\SellerContact;
use APress\Boutique\Site\ShopSeller;
use APress\Core\Contact\ContactDetails;
use APress\Core\Container;
use APress\Core\Extension\AdminMenuItem;
use APress\Core\Extension\ExtensionInterface;
use APress\Core\Extension\Hooks;
use APress\Core\Extension\StartupCheck;
use APress\Core\Front\PageContext;
use APress\Core\Front\VisitorState;
use APress\Core\Media\MediaPanels;
use APress\Core\Repository\SettingRepository;
use APress\Core\Route;
use APress\Core\Site\Resolve;
use APress\Galerie\Site\ArtworkSeller;

/**
 * Extension « Boutique » : panier, commande et paiement, espace client, tirages,
 * facturation et livraison. Elle vend les œuvres de l'extension Galerie.
 *
 * L'imprimeur à la demande (Service\Fulfillment\PrintOnDemand) et la liste de
 * diffusion (MailingList du cœur) sont facultatifs.
 */
final class BoutiqueExtension implements ExtensionInterface
{
    public const NAME = 'boutique';

    public function register(Hooks $hooks): void
    {
        foreach (self::routes() as $route) {
            $hooks->addRoute($route);
        }

        // Une vente change la disponibilité d'une œuvre : les pages statiques sont à refaire.
        $hooks->addPublicWrite('checkout.');
        $hooks->addPublicWrite('stripe.webhook');

        BoutiqueServices::register($hooks);
        $hooks->contribute(StartupCheck::class, StripeStartupCheck::class);
        $hooks->contribute(ContactDetails::class, SellerContact::class);
        $hooks->contribute(MediaPanels::class, PrintQualityPanel::class);
        $hooks->contribute(ArtworkSeller::class, ShopSeller::class);
        $hooks->contribute(PageContext::class, CartContext::class);
        $hooks->contribute(VisitorState::class, CartState::class);

        $hooks->addAdminMenuItem(new AdminMenuItem('Facturation', 'admin.billing.edit', 'Boutique', 10));
        $hooks->addAdminMenuItem(new AdminMenuItem('Commandes', 'admin.order.index', 'Boutique', 20));
        $hooks->addAdminMenuItem(new AdminMenuItem('Livraisons', 'admin.delivery.edit', 'Boutique', 30));
        $hooks->addAdminMenuItem(new AdminMenuItem('Impression', 'admin.print.edit', 'Paramètres', 10));
        $hooks->addSettingTitle(PrintSettings::SETTING, 'Formats d’impression');
        $hooks->addSettingTitle('shipping', 'Livraisons');

        $hooks->addAdminAsset('admin.css');
        $hooks->addPublicStyle('boutique.css');
        $hooks->addPublicScript('boutique.js');
        $hooks->addHeaderTool('partials/boutique/entete');

        // Un thème montre le panier et l'espace client seulement si la boutique est là.
        $hooks->shareWithTemplates('boutique', static fn (): bool => true);
        $hooks->shareWithTemplates('termsPdf', static fn (Container $c): TermsPdf
            => TermsPdf::fromStored(Resolve::get($c, SettingRepository::class)->json(TermsPdf::SETTING)));
    }

    /**
     * @return list<Route>
     */
    public static function routes(): array
    {
        /** @var list<Route> $routes */
        $routes = require dirname(__DIR__) . '/routes.php';

        return $routes;
    }
}
