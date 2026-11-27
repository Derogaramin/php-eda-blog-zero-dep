<?php

declare(strict_types=1);

/**
 * User repository — encapsulates SQLite access for users.
 *
 * Always uses prepared statements. No string concatenation in SQL.
 *
 * @package App\Repository
 * @security-level data
 */

namespace App\Repository;

use App\Core\Database;
use App\Domain\User;

final class UserRepository
{
    public function __construct(
        private Database $db,
    ) {
    }

    public function create(string $name, string $email, string $passwordHash, string $role = 'reader'): int
    {
        $this->db->execute(
            'INSERT INTO users (name, email, password_hash, role, created_at) '
            . 'VALUES (:name, :email, :ph, :role, :at)',
            [
                'name'  => $name,
                'email' => $email,
                'ph'    => $passwordHash,
                'role'  => $role,
                'at'    => date('c'),
            ]
        );

        return $this->db->lastInsertId();
    }

    public function findById(int $id): ?User
    {
        $row = $this->db->fetchOne(
            'SELECT * FROM users WHERE id = :id',
            ['id' => $id]
        );
        return $row === null ? null : User::fromRow($row);
    }

    public function findByEmail(string $email): ?User
    {
        $row = $this->db->fetchOne(
            'SELECT * FROM users WHERE email = :email LIMIT 1',
            ['email' => $email]
        );
        return $row === null ? null : User::fromRow($row);
    }

    public function emailExists(string $email): bool
    {
        $count = (int) $this->db->fetchScalar(
            'SELECT COUNT(*) FROM users WHERE email = :email',
            ['email' => $email]
        );
        return $count > 0;
    }

    public function updateLastLogin(int $id): void
    {
        $this->db->execute(
            'UPDATE users SET last_login_at = :at WHERE id = :id',
            ['at' => date('c'), 'id' => $id]
        );
    }

    /** @return array<int, User> */
    public function all(int $limit = 100): array
    {
        $rows = $this->db->query(
            'SELECT * FROM users ORDER BY id ASC LIMIT :limit',
            ['limit' => $limit]
        );
        return array_map(static fn (array $r): User => User::fromRow($r), $rows);
    }

    public function count(): int
    {
        return (int) $this->db->fetchScalar('SELECT COUNT(*) FROM users');
    }
}
