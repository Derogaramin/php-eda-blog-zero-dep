<?php

declare(strict_types=1);

/**
 * Penangan error global — tanpa bocoran detail di production.
 *
 * Error PHP -> ErrorException; Throwable ditangkap handler, dicatat di log,
 * pesan mentah hanya ditampilkan bila APP_DEBUG=true (dan tetap di-escape).
 *
 * @package App\Core
 * @security-level security
 */

namespace App\Core;

final class ErrorHandler
{
    public function __construct(
        private Logger $logger,
        private bool $debug = false,
    ) {
    }

    public function register(): void
    {
        ini_set('display_errors', $this->debug ? '1' : '0');
        ini_set('display_startup_errors', $this->debug ? '1' : '0');
        error_reporting(E_ALL);
        set_error_handler([$this, 'handleError']);
        set_exception_handler([$this, 'handleException']);
        register_shutdown_function([$this, 'handleShutdown']);
    }

    public function handleError(int $number, string $message, string $file, int $line): bool
    {
        if ((error_reporting() & $number) === 0) {
            return false; // suppressed error — defer to PHP
        }
        throw new \ErrorException($message, 0, $number, $file, $line);
    }

    public function handleException(\Throwable $e): void
    {
        $this->logger->log('error', $e->getMessage(), [
            'type' => $e::class,
            'file' => $e->getFile(),
            'line' => $e->getLine(),
        ]);
        http_response_code(500);
        if (headers_sent() === false) {
            header('Content-Type: text/html; charset=UTF-8');
        }
        if ($this->debug) {
            echo '<!doctype html><meta charset="utf-8"><pre style="padding:1em;background:#fff3cd;color:#333;border:1px solid #ffc107">';
            echo self::escape($e->getMessage()), "\n\n", self::escape($e->getTraceAsString());
            echo '</pre>';
        } else {
            echo '<!doctype html><meta charset="utf-8"><title>خطای سرور</title>';
            echo '<body style="font-family:sans-serif;padding:2em;background:#f8f9fa;color:#495057">';
            echo '<h1>خطای داخلی سرور</h1><p>جزئیات در لاگ ثبت شد. لطفاً بعداً دوباره تلاش کنید.</p>';
            echo '</body>';
        }
        exit(1);
    }

    public function handleShutdown(): void
    {
        $error = error_get_last();
        if ($error !== null && in_array(
            $error['type'],
            [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR],
            true
        )) {
            $this->logger->log('critical', 'Fatal: ' . $error['message'], [
                'file' => $error['file'],
                'line' => $error['line'],
            ]);
        }
    }

    private static function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
    }
}
