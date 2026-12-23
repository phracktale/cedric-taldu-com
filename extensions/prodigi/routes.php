<?php

/**
 * Adresses appelées par Prodigi : elles sont déclarées chez lui, ne pas les changer.
 */

declare(strict_types=1);

use APress\Core\Route;
use App\Http\Controller\Front\PrintAssetController;
use App\Http\Controller\Front\ProdigiWebhookController;

return [
    // Fichier d'impression : route machine (non localisée), à jeton signé. Sert
    // l'image prête à imprimer, rangée hors webroot, au robot de Prodigi.
    new Route(
        'print.asset',
        'GET',
        '/impression/{token}',
        [PrintAssetController::class, 'serve'],
        requirements: ['token' => '[0-9]+\.[0-9a-f]+'],
    ),

    // Rappels de statut. Le secret dans le chemin authentifie l'appel (Prodigi ne
    // signe pas) : exempt de CSRF, comme le webhook Stripe.
    new Route(
        'prodigi.webhook',
        'POST',
        '/webhooks/prodigi/{secret}',
        [ProdigiWebhookController::class, 'handle'],
        requirements: ['secret' => '[0-9a-f]{32}'],
        csrfExempt: true,
    ),
];
