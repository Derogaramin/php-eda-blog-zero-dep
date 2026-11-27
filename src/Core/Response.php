<?php

declare(strict_types=1);

/**
 * Response writer — explicit status, headers, and body.
 *
 * Headers are sent once via header(); body buffered then echoed.
 * Use send() exactly once per request.
 *
 * @package App\Core
 * @security-level core
 */

namespace App\Core;

final class Response
{
    private int $status = 200;
    /** @var array<string, string> */
    private array $headers = [];
    private string $body = '';

    public function setStatus(int $code): self
    {
        $this->status = $code;

        return $this;
    }

    public function setHeader(string $name, string $value): self
    {
        $this->headers[$name] = $value;

        return $this;
    }

    public function setBody(string $body): self
    {
        $this->body = $body;

        return $this;
    }

    public function html(string $body, int $status = 200): self
    {
        $this->setStatus($status);
        $this->setHeader('Content-Type', 'text/html; charset=UTF-8');
        $this->body = $body;

        return $this;
    }

    public function json(mixed $data, int $status = 200): self
    {
        $this->setStatus($status);
        $this->setHeader('Content-Type', 'application/json; charset=UTF-8');
        $this->body = (string) json_encode(
            $data,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        );

        return $this;
    }

    public function redirect(string $url, int $status = 302): self
    {
        $this->setStatus($status);
        $this->setHeader('Location', $url);
        $this->body = '';

        return $this;
    }

    public function text(string $body, int $status = 200): self
    {
        $this->setStatus($status);
        $this->setHeader('Content-Type', 'text/plain; charset=UTF-8');
        $this->body = $body;

        return $this;
    }

    public function send(): void
    {
        http_response_code($this->status);
        foreach ($this->headers as $name => $value) {
            header("{$name}: {$value}");
        }
        echo $this->body;
    }
}
