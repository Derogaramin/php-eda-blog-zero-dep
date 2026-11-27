<?php

declare(strict_types=1);

/**
 * View layer dengan escaping otomatis di helper.
 *
 * Aturan: setiap keluaran variabel dari template dilewatkan melalui e() —
 * htmlspecialchars(..., ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8').
 * Path template di-sanitize (no `..`, no backslash) untuk mencegah traversal.
 *
 * @package App\Core
 * @security-level security
 */

namespace App\Core;

final class View
{
    public function __construct(
        private string $dir,
    ) {
    }

    /**
     * Register a global `e()` helper function so templates can call
     * `e($value)` without having to import View on every included file.
     * Idempotent — safe to call multiple times.
     */
    public static function registerHelpers(): void
    {
        if (function_exists('e')) {
            return;
        }
        // Declaring inside a namespaced method normally creates App\Core\e;
        // wrap the declaration in an explicit global-namespace block to
        // make it truly global.
        eval('namespace { function e(mixed $value): string { return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, "UTF-8"); } }');
    }

    /**
     * Render a template.
     *
     * @param array<string, mixed> $data
     */
    public function render(string $template, array $data = []): string
    {
        // Ensure global helper exists before any template is included.
        self::registerHelpers();
        $safe = str_replace(['..', '\\'], '', $template);
        $file = $this->dir . '/' . $safe . '.php';
        if (!is_file($file)) {
            throw new \RuntimeException("Template not found: {$template}");
        }
        // Inject helpers + flash + csrf into the template scope.
        // Accept either '_csrf' or 'csrf' key from controllers.
        $e       = [self::class, 'e'];
        $csrf    = $data['_csrf'] ?? $data['csrf'] ?? null;
        $flash   = $data['_flash'] ?? $data['flash'] ?? [];
        unset($data['_csrf'], $data['_flash'], $data['csrf'], $data['flash']);
        extract($data, EXTR_SKIP);
        ob_start();
        include $file;

        return (string) ob_get_clean();
    }

    /** Escape — the ONLY safe way to echo variable data in a template. */
    public static function e(mixed $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    /** Render partial inside a template (returns string). */
    public function partial(string $template, array $data = []): string
    {
        return $this->render($template, $data);
    }
}
