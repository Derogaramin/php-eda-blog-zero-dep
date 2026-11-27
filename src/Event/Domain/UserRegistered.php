<?php

declare(strict_types=1);

/**
 * UserRegistered — terbit ketika pengguna baru dibuat.
 *
 * @package App\Event\Domain
 */

namespace App\Event\Domain;

use App\Event\Event;

final class UserRegistered extends Event
{
    public function __construct(
        public readonly int $userId,
        public readonly string $email,
        public readonly string $name,
        public readonly string $role,
        ?\DateTimeImmutable $occurredAt = null,
    ) {
        parent::__construct($occurredAt);
    }
}
