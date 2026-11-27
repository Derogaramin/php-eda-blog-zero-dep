<?php

declare(strict_types=1);

/**
 * User domain model.
 *
 * @package App\Domain
 */

namespace App\Domain;

final class User
{
    public function __construct(
        public ?int $id,
        public string $name,
        public string $email,
        public string $passwordHash,
        public string $role,          // 'admin' | 'author' | 'reader'
        public string $createdAt,
        public ?string $lastLoginAt = null,
    ) {
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isAuthor(): bool
    {
        return $this->role === 'author' || $this->role === 'admin';
    }

    public static function fromRow(array $row): self
    {
        return new self(
            id:            isset($row['id']) ? (int) $row['id'] : null,
            name:          (string) ($row['name'] ?? ''),
            email:         (string) ($row['email'] ?? ''),
            passwordHash:  (string) ($row['password_hash'] ?? ''),
            role:          (string) ($row['role'] ?? 'reader'),
            createdAt:     (string) ($row['created_at'] ?? ''),
            lastLoginAt:   $row['last_login_at'] ?? null,
        );
    }
}
