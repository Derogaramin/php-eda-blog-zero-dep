<?php

declare(strict_types=1);

/**
 * TagsSynced — emitted when a post's tag set changes.
 *
 * Carries the post id and the new tag slug list so handlers can
 * refresh tag-based caches or sitemaps.
 *
 * @package App\Event\Domain
 */

namespace App\Event\Domain;

use App\Event\Event;

final class TagsSynced extends Event
{
    /**
     * @param array<int, string> $tagSlugs
     */
    public function __construct(
        public readonly int $postId,
        public readonly string $postSlug,
        public readonly array $tagSlugs,
        ?\DateTimeImmutable $occurredAt = null,
    ) {
        parent::__construct($occurredAt);
    }
}
