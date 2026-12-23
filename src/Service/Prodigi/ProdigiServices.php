<?php

declare(strict_types=1);

namespace App\Service\Prodigi;

use APress\Core\Config;
use APress\Core\Container;
use APress\Core\Env;
use APress\Core\I18n\UrlGenerator;
use APress\Core\LoggerInterface;
use APress\Core\RandomInterface;
use App\Http\Controller\Front\PrintAssetController;
use App\Http\Controller\Front\ProdigiWebhookController;
use App\Repository\FulfillmentRepository;
use App\Service\Fulfillment\ShipmentRecorder;

/**
 * Câblage de Prodigi, à part de celui de la boutique : l'extension « prodigi »
 * le reprendra tel quel (13-a-press-cms-complet, lot A4, seconde livraison).
 */
final class ProdigiServices
{
    public static function register(Container $container, Config $config, Env $env, string $rootPath): void
    {
        // PRODIGI_ENV choisit la clé (sandbox | live). Résolue au démarrage : le
        // live est refusé hors production (impressions réellement facturées).
        $prodigi = ProdigiConfig::resolve(
            $env->getOptional('PRODIGI_ENV', ProdigiConfig::MODE_SANDBOX) ?? ProdigiConfig::MODE_SANDBOX,
            $config->env,
            [
                'sandboxKey' => $env->getOptional('PRODIGI_SANDBOX_API_KEY', '') ?? '',
                'liveKey' => $env->getOptional('PRODIGI_LIVE_API_KEY', '') ?? '',
            ],
        );
        // Forfait de secours du port (par copie, en centimes) : il prend le relais
        // dès que le devis est indisponible. Défaut 790 = 7,90 €.
        $forfait = max(0, (int) ($env->getOptional('PRODIGI_FALLBACK_SHIPPING_CENTS', '790') ?? '790'));
        // Secret du rappel, dérivé du poivre (aucune variable en plus) : il vit dans
        // l'URL et authentifie POST /webhooks/prodigi/{secret}.
        $secret = substr(hash_hmac('sha256', 'prodigi-callback', $config->securityPepper), 0, 32);

        $container->instance(ProdigiConfig::class, $prodigi);
        $container->set(
            ProdigiClientInterface::class,
            static fn (Container $c): ProdigiClientInterface => new ProdigiClient(self::get($c, ProdigiConfig::class)),
        );

        // Fichier d'impression haute définition : hors webroot, SANS ré-encodage
        // (source artiste de confiance), servi par une adresse à jeton signé.
        $container->set(PrintAssetStore::class, static fn (Container $c): PrintAssetStore => new PrintAssetStore(
            self::get($c, RandomInterface::class),
            $rootPath . '/storage/print',
        ));
        $container->set(PrintAssetUrl::class, static fn (): PrintAssetUrl => new PrintAssetUrl($config->securityPepper));
        $container->set(PrintAssetController::class, static fn (Container $c): PrintAssetController => new PrintAssetController(
            self::get($c, PrintAssetUrl::class),
            self::get($c, FulfillmentRepository::class),
            self::get($c, PrintAssetStore::class),
        ));

        $container->set(ProdigiPrinter::class, static fn (Container $c): ProdigiPrinter => new ProdigiPrinter(
            self::get($c, ProdigiClientInterface::class),
            new ProdigiShipping(
                self::get($c, ProdigiClientInterface::class),
                self::get($c, ProdigiConfig::class),
                self::get($c, FulfillmentRepository::class),
                self::get($c, LoggerInterface::class),
                $forfait,
            ),
            new ProdigiSubmission(
                self::get($c, ProdigiClientInterface::class),
                self::get($c, ProdigiConfig::class),
                self::get($c, FulfillmentRepository::class),
                self::get($c, PrintAssetUrl::class),
                self::get($c, UrlGenerator::class),
                self::get($c, LoggerInterface::class),
                $secret,
            ),
        ));

        $container->set(ProdigiWebhookController::class, static fn (Container $c): ProdigiWebhookController
            => new ProdigiWebhookController(
                $secret,
                self::get($c, FulfillmentRepository::class),
                self::get($c, ShipmentRecorder::class),
                self::get($c, LoggerInterface::class),
            ));
    }

    /**
     * @template T of object
     * @param  class-string<T> $id
     * @return T
     */
    private static function get(Container $container, string $id): object
    {
        $service = $container->get($id);
        assert($service instanceof $id);

        return $service;
    }
}
