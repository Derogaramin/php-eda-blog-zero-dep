<?php

declare(strict_types=1);

/**
 * Post domain model — entity with primitive fields only.
 *
 * Invariants:
 *   - id is null until persisted
 *   - slug is unique and lowercase ASCII-safe
 *   - status is one of: draft | published
 *   - published_at is null for drafts
 *
 * @package App\Domain
 */

namespace App\Domain;

final class Post
{
    public function __construct(
        public ?int $id,
        public string $slug,
        public string $title,
        public string $excerpt,
        public string $bodyMarkdown,
        public int $authorId,
        public string $status,         // 'draft' | 'published'
        public ?string $publishedAt,
        public string $createdAt,
        public string $updatedAt,
        public ?string $authorName = null,
        public int $commentCount = 0,
        public int $viewCount = 0,
    ) {
    }

    public function isPublished(): bool
    {
        return $this->status === 'published';
    }

    public function isDraft(): bool
    {
        return $this->status === 'draft';
    }

    public static function fromRow(array $row): self
    {
        return new self(
            id:            isset($row['id']) ? (int) $row['id'] : null,
            slug:          (string) ($row['slug'] ?? ''),
            title:         (string) ($row['title'] ?? ''),
            excerpt:       (string) ($row['excerpt'] ?? ''),
            bodyMarkdown:  (string) ($row['body_markdown'] ?? ''),
            authorId:      (int) ($row['author_id'] ?? 0),
            status:        (string) ($row['status'] ?? 'draft'),
            publishedAt:   $row['published_at'] ?? null,
            createdAt:     (string) ($row['created_at'] ?? ''),
            updatedAt:     (string) ($row['updated_at'] ?? ''),
            authorName:    $row['author_name'] ?? null,
            commentCount:  (int) ($row['comment_count'] ?? 0),
            viewCount:     (int) ($row['view_count'] ?? 0),
        );
    }
}
