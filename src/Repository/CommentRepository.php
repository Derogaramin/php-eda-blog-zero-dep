<?php

declare(strict_types=1);

/**
 * Comment repository.
 *
 * @package App\Repository
 * @security-level data
 */

namespace App\Repository;

use App\Core\Database;
use App\Domain\Comment;

final class CommentRepository
{
    public function __construct(
        private Database $db,
    ) {
    }

    public function create(
        int $postId,
        ?int $authorId,
        string $authorName,
        string $body,
        string $ip,
        string $status = 'approved',
    ): int {
        $this->db->execute(
            'INSERT INTO comments (post_id, author_id, author_name, body, ip, status, created_at) '
            . 'VALUES (:pid, :aid, :aname, :body, :ip, :status, :at)',
            [
                'pid'    => $postId,
                'aid'    => $authorId,
                'aname'  => $authorName,
                'body'   => $body,
                'ip'     => $ip,
                'status' => $status,
                'at'     => date('c'),
            ]
        );
        return $this->db->lastInsertId();
    }

    /** @return array<int, Comment> approved comments for a post, oldest first */
    public function approvedForPost(int $postId): array
    {
        $rows = $this->db->query(
            'SELECT * FROM comments WHERE post_id = :pid AND status = :approved '
            . 'ORDER BY created_at ASC',
            ['pid' => $postId, 'approved' => 'approved']
        );
        return array_map(static fn (array $r): Comment => Comment::fromRow($r), $rows);
    }

    /** @return array<int, Comment> all comments — for admin moderation */
    public function recent(int $limit = 50): array
    {
        $rows = $this->db->query(
            'SELECT * FROM comments ORDER BY created_at DESC LIMIT :limit',
            ['limit' => $limit]
        );
        return array_map(static fn (array $r): Comment => Comment::fromRow($r), $rows);
    }

    public function setStatus(int $id, string $status): void
    {
        $this->db->execute(
            'UPDATE comments SET status = :status WHERE id = :id',
            ['status' => $status, 'id' => $id]
        );
    }

    public function delete(int $id): void
    {
        $this->db->execute(
            'DELETE FROM comments WHERE id = :id',
            ['id' => $id]
        );
    }

    /** Rate-limit check: count comments by IP in last N seconds. */
    public function countByIpRecently(string $ip, int $secondsWindow): int
    {
        $cutoff = date('c', time() - $secondsWindow);
        return (int) $this->db->fetchScalar(
            'SELECT COUNT(*) FROM comments WHERE ip = :ip AND created_at > :cutoff',
            ['ip' => $ip, 'cutoff' => $cutoff]
        );
    }

    public function countPending(): int
    {
        return (int) $this->db->fetchScalar(
            'SELECT COUNT(*) FROM comments WHERE status = :pending',
            ['pending' => 'pending']
        );
    }

    public function countTotal(): int
    {
        return (int) $this->db->fetchScalar('SELECT COUNT(*) FROM comments');
    }
}
