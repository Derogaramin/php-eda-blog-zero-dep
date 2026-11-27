<?php

declare(strict_types=1);

/**
 * PostUpdated — terbit ketika post existing diperbarui.
 *
 * @package App\Event\Domain
 */

namespace App\Event\Domain;

use App\Event\Event;

final class PostUpdated extends Event
{
    public function __construct(
        public readonly int $postId,
        public readonly string $slug,
        public readonly string $title,
        public readonly int $editorId,
        public readonly string $status,
        ?\DateTimeImmutable $occurredAt = null,
    ) {
        parent::__construct($occurredAt);
    }
}
