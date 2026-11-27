<?php

declare(strict_types=1);

/**
 * UserLoggedOut — terbit ketika pengguna logout.
 *
 * @package App\Event\Domain
 */

namespace App\Event\Domain;

use App\Event\Event;

final class UserLoggedOut extends Event
{
    public function __construct(
        public readonly int $userId,
        public readonly string $email,
        ?\DateTimeImmutable $occurredAt = null,
    ) {
        parent::__construct($occurredAt);
    }
}
