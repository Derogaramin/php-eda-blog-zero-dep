<?php

declare(strict_types=1);

/**
 * Pipeline gaya onion — di bawah 30 baris, dengan callable murni.
 *
 * @package App\Core
 * @security-level core
 */

namespace App\Core;

final class Pipeline
{
    /** @param array<int, callable> $stages setiap stage: fn(mixed $payload, callable $next): mixed */
    public function __construct(
        private array $stages,
    ) {
    }

    public function process(mixed $payload): mixed
    {
        $next = array_reduce(
            array_reverse($this->stages),
            static fn (callable $carry, callable $stage): callable =>
                static fn (mixed $p): mixed => $stage($p, $carry),
            static fn (mixed $p): mixed => $p
        );

        return $next($payload);
    }
}
