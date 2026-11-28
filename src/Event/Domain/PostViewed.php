<?php

declare(strict_types=1);

/**
 * PostViewed — emitted when a published post is rendered.
 *
 * Carries the post id and the viewer IP (for de-duplication /
 * analytics). The PostViewHandler records a row in post_views.
 *
 * @package App\Event\Domain
 */

namespace App\Event\Domain;

use App\Event\Event;

final class PostViewed extends Event
{
    public function __construct(
        public readonly int $postId,
        public readonly string $slug,
        public readonly string $ip,
        public readonly ?int $viewerUserId,
        public readonly string $userAgent,
        ?\DateTimeImmutable $occurredAt = null,
    ) {
        parent::__construct($occurredAt);
    }
}
