<?php

declare(strict_types=1);

namespace APress\Boutique\Service\Payment;

use APress\Core\Extension\StartupCheck;
use Closure;

/**
 * Clés Stripe contrôlées avant la première page (06-securite §7) : une clé de
 * production hors production, ou incohérente avec le mode, arrête le site.
 */
final class StripeStartupCheck implements StartupCheck
{
    /**
     * @param Closure(): StripeConfig $config lève si la configuration est interdite
     */
    public function __construct(private readonly Closure $config)
    {
    }

    public function check(): void
    {
        ($this->config)();
    }
}
