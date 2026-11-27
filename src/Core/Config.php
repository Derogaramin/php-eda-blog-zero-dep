<?php

declare(strict_types=1);

/**
 * Configuration loader — read-only access to config/app.php.
 *
 * @package App\Core
 * @security-level core
 */

namespace App\Core;

final class Config
{
    /** @var array<string, mixed> */
    private array $data;

    public function __construct(string $file)
    {
        if (!is_file($file)) {
            throw new \RuntimeException("Config file not found: {$file}");
        }
        /** @var array<string, mixed> $data */
        $data = require $file;
        $this->data = $data;
    }

    /**
     * Dot-notation getter: $cfg->get('app.debug').
     */
    public function get(string $key, mixed $default = null): mixed
    {
        $cursor = $this->data;
        foreach (explode('.', $key) as $segment) {
            if (!is_array($cursor) || !array_key_exists($segment, $cursor)) {
                return $default;
            }
            $cursor = $cursor[$segment];
        }

        return $cursor;
    }

    /** @return array<string, mixed> */
    public function all(): array
    {
        return $this->data;
    }
}
