<?php

declare(strict_types=1);

namespace APress\Core\Extension;

/**
 * Contrôle d'une extension au démarrage, avant la première page.
 *
 * Une extension en panne est d'ordinaire ignorée et journalisée. Ce contrôle est
 * l'exception : ce qu'il lève ARRÊTE le site. À réserver à une configuration
 * dangereuse, comme une clé de paiement de production hors production.
 */
interface StartupCheck
{
    /**
     * @throws \RuntimeException si le site ne doit pas démarrer
     */
    public function check(): void;
}
