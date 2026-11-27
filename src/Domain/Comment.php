<?php

declare(strict_types=1);

/**
 * Comment domain model.
 *
 * @package App\Domain
 */

namespace App\Domain;

final class Comment
{
    public function __construct(
        public ?int $id,
        public int $postId,
        public ?int $authorId,        // null for anonymous
        public string $authorName,
        public string $body,
        public string $ip,
        public string $status,        // 'approved' | 'pending' | 'spam'
        public string $createdAt,
    ) {
    }

    public function isApproved(): bool
    {
        return $this->status === 'approved';
    }

    public static function fromRow(array $row): self
    {
        return new self(
            id:          isset($row['id']) ? (int) $row['id'] : null,
            postId:      (int) ($row['post_id'] ?? 0),
            authorId:    isset($row['author_id']) ? (int) $row['author_id'] : null,
            authorName:  (string) ($row['author_name'] ?? ''),
            body:        (string) ($row['body'] ?? ''),
            ip:          (string) ($row['ip'] ?? ''),
            status:      (string) ($row['status'] ?? 'pending'),
            createdAt:   (string) ($row['created_at'] ?? ''),
        );
    }
}
