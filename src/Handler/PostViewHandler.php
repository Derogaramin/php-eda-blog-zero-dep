<?php

declare(strict_types=1);

/**
 * PostViewHandler — records a post view to the post_views table.
 *
 * Subscribed to PostViewed. De-duplicates views per IP within a 5-minute
 * window (so refreshing a page doesn't inflate the count).
 *
 * @package App\Handler
 */

namespace App\Handler;

use App\Core\Database;
use App\Event\Domain\PostViewed;
use App\Event\Event;
use App\Event\EventHandler;

final class PostViewHandler implements EventHandler
{
    /** Deduplication window in seconds. */
    private const DEDUP_WINDOW = 300; // 5 minutes

    public function __construct(
        private Database $db,
    ) {
    }

    public function handle(Event $event): void
    {
        if (!($event instanceof PostViewed)) {
            return;
        }
        $this->ensureSchema();
        // De-duplicate: skip if the same IP viewed this post in last 5 min.
        $cutoff = date('c', time() - self::DEDUP_WINDOW);
        $recent = (int) $this->db->fetchScalar(
            'SELECT COUNT(*) FROM post_views WHERE post_id = :pid AND ip = :ip AND viewed_at > :cutoff',
            ['pid' => $event->postId, 'ip' => $event->ip, 'cutoff' => $cutoff]
        );
        if ($recent > 0) {
            return;
        }
        $this->db->execute(
            'INSERT INTO post_views (post_id, ip, user_agent, viewed_at) '
            . 'VALUES (:pid, :ip, :ua, :at)',
            [
                'pid' => $event->postId,
                'ip'  => $event->ip,
                'ua'  => mb_substr($event->userAgent, 0, 255),
                'at'  => $event->occurredAt->format('c'),
            ]
        );
    }

    public function ensureSchema(): void
    {
        $this->db->execute(
            'CREATE TABLE IF NOT EXISTS post_views ('
            . 'id INTEGER PRIMARY KEY AUTOINCREMENT, '
            . 'post_id INTEGER NOT NULL, '
            . 'ip TEXT NOT NULL, '
            . 'user_agent TEXT, '
            . 'viewed_at TEXT NOT NULL, '
            . 'FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE CASCADE)'
        );
        $this->db->execute('CREATE INDEX IF NOT EXISTS idx_views_post ON post_views(post_id)');
        $this->db->execute('CREATE INDEX IF NOT EXISTS idx_views_time ON post_views(viewed_at)');
    }
}
