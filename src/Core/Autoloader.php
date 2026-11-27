<?php

declare(strict_types=1);

/**
 * Autoloader PSR-4 mainual — tanpa Composer, tanpa vendor/.
 *
 * Setiap komponen ditulis tangan sesuai filosofi "deliberate reinvention"
 * dari skill php-zero-dep. Namespace `App\` dipetakan ke `src/`.
 *
 * @package App\Core
 * @security-level core
 */

namespace App\Core;

final class Autoloader
{
    /** @var array<string, string> prefix namespace => base directory */
    private array $prefixes = [];

    public function addNamespace(string $prefix, string $baseDir): void
    {
        $this->prefixes[rtrim($prefix, '\\') . '\\'] = rtrim($baseDir, '/\\') . DIRECTORY_SEPARATOR;
    }

    public function register(): void
    {
        spl_autoload_register([$this, 'load']);
    }

    private function load(string $class): void
    {
        foreach ($this->prefixes as $prefix => $baseDir) {
            if (!str_starts_with($class, $prefix)) {
                continue;
            }
            $relative = str_replace('\\', DIRECTORY_SEPARATOR, substr($class, strlen($prefix)));
            $file = $baseDir . $relative . '.php';
            if (is_file($file)) {
                require $file;
                return;
            }
        }
        // Silent miss — let other autoloaders (test fixtures, etc.) try.
    }
}
