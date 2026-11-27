<?php

declare(strict_types=1);

/**
 * CommentPosted — terbit ketika komentar baru ditambahkan ke post.
 *
 * @package App\Event\Domain
 */

namespace App\Event\Domain;

use App\Event\Event;

final class CommentPosted extends Event
{
    public function __construct(
        public readonly int $commentId,
        public readonly int $postId,
        public readonly string $postSlug,
        public readonly ?int $authorId,
        public readonly string $authorName,
        public readonly string $ip,
        ?\DateTimeImmutable $occurredAt = null,
    ) {
        parent::__construct($occurredAt);
    }
}
