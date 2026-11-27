<?php

declare(strict_types=1);

/**
 * RateLimitHandler — record IP/comment activity for rate limiting.
 *
 * The CommentRepository already does a countByIpRecently() check at
 * write-time, so this handler is a secondary audit record: it logs the
 * IP to a `rate_limited_actions` table so admins can spot abuse patterns
 * over time.
 *
 * @package App\Handler
 */

namespace App\Handler;

use App\Core\Database;
use App\Event\Domain\CommentPosted;
use App\Event\Event;
use App\Event\EventHandler;

final class RateLimitHandler implements EventHandler
{
    public function __construct(
        private Database $db,
    ) {
    }

    public function handle(Event $event): void
    {
        if (!$event instanceof CommentPosted) {
            return;
        }
        $this->ensureSchema();
        $this->db->execute(
            'INSERT INTO comment_activity (comment_id, post_id, ip, occurred_at) '
            . 'VALUES (:cid, :pid, :ip, :at)',
            [
                'cid' => $event->commentId,
                'pid' => $event->postId,
                'ip'  => $event->ip,
                'at'  => $event->occurredAt->format('c'),
            ]
        );
    }

    public function ensureSchema(): void
    {
        $this->db->execute(
            'CREATE TABLE IF NOT EXISTS comment_activity ('
            . 'id INTEGER PRIMARY KEY AUTOINCREMENT, '
            . 'comment_id INTEGER NOT NULL, '
            . 'post_id INTEGER NOT NULL, '
            . 'ip TEXT NOT NULL, '
            . 'occurred_at TEXT NOT NULL)'
        );
    }

    /** @return array<int, array{ip: string, count: int}> */
    public function topIps(int $limit = 10): array
    {
        $rows = $this->db->query(
            'SELECT ip, COUNT(*) AS count FROM comment_activity '
            . 'GROUP BY ip ORDER BY count DESC LIMIT :limit',
            ['limit' => $limit]
        );
        return array_map(static fn (array $r): array => [
            'ip'    => (string) $r['ip'],
            'count' => (int) $r['count'],
        ], $rows);
    }
}
