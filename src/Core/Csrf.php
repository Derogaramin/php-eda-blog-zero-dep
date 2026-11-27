<?php

declare(strict_types=1);

/**
 * Token CSRF yang ditandatangani dengan HMAC-SHA256 — stateless.
 *
 * token = HMAC-SHA256(session_id, APP_KEY)
 * Verifikasi memakai hash_equals() untuk perbandingan waktu-konstan.
 * Tidak ada penyimpanan sisi-server selain session_id.
 *
 * @package App\Core
 * @security-level security
 */

namespace App\Core;

final class Csrf
{
    public static function configure(private string $appKey): void
    {
        // App key di-inject via dependency container.
    }

    public function __construct(
        private string $appKey,
    ) {
        if ($appKey === '' || strlen($appKey) < 16) {
            throw new \RuntimeException('APP_KEY must be set and at least 16 bytes long for CSRF signing');
        }
    }

    public function token(): string
    {
        Session::start();

        return hash_hmac('sha256', (string) session_id(), $this->appKey);
    }

    /** Hidden input field ready to drop into a form (already escaped). */
    public function field(): string
    {
        $token = $this->token();

        return '<input type="hidden" name="_csrf" value="'
            . htmlspecialchars($token, ENT_QUOTES, 'UTF-8') . '">';
    }

    public function verify(?string $submitted): bool
    {
        if ($submitted === null || $submitted === '') {
            return false;
        }

        return hash_equals($this->token(), $submitted);
    }
}
