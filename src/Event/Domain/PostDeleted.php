<?php

declare(strict_types=1);

/**
 * PostDeleted — terbit ketika post dihapus (soft atau hard).
 *
 * @package App\Event\Domain
 */

namespace App\Event\Domain;

use App\Event\Event;

final class PostDeleted extends Event
{
    public function __construct(
        public readonly int $postId,
        public readonly string $slug,
        public readonly int $deleterId,
        public readonly bool $soft,
        ?\DateTimeImmutable $occurredAt = null,
    ) {
        parent::__construct($occurredAt);
    }
}
