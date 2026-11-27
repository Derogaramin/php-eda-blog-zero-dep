<?php

declare(strict_types=1);

/**
 * PostPublished — terbit ketika post berubah status menjadi published.
 *
 * @package App\Event\Domain
 */

namespace App\Event\Domain;

use App\Event\Event;

final class PostPublished extends Event
{
    public function __construct(
        public readonly int $postId,
        public readonly string $slug,
        public readonly string $title,
        public readonly int $authorId,
        ?\DateTimeImmutable $occurredAt = null,
    ) {
        parent::__construct($occurredAt);
    }
}
