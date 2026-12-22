<?php

declare(strict_types=1);

namespace APress\Core\View;

/**
 * Valeurs communes à tous les gabarits d'un moteur de rendu, sous `$data[$key]`,
 * résolues une fois, au premier rendu qui ne les fournit pas lui-même.
 */
trait SharedValues
{
    /** @var array<string, callable(): mixed> */
    private array $resolvers = [];

    /** @var array<string, mixed> */
    private array $shared = [];

    /**
     * @param callable(): mixed $resolver
     */
    public function share(string $key, callable $resolver): void
    {
        $this->resolvers[$key] = $resolver;
        unset($this->shared[$key]);
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    private function withShared(array $data): array
    {
        foreach ($this->resolvers as $key => $resolver) {
            if (!array_key_exists($key, $data)) {
                if (!array_key_exists($key, $this->shared)) {
                    $this->shared[$key] = $resolver();
                }
                $data[$key] = $this->shared[$key];
            }
        }

        return $data;
    }
}
