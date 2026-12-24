<?php

declare(strict_types=1);

namespace APress\Prodigi;

use APress\Boutique\Repository\FulfillmentRepository;
use APress\Boutique\Service\Fulfillment\ShipmentRecorder;
use APress\Core\Config;
use APress\Core\Container;
use APress\Core\Env;
use APress\Core\Extension\Hooks;
use APress\Core\I18n\UrlGenerator;
use APress\Core\LoggerInterface;
use APress\Core\RandomInterface;
use APress\Core\Site\Resolve;
use APress\Core\Site\SitePath;
use APress\Prodigi\Http\PrintAssetController;
use APress\Prodigi\Http\ProdigiWebhookController;

/** Câblage de l'extension Prodigi. */
final class ProdigiServices
{
    /** Port par copie, en centimes, quand le devis est indisponible : 7,90 €. */
    private const FALLBACK_SHIPPING_CENTS = '790';

    public static function register(Hooks $hooks): void
    {
        self::configuration($hooks);
        self::printFiles($hooks);
        self::orders($hooks);
    }

    private static function configuration(Hooks $hooks): void
    {
        // PRODIGI_ENV choisit la clé (sandbox | live) ; contrôlé au démarrage.
        $hooks->addService(ProdigiConfig::class, static function (Container $c): ProdigiConfig {
            $env = Resolve::get($c, Env::class);

            return ProdigiConfig::resolve(
                $env->getOptional('PRODIGI_ENV', ProdigiConfig::MODE_SANDBOX) ?? ProdigiConfig::MODE_SANDBOX,
                Resolve::get($c, Config::class)->env,
                [
                    'sandboxKey' => $env->getOptional('PRODIGI_SANDBOX_API_KEY', '') ?? '',
                    'liveKey' => $env->getOptional('PRODIGI_LIVE_API_KEY', '') ?? '',
                ],
            );
        });
        $hooks->addService(ProdigiStartupCheck::class, static fn (Container $c): ProdigiStartupCheck => new ProdigiStartupCheck(
            static fn (): ProdigiConfig => Resolve::get($c, ProdigiConfig::class),
        ));
        $hooks->addService(ProdigiClientInterface::class, static fn (Container $c): ProdigiClientInterface
            => new ProdigiClient(Resolve::get($c, ProdigiConfig::class)));
    }

    /** Fichiers haute définition : hors webroot, SANS ré-encodage, servis par une adresse à jeton signé. */
    private static function printFiles(Hooks $hooks): void
    {
        $hooks->addService(PrintAssetStore::class, static fn (Container $c): PrintAssetStore => new PrintAssetStore(
            Resolve::get($c, RandomInterface::class),
            Resolve::get($c, SitePath::class)->root . '/storage/print',
        ));
        $hooks->addService(PrintAssetUrl::class, static fn (Container $c): PrintAssetUrl
            => new PrintAssetUrl(Resolve::get($c, Config::class)->securityPepper));
        $hooks->addService(PrintAssetController::class, static fn (Container $c): PrintAssetController => new PrintAssetController(
            Resolve::get($c, PrintAssetUrl::class),
            Resolve::get($c, FulfillmentRepository::class),
            Resolve::get($c, PrintAssetStore::class),
        ));
    }

    private static function orders(Hooks $hooks): void
    {
        $hooks->addService(ProdigiPrinter::class, static fn (Container $c): ProdigiPrinter => new ProdigiPrinter(
            Resolve::get($c, ProdigiClientInterface::class),
            new ProdigiShipping(
                Resolve::get($c, ProdigiClientInterface::class),
                Resolve::get($c, ProdigiConfig::class),
                Resolve::get($c, FulfillmentRepository::class),
                Resolve::get($c, LoggerInterface::class),
                max(0, (int) Resolve::get($c, Env::class)
                    ->getOptional('PRODIGI_FALLBACK_SHIPPING_CENTS', self::FALLBACK_SHIPPING_CENTS)),
            ),
            new ProdigiSubmission(
                Resolve::get($c, ProdigiClientInterface::class),
                Resolve::get($c, ProdigiConfig::class),
                Resolve::get($c, FulfillmentRepository::class),
                Resolve::get($c, PrintAssetUrl::class),
                Resolve::get($c, UrlGenerator::class),
                Resolve::get($c, LoggerInterface::class),
                self::callbackSecret($c),
            ),
        ));
        $hooks->addService(ProdigiWebhookController::class, static fn (Container $c): ProdigiWebhookController
            => new ProdigiWebhookController(
                self::callbackSecret($c),
                Resolve::get($c, FulfillmentRepository::class),
                Resolve::get($c, ShipmentRecorder::class),
                Resolve::get($c, LoggerInterface::class),
            ));
    }

    /**
     * Secret du rappel, dérivé du poivre (aucune variable en plus) : il vit dans
     * l'URL et authentifie POST /webhooks/prodigi/{secret}.
     */
    private static function callbackSecret(Container $c): string
    {
        return substr(hash_hmac('sha256', 'prodigi-callback', Resolve::get($c, Config::class)->securityPepper), 0, 32);
    }
}
