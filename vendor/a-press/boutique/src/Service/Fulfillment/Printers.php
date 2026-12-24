<?php

declare(strict_types=1);

namespace APress\Boutique\Service\Fulfillment;

/**
 * L'imprimeur à la demande en service : le premier qu'une extension apporte, ou
 * aucun. La boutique passe toujours par ici, sans savoir de qui il s'agit.
 */
final class Printers
{
    /**
     * @param iterable<PrintOnDemand> $printers
     */
    public function __construct(private readonly iterable $printers)
    {
    }

    public function current(): ?PrintOnDemand
    {
        foreach ($this->printers as $printer) {
            return $printer;
        }

        return null;
    }
}
