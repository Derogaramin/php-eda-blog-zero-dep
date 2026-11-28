<?php

declare(strict_types=1);

/**
 * Tag domain model.
 *
 * @package App\Domain
 */

namespace App\Domain;

final class Tag
{
    public function __construct(
        public ?int $id,
        public string $slug,
        public string $name,
        public string $createdAt,
        public int $postCount = 0,
    ) {
    }

    public static function fromRow(array $row): self
    {
        return new self(
            id:        isset($row['id']) ? (int) $row['id'] : null,
            slug:      (string) ($row['slug'] ?? ''),
            name:      (string) ($row['name'] ?? ''),
            createdAt: (string) ($row['created_at'] ?? ''),
            postCount: (int) ($row['post_count'] ?? 0),
        );
    }
}
