<?php

declare(strict_types=1);

namespace APress\Core\Site;

use APress\Core\Container;
use APress\Core\Extension\Hooks;
use APress\Core\LoggerInterface;
use APress\Core\LogLevel;
use IteratorAggregate;
use Throwable;
use Traversable;

/**
 * Services par lesquels les extensions répondent à une accroche (Hooks::contribute).
 *
 * Construits au premier parcours. Une extension dont le service ne se construit
 * pas est journalisée et ignorée : elle ne casse aucune page du site.
 *
 * @template T of object
 * @implements IteratorAggregate<int, T>
 */
final class Contributions implements IteratorAggregate
{
    /** @var list<T>|null */
    private ?array $services = null;

    /**
     * @param class-string<T> $contract
     */
    public function __construct(
        private readonly Container $container,
        private readonly string $contract,
    ) {
    }

    /**
     * @return Traversable<int, T>
     */
    public function getIterator(): Traversable
    {
        yield from $this->services ??= $this->build();
    }

    /**
     * @return list<T>
     */
    private function build(): array
    {
        $hooks = $this->container->get(Hooks::class);
        assert($hooks instanceof Hooks);

        $services = [];
        foreach ($hooks->contributors($this->contract) as $id) {
            try {
                $service = $this->container->get($id);
                if ($service instanceof $this->contract) {
                    $services[] = $service;
                    continue;
                }
                $raison = 'n’implémente pas le contrat';
            } catch (Throwable $exception) {
                $raison = $exception->getMessage();
            }

            $logger = $this->container->get(LoggerInterface::class);
            assert($logger instanceof LoggerInterface);
            $logger->log(LogLevel::Error, 'Contribution d’extension ignorée', [
                'contrat' => $this->contract,
                'service' => $id,
                'raison' => $raison,
            ]);
        }

        return $services;
    }
}
