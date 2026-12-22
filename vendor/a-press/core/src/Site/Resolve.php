<?php

declare(strict_types=1);

namespace APress\Core\Site;

use APress\Core\Container;

/**
 * Lecture typée du conteneur, pour le câblage.
 */
final class Resolve
{
    /**
     * @template T of object
     * @param class-string<T> $id
     * @return T
     */
    public static function get(Container $c, string $id): object
    {
        $service = $c->get($id);
        assert($service instanceof $id);

        return $service;
    }
}
