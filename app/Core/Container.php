<?php

declare(strict_types=1);

namespace App\Core;

use Closure;
use LogicException;

defined('SP_ROOT') || exit;

/** Services by class name, each built once on first use. Modules add theirs in Module::register(). */
final class Container
{
    /** @var array<class-string, Closure(Container): object> */
    private array $factories = [];

    /** @var array<class-string, object> */
    private array $instances = [];

    /**
     * @template T of object
     * @param class-string<T> $id
     * @param Closure(Container): T $factory
     */
    public function set(string $id, Closure $factory): void
    {
        if (isset($this->instances[$id])) {
            throw new LogicException("$id is already in use and cannot be replaced.");
        }
        $this->factories[$id] = $factory;
    }

    /**
     * @template T of object
     * @param class-string<T> $id
     * @return T
     */
    public function get(string $id): object
    {
        if (!isset($this->instances[$id])) {
            $factory = $this->factories[$id] ?? throw new LogicException("No service is registered as $id.");
            $this->instances[$id] = $factory($this);
        }
        /** @var T */
        return $this->instances[$id];
    }

    public function has(string $id): bool
    {
        return isset($this->factories[$id]);
    }
}
