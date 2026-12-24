<?php

declare(strict_types=1);

namespace APress\Prodigi;

use APress\Boutique\Service\Fulfillment\PrintOnDemand;
use APress\Core\Extension\ExtensionInterface;
use APress\Core\Extension\Hooks;
use APress\Core\Extension\StartupCheck;
use APress\Core\Route;

/**
 * Extension « prodigi » : l'imprimeur à la demande de la
 * boutique, par son seul contrat.
 *
 * Les colonnes prodigi_* appartiennent aux tables de la boutique et gardent leurs
 * valeurs une fois l'extension désactivée.
 */
final class ProdigiExtension implements ExtensionInterface
{
    public const NAME = 'prodigi';

    public function register(Hooks $hooks): void
    {
        foreach (self::routes() as $route) {
            $hooks->addRoute($route);
        }

        ProdigiServices::register($hooks);
        $hooks->contribute(StartupCheck::class, ProdigiStartupCheck::class);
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
