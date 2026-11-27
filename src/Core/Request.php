<?php

declare(strict_types=1);

/**
 * Immutable Request value object.
 *
 * Reads globals once at construction; never touches superglobals afterwards.
 * Provides typed accessors for input (GET / POST / JSON body / headers).
 *
 * @package App\Core
 * @security-level core
 */

namespace App\Core;

final class Request
{
    public readonly string $method;
    public readonly string $path;
    public readonly string $query;

    /** @var array<string, mixed> */
    public readonly array $get;

    /** @var array<string, mixed> */
    public readonly array $post;

    /** @var array<string, string> */
    public readonly array $server;

    /** @var array<string, string> */
    public readonly array $headers;

    public function __construct()
    {
        $this->server  = $_SERVER;
        $this->method  = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
        $this->path    = $this->parsePath();
        $this->query   = (string) ($_SERVER['QUERY_STRING'] ?? '');
        $this->get     = $_GET;
        $this->post    = $this->readBody();
        $this->headers = $this->readHeaders();
    }

    public static function fromGlobals(): self
    {
        return new self();
    }

    /** Fetch a single input value (POST wins over GET). */
    public function input(string $key, mixed $default = null): mixed
    {
        if (array_key_exists($key, $this->post)) {
            return $this->post[$key];
        }
        if (array_key_exists($key, $this->get)) {
            return $this->get[$key];
        }

        return $default;
    }

    /** All input merged (POST > GET). */
    public function all(): array
    {
        return array_merge($this->get, $this->post);
    }

    public function header(string $name, ?string $default = null): ?string
    {
        return $this->headers[strtolower($name)] ?? $default;
    }

    public function isPost(): bool
    {
        return $this->method === 'POST';
    }

    public function isAjax(): bool
    {
        return strtolower((string) $this->header('X-Requested-With')) === 'xmlhttprequest';
    }

    public function ip(): string
    {
        // Trust only REMOTE_ADDR — never trust X-Forwarded-For without a known proxy in front.
        return (string) ($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1');
    }

    public function userAgent(): string
    {
        return (string) ($_SERVER['HTTP_USER_AGENT'] ?? '');
    }

    private function parsePath(): string
    {
        $uri = (string) ($_SERVER['REQUEST_URI'] ?? '/');
        // Strip query string
        $qpos = strpos($uri, '?');
        if ($qpos !== false) {
            $uri = substr($uri, 0, $qpos);
        }

        return '/' . trim($uri, '/');
    }

    /** @return array<string, mixed> */
    private function readBody(): array
    {
        // POST form fields by default
        $post = $_POST;
        // Merge JSON body if Content-Type is application/json
        $ct = (string) ($_SERVER['CONTENT_TYPE'] ?? '');
        if (str_contains(strtolower($ct), 'application/json')) {
            $raw = file_get_contents('php://input');
            if (is_string($raw) && $raw !== '') {
                $decoded = json_decode($raw, true);
                if (is_array($decoded)) {
                    $post = array_merge($post, $decoded);
                }
            }
        }

        return $post;
    }

    /** @return array<string, string> */
    private function readHeaders(): array
    {
        $headers = [];
        foreach ($this->server as $key => $value) {
            if (str_starts_with($key, 'HTTP_')) {
                $name = strtolower(str_replace('_', '-', substr($key, 5)));
                $headers[$name] = (string) $value;
            } elseif (in_array($key, ['CONTENT_TYPE', 'CONTENT_LENGTH'], true)) {
                $name = strtolower(str_replace('_', '-', $key));
                $headers[$name] = (string) $value;
            }
        }

        return $headers;
    }
}
