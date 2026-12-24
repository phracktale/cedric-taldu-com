<?php

declare(strict_types=1);

namespace APress\Prodigi;

use APress\Core\Extension\StartupCheck;
use Closure;

/**
 * Mode live refusé hors production avant la première page : ces impressions sont
 * réellement facturées.
 */
final class ProdigiStartupCheck implements StartupCheck
{
    /**
     * @param Closure(): ProdigiConfig $config lève si la configuration est interdite
     */
    public function __construct(private readonly Closure $config)
    {
    }

    public function check(): void
    {
        ($this->config)();
    }
}
