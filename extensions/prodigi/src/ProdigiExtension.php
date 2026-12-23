<?php

declare(strict_types=1);

namespace APress\Prodigi;

use APress\Core\Extension\ExtensionInterface;
use APress\Core\Extension\Hooks;
use APress\Core\Route;
use App\Service\Fulfillment\PrintOnDemand;
use App\Service\Prodigi\ProdigiPrinter;

/**
 * Extension « prodigi » (A-Press, lot A4) : l'imprimeur à la demande de la
 * boutique, par son seul contrat.
 *
 * Première livraison du lot : le code reste dans src/Service/Prodigi du site,
 * câblé par ProdigiServices. Les colonnes prodigi_* restent aux tables de la
 * boutique (migrations 0010 à 0012), et gardent leurs valeurs une fois
 * l'extension désactivée.
 */
final class ProdigiExtension implements ExtensionInterface
{
    public const NAME = 'prodigi';

    public function register(Hooks $hooks): void
    {
        foreach (self::routes() as $route) {
            $hooks->addRoute($route);
        }

        $hooks->contribute(PrintOnDemand::class, ProdigiPrinter::class);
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
