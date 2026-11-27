<?php

declare(strict_types=1);

/**
 * Router segment-by-segment tanpa regex berbahaya.
 *
 * Parameter ditulis sebagai `{name}`. Cocokan dilakukan string biasa, jadi
 * tidak ada ReDoS atau injection via pattern. Validasi nilai parameter
 * tetap tanggung jawab handler (pemisahan rute dari validasi).
 *
 * Middleware: onion pipeline sederhana. Setiap middleware menerima context
 * dan callable $next; memutuskan lanjut atau memotong.
 *
 * @package App\Core
 * @security-level core
 */

namespace App\Core;

final class Router
{
    /** @var array<string, array<string, callable>> METHOD => pattern => handler */
    private array $routes = [];

    /** @var array<int, callable> */
    private array $middleware = [];

    public function add(string $method, string $pattern, callable $handler): void
    {
        $this->routes[strtoupper($method)][$pattern] = $handler;
    }

    public function get(string $pattern, callable $handler): void
    {
        $this->add('GET', $pattern, $handler);
    }

    public function post(string $pattern, callable $handler): void
    {
        $this->add('POST', $pattern, $handler);
    }

    public function put(string $pattern, callable $handler): void
    {
        $this->add('PUT', $pattern, $handler);
    }

    public function delete(string $pattern, callable $handler): void
    {
        $this->add('DELETE', $pattern, $handler);
    }

    public function use(callable $middleware): void
    {
        $this->middleware[] = $middleware;
    }

    /**
     * Dispatch request. Middlewares wrap the matched handler as onion.
     *
     * @param array<string, mixed> $ctx base context (request data, container, ...)
     */
    public function dispatch(string $method, string $path, array $ctx = []): void
    {
        $router = $this;
        $core = static function (array $ctx) use ($router, $method, $path): void {
            $router->match($method, $path, $ctx);
        };
        $next = $core;
        foreach (array_reverse($this->middleware) as $mw) {
            $next = static function (array $ctx) use ($mw, $next): void {
                $mw($ctx, $next);
            };
        }
        $next($ctx);
    }

    private function match(string $method, string $path, array $ctx): void
    {
        $segments = self::split($path);
        $allowed = [];
        foreach ($this->routes as $routeMethod => $patterns) {
            foreach ($patterns as $pattern => $handler) {
                $params = self::matchPattern(self::split($pattern), $segments);
                if ($params === null) {
                    continue;
                }
                if ($routeMethod !== $method) {
                    $allowed[] = $routeMethod;
                    continue;
                }
                $result = $handler(array_merge($ctx, ['params' => $params]));
                // If the handler returns a Response, send it (the
                // controller pattern returns Response from each method).
                if ($result instanceof \App\Core\Response) {
                    $result->send();
                }
                return;
            }
        }
        if ($allowed !== []) {
            header('Allow: ' . implode(', ', array_unique($allowed)));
            http_response_code(405);
            // Render a friendly 405 page if a View is available, else plain.
            $this->renderErrorPage(405, 'Method Not Allowed');
            return;
        }
        http_response_code(404);
        $this->renderErrorPage(404, 'Not Found');
    }

    /**
     * @param array<int, string> $patternSegs
     * @param array<int, string> $pathSegs
     * @return array<string, string>|null
     */
    private static function matchPattern(array $patternSegs, array $pathSegs): ?array
    {
        $n = count($patternSegs);
        if ($n !== count($pathSegs)) {
            return null;
        }
        $params = [];
        for ($i = 0; $i < $n; $i++) {
            $seg = $patternSegs[$i];
            if ($seg !== '' && $seg[0] === '{' && str_ends_with($seg, '}')) {
                $params[substr($seg, 1, -1)] = $pathSegs[$i];
            } elseif ($seg !== $pathSegs[$i]) {
                return null;
            }
        }

        return $params;
    }

    /** @return array<int, string> */
    private static function split(string $path): array
    {
        return array_values(array_filter(
            explode('/', trim($path, '/')),
            static fn (string $s): bool => $s !== ''
        ));
    }

    private function renderErrorPage(int $code, string $message): void
    {
        // Minimal fallback; controllers normally override this with templated views.
        header('Content-Type: text/plain; charset=UTF-8');
        echo "{$code} {$message}\n";
    }

    /** Build a URL for a named pattern with parameters. */
    public function urlFor(string $pattern, array $params = []): string
    {
        $url = $pattern;
        foreach ($params as $name => $value) {
            $url = str_replace('{' . $name . '}', rawurlencode((string) $value), $url);
        }

        return $url;
    }
}
