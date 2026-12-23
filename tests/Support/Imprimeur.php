<?php

declare(strict_types=1);

namespace Tests\Support;

use APress\Core\Config;
use APress\Core\Env;
use APress\Core\I18n\UrlGenerator;
use APress\Core\LoggerInterface;
use APress\Core\Router;
use App\Repository\FulfillmentRepository;
use App\Service\Prodigi\PrintAssetUrl;
use App\Service\Prodigi\ProdigiClientInterface;
use App\Service\Prodigi\ProdigiConfig;
use App\Service\Prodigi\ProdigiPrinter;
use App\Service\Prodigi\ProdigiShipping;
use App\Service\Prodigi\ProdigiSubmission;
use PDO;

/**
 * L'imprimeur Prodigi monté sur un client doublé, tel que la boutique le voit.
 */
final class Imprimeur
{
    public static function prodigi(
        ProdigiClientInterface $client,
        PDO $pdo,
        LoggerInterface $logger,
        int $forfait = 790,
        string $cle = 'sk-sandbox',
    ): ProdigiPrinter {
        $config = ProdigiConfig::resolve('sandbox', 'preprod', ['sandboxKey' => $cle, 'liveKey' => '']);
        $depot = new FulfillmentRepository($pdo);
        $url = new UrlGenerator(
            new Router(Routes::all()),
            Config::fromEnv(Env::fromArray([
                'APP_ENV' => 'preprod',
                'APP_DEBUG' => '0',
                'APP_URL' => 'https://example.test',
                'APP_BASE_PATH' => '',
                'APP_DEFAULT_LOCALE' => 'fr',
                'APP_LOCALES' => 'fr,en',
                'TRUSTED_PROXIES' => '',
                'SECURITY_PEPPER' => str_repeat('a', 64),
            ])),
            '',
            dirname(__DIR__, 2) . '/public',
        );

        return new ProdigiPrinter(
            $client,
            new ProdigiShipping($client, $config, $depot, $logger, $forfait),
            new ProdigiSubmission(
                $client,
                $config,
                $depot,
                new PrintAssetUrl('secret-impression'),
                $url,
                $logger,
                str_repeat('a', 32),
            ),
        );
    }
}
