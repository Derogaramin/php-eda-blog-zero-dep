<?php

declare(strict_types=1);

/**
 * UserLoggedIn — terbit ketika pengguna berhasil login.
 *
 * @package App\Event\Domain
 */

namespace App\Event\Domain;

use App\Event\Event;

final class UserLoggedIn extends Event
{
    public function __construct(
        public readonly int $userId,
        public readonly string $email,
        public readonly string $ip,
        public readonly string $userAgent,
        ?\DateTimeImmutable $occurredAt = null,
    ) {
        parent::__construct($occurredAt);
    }
}
