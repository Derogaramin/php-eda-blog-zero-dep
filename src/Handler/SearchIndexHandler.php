<?php

declare(strict_types=1);

/**
 * SearchIndexHandler — maintains a simple in-database full-text index for posts.
 *
 * SQLite has FTS5 (available via static-php build) which is significantly
 * better than LIKE-based search. This handler keeps an FTS5 virtual table
 * `posts_fts` in sync with the `posts` table whenever a PostCreated /
 * PostUpdated / PostPublished / PostDeleted event fires.
 *
 * The PostRepository::searchPublished() method may either use this FTS
 * table or fall back to LIKE; both work.
 *
 * @package App\Handler
 */

namespace App\Handler;

use App\Core\Database;
use App\Event\Domain\PostCreated;
use App\Event\Domain\PostDeleted;
use App\Event\Domain\PostPublished;
use App\Event\Domain\PostUpdated;
use App\Event\Event;
use App\Event\EventHandler;
use App\Repository\PostRepository;

final class SearchIndexHandler implements EventHandler
{
    public function __construct(
        private Database $db,
        private PostRepository $posts,
    ) {
    }

    public function handle(Event $event): void
    {
        if ($event instanceof PostCreated || $event instanceof PostPublished) {
            $post = $this->posts->findById($event->postId);
            if ($post !== null) {
                $this->upsert($post->id, $post->title, $post->excerpt, $post->bodyMarkdown);
            }
            return;
        }
        if ($event instanceof PostUpdated) {
            $post = $this->posts->findById($event->postId);
            if ($post !== null) {
                $this->upsert($post->id, $post->title, $post->excerpt, $post->bodyMarkdown);
            } else {
                $this->remove($event->postId);
            }
            return;
        }
        if ($event instanceof PostDeleted) {
            $this->remove($event->postId);
            return;
        }
    }

    public function ensureSchema(): void
    {
        // FTS5 is in the static-php build; create idempotently.
        $driver = $this->db->raw()->version();
        try {
            $this->db->execute(
                'CREATE VIRTUAL TABLE IF NOT EXISTS posts_fts USING fts5('
                . 'post_id UNINDEXED, title, excerpt, body, tokenize = \'unicode61\')'
            );
        } catch (\Throwable) {
            // FTS5 not available — fall back to no-op; LIKE search still works.
        }
    }

    private function upsert(int $postId, string $title, string $excerpt, string $body): void
    {
        $this->db->transaction(function (Database $db) use ($postId, $title, $excerpt, $body): void {
            $db->execute('DELETE FROM posts_fts WHERE post_id = :id', ['id' => $postId]);
            $db->execute(
                'INSERT INTO posts_fts (post_id, title, excerpt, body) '
                . 'VALUES (:id, :t, :e, :b)',
                ['id' => $postId, 't' => $title, 'e' => $excerpt, 'b' => $body]
            );
        });
    }

    private function remove(int $postId): void
    {
        $this->db->execute('DELETE FROM posts_fts WHERE post_id = :id', ['id' => $postId]);
    }
}
