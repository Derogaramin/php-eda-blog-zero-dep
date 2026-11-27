<?php

declare(strict_types=1);

/**
 * PostCreated — terbit ketika post baru dibuat.
 *
 * @package App\Event\Domain
 */

namespace App\Event\Domain;

use App\Event\Event;

final class PostCreated extends Event
{
    public function __construct(
        public readonly int $postId,
        public readonly string $slug,
        public readonly string $title,
        public readonly int $authorId,
        public readonly string $status,
        ?\DateTimeImmutable $occurredAt = null,
    ) {
        parent::__construct($occurredAt);
    }
}
