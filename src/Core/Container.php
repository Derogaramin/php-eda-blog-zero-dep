<?php

declare(strict_types=1);

/**
 * Container DI minimalis — manual, tanpa autowiring magic.
 *
 * Setiap service didaftarkan dengan factory; instance disimpan sebagai singleton.
 * Dependency selalu eksplisit, sehingga graph dependency dapat dibaca statis.
 *
 * @package App\Core
 * @security-level core
 */

namespace App\Core;

use Closure;

final class Container
{
    /** @var array<string, Closure> */
    private array $factories = [];

    /** @var array<string, object> */
    private array $singletons = [];

    /** @var array<string, mixed> */
    private array $values = [];

    /**
     * Register a singleton factory.
     *
     * @param Closure(self): object $factory
     */
    public function set(string $id, Closure $factory): void
    {
        $this->factories[$id] = $factory;
    }

    /**
     * Bind a scalar/array value (config, request input, etc.).
     */
    public function bind(string $id, mixed $value): void
    {
        $this->values[$id] = $value;
    }

    public function get(string $id): object
    {
        if (isset($this->singletons[$id])) {
            return $this->singletons[$id];
        }
        if (!isset($this->factories[$id])) {
            throw new \RuntimeException("No factory registered for service '{$id}'");
        }
        $object = ($this->factories[$id])($this);
        $this->singletons[$id] = $object;

        return $object;
    }

    public function value(string $id): mixed
    {
        if (!array_key_exists($id, $this->values)) {
            throw new \RuntimeException("No value bound for '{$id}'");
        }

        return $this->values[$id];
    }

    public function has(string $id): bool
    {
        return isset($this->factories[$id])
            || isset($this->singletons[$id])
            || array_key_exists($id, $this->values);
    }
}
