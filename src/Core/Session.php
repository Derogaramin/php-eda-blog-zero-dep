<?php

declare(strict_types=1);

/**
 * Session aman — cookie HttpOnly + Secure (opsional) + SameSite=Strict.
 *
 * regenerate() wajib setelah login (mencegah Session Fixation).
 * flash() untuk pesan sekali-pakai antar request.
 *
 * @package App\Core
 * @security-level security
 */

namespace App\Core;

final class Session
{
    private static bool $started = false;

    /** @var array<string, mixed> */
    private static array $config;

    /** @param array<string, mixed> $config */
    public static function configure(array $config): void
    {
        self::$config = $config;
    }

    public static function start(): void
    {
        if (self::$started || session_status() === PHP_SESSION_ACTIVE) {
            self::$started = true;

            return;
        }
        $cfg = self::$config ?? [
            'name'      => 'eda_blog',
            'lifetime'  => 0,
            'path'      => '/',
            'domain'    => '',
            'secure'    => false,
            'httponly'  => true,
            'samesite'  => 'Strict',
        ];
        if (!empty($cfg['name'])) {
            session_name((string) $cfg['name']);
        }
        session_set_cookie_params([
            'lifetime' => (int) $cfg['lifetime'],
            'path'     => (string) $cfg['path'],
            'domain'   => (string) $cfg['domain'],
            'secure'   => (bool) $cfg['secure'],
            'httponly' => (bool) $cfg['httponly'],
            'samesite' => (string) $cfg['samesite'],
        ]);
        // Restrict session ID entropy source + strict mode (reject unauthenticated IDs).
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        session_start();
        self::$started = true;
    }

    public static function regenerate(): void
    {
        self::start();
        session_regenerate_id(true);
    }

    public static function id(): string
    {
        self::start();

        return (string) session_id();
    }

    public static function set(string $key, mixed $value): void
    {
        self::start();
        $_SESSION[$key] = $value;
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        self::start();

        return $_SESSION[$key] ?? $default;
    }

    public static function has(string $key): bool
    {
        self::start();

        return isset($_SESSION[$key]);
    }

    public static function forget(string $key): void
    {
        self::start();
        unset($_SESSION[$key]);
    }

    /** Flash a one-shot message. Set with value, read with null. */
    public static function flash(string $key, ?string $message = null): ?string
    {
        self::start();
        if ($message !== null) {
            $_SESSION['_flash'][$key] = $message;

            return null;
        }
        $value = $_SESSION['_flash'][$key] ?? null;
        unset($_SESSION['_flash'][$key]);

        return $value;
    }

    public static function destroy(): void
    {
        self::start();
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
        self::$started = false;
    }
}
