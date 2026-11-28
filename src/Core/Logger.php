<?php

declare(strict_types=1);

/**
 * Logger berbasis file dengan 8 level PSR-3 dan redaksi data sensitif.
 *
 * Kunci password/token/secret/key/api_key di context tidak pernah dicatat.
 * Format: ISO-8601 + level + pesan terinterpolasi + context JSON.
 *
 * @package App\Core
 * @security-level security
 */

namespace App\Core;

final class Logger
{
    private const LEVELS = [
        'debug' => 0, 'info' => 1, 'notice' => 2, 'warning' => 3,
        'error' => 4, 'critical' => 5, 'alert' => 6, 'emergency' => 7,
    ];

    private const REDACT = ['password', 'token', 'secret', 'key', 'api_key', 'csrf', 'cookie'];

    public function __construct(
        private string $file,
        private string $minLevel = 'debug',
    ) {
        $dir = dirname($this->file);
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
    }

    public function log(string $level, string $message, array $context = []): void
    {
        $priority = self::LEVELS[$level] ?? null;
        if ($priority === null) {
            throw new \InvalidArgumentException("Unknown log level: {$level}");
        }
        if ($priority < (self::LEVELS[$this->minLevel] ?? 0)) {
            return;
        }
        $line = sprintf(
            "[%s] %s: %s %s\n",
            date('c'),
            strtoupper($level),
            $this->interpolate($message, $context),
            $this->encode($this->redact($context))
        );
        file_put_contents($this->file, $line, FILE_APPEND | LOCK_EX);
    }

    public function debug(string $message, array $context = []): void
    {
        $this->log('debug', $message, $context);
    }

    public function info(string $message, array $context = []): void
    {
        $this->log('info', $message, $context);
    }

    public function notice(string $message, array $context = []): void
    {
        $this->log('notice', $message, $context);
    }

    public function warning(string $message, array $context = []): void
    {
        $this->log('warning', $message, $context);
    }

    public function error(string $message, array $context = []): void
    {
        $this->log('error', $message, $context);
    }

    public function critical(string $message, array $context = []): void
    {
        $this->log('critical', $message, $context);
    }

    private function interpolate(string $message, array $context): string
    {
        $replacements = [];
        foreach ($context as $k => $v) {
            if (is_scalar($v) || $v === null) {
                $replacements['{' . $k . '}'] = (string) $v;
            }
        }

        return strtr($message, $replacements);
    }

    /** @param array<string, mixed> $context */
    private function redact(array $context): array
    {
        foreach ($context as $k => $v) {
            $lk = strtolower((string) $k);
            if (in_array($lk, self::REDACT, true)) {
                $context[$k] = '[REDACTED]';
            } elseif (is_array($v)) {
                $context[$k] = $this->redact($v);
            }
        }

        return $context;
    }

    private function encode(array $context): string
    {
        if ($context === []) {
            return '';
        }
        $json = json_encode($context, JSON_UNESCAPED_UNICODE | JSON_PARTIAL_OUTPUT_ON_ERROR);

        return $json === false ? '{}' : $json;
    }
}
