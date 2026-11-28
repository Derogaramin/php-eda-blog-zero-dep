<?php

declare(strict_types=1);

/**
 * Post repository — encapsulates SQLite access for blog posts.
 *
 * @package App\Repository
 * @security-level data
 */

namespace App\Repository;

use App\Core\Database;
use App\Domain\Post;

final class PostRepository
{
    public function __construct(
        private Database $db,
    ) {
    }

    public function create(
        string $slug,
        string $title,
        string $excerpt,
        string $bodyMarkdown,
        int $authorId,
        string $status,
        ?string $publishedAt = null,
    ): int {
        $now = date('c');
        $this->db->execute(
            'INSERT INTO posts (slug, title, excerpt, body_markdown, author_id, status, '
            . 'published_at, created_at, updated_at) '
            . 'VALUES (:slug, :title, :excerpt, :body, :author, :status, :pub, :created, :updated)',
            [
                'slug'    => $slug,
                'title'   => $title,
                'excerpt' => $excerpt,
                'body'    => $bodyMarkdown,
                'author'  => $authorId,
                'status'  => $status,
                'pub'     => $status === 'published' ? ($publishedAt ?? $now) : null,
                'created' => $now,
                'updated' => $now,
            ]
        );

        return $this->db->lastInsertId();
    }

    public function update(
        int $id,
        string $slug,
        string $title,
        string $excerpt,
        string $bodyMarkdown,
        string $status,
        ?string $publishedAt = null,
    ): void {
        $now = date('c');
        $this->db->execute(
            'UPDATE posts SET slug = :slug, title = :title, excerpt = :excerpt, '
            . 'body_markdown = :body, status = :status, published_at = :pub, '
            . 'updated_at = :updated WHERE id = :id',
            [
                'id'      => $id,
                'slug'    => $slug,
                'title'   => $title,
                'excerpt' => $excerpt,
                'body'    => $bodyMarkdown,
                'status'  => $status,
                'pub'     => $status === 'published' ? ($publishedAt ?? $now) : null,
                'updated' => $now,
            ]
        );
    }

    public function softDelete(int $id): void
    {
        $this->db->execute(
            'UPDATE posts SET status = :status, deleted_at = :at WHERE id = :id',
            ['status' => 'deleted', 'at' => date('c'), 'id' => $id]
        );
    }

    public function findById(int $id): ?Post
    {
        $row = $this->db->fetchOne(
            'SELECT p.*, u.name AS author_name, '
            . '(SELECT COUNT(*) FROM comments c WHERE c.post_id = p.id AND c.status = :approved) AS comment_count '
            . 'FROM posts p LEFT JOIN users u ON u.id = p.author_id '
            . 'WHERE p.id = :id',
            ['approved' => 'approved', 'id' => $id]
        );
        return $row === null ? null : Post::fromRow($row);
    }

    public function findBySlug(string $slug): ?Post
    {
        $row = $this->db->fetchOne(
            'SELECT p.*, u.name AS author_name, '
            . '(SELECT COUNT(*) FROM comments c WHERE c.post_id = p.id AND c.status = :approved) AS comment_count '
            . 'FROM posts p LEFT JOIN users u ON u.id = p.author_id '
            . 'WHERE p.slug = :slug AND p.status != :deleted',
            ['approved' => 'approved', 'slug' => $slug, 'deleted' => 'deleted']
        );
        return $row === null ? null : Post::fromRow($row);
    }

    public function slugExists(string $slug, ?int $excludeId = null): bool
    {
        $sql = 'SELECT COUNT(*) FROM posts WHERE slug = :slug';
        $params = ['slug' => $slug];
        if ($excludeId !== null) {
            $sql .= ' AND id != :id';
            $params['id'] = $excludeId;
        }
        return (int) $this->db->fetchScalar($sql, $params) > 0;
    }

    /** @return array<int, Post> published posts, newest first */
    public function published(int $page = 1, int $perPage = 6): array
    {
        $offset = max(0, ($page - 1) * $perPage);
        $rows = $this->db->query(
            'SELECT p.*, u.name AS author_name, '
            . '(SELECT COUNT(*) FROM comments c WHERE c.post_id = p.id AND c.status = :approved) AS comment_count '
            . 'FROM posts p LEFT JOIN users u ON u.id = p.author_id '
            . 'WHERE p.status = :published '
            . 'ORDER BY p.published_at DESC LIMIT :limit OFFSET :offset',
            [
                'approved'  => 'approved',
                'published' => 'published',
                'limit'     => $perPage,
                'offset'    => $offset,
            ]
        );
        return array_map(static fn (array $r): Post => Post::fromRow($r), $rows);
    }

    public function countPublished(): int
    {
        return (int) $this->db->fetchScalar(
            'SELECT COUNT(*) FROM posts WHERE status = :published',
            ['published' => 'published']
        );
    }

    /** @return array<int, Post> all (including drafts), newest first — for admin */
    public function all(int $limit = 100): array
    {
        $rows = $this->db->query(
            'SELECT p.*, u.name AS author_name, '
            . '(SELECT COUNT(*) FROM comments c WHERE c.post_id = p.id AND c.status = :approved) AS comment_count '
            . 'FROM posts p LEFT JOIN users u ON u.id = p.author_id '
            . 'WHERE p.status != :deleted '
            . 'ORDER BY p.updated_at DESC LIMIT :limit',
            ['approved' => 'approved', 'deleted' => 'deleted', 'limit' => $limit]
        );
        return array_map(static fn (array $r): Post => Post::fromRow($r), $rows);
    }

    /** @return array<int, Post> recent published — for RSS feed */
    public function recentPublished(int $limit = 20): array
    {
        $rows = $this->db->query(
            'SELECT p.*, u.name AS author_name '
            . 'FROM posts p LEFT JOIN users u ON u.id = p.author_id '
            . 'WHERE p.status = :published '
            . 'ORDER BY p.published_at DESC LIMIT :limit',
            ['published' => 'published', 'limit' => $limit]
        );
        return array_map(static fn (array $r): Post => Post::fromRow($r), $rows);
    }

    /** Search published posts (LIKE-based, simple). */
    public function searchPublished(string $query, int $limit = 10): array
    {
        $rows = $this->db->query(
            'SELECT p.*, u.name AS author_name '
            . 'FROM posts p LEFT JOIN users u ON u.id = p.author_id '
            . 'WHERE p.status = :published '
            . 'AND (p.title LIKE :q1 OR p.excerpt LIKE :q2 OR p.body_markdown LIKE :q3) '
            . 'ORDER BY p.published_at DESC LIMIT :limit',
            [
                'published' => 'published',
                'q1'        => "%{$query}%",
                'q2'        => "%{$query}%",
                'q3'        => "%{$query}%",
                'limit'     => $limit,
            ]
        );
        return array_map(static fn (array $r): Post => Post::fromRow($r), $rows);
    }

    /** For sitemap: only published posts. */
    public function publishedSlugs(): array
    {
        $rows = $this->db->query(
            'SELECT slug, published_at, updated_at FROM posts WHERE status = :published ORDER BY published_at DESC',
            ['published' => 'published']
        );
        return array_map(static fn (array $r): array => [
            'slug'        => (string) $r['slug'],
            'publishedAt' => (string) $r['published_at'],
            'updatedAt'   => (string) $r['updated_at'],
        ], $rows);
    }

    /**
     * Related posts — posts that share tags with the given post,
     * or by the same author if no shared tags. Excludes the post itself.
     *
     * @return array<int, Post>
     */
    public function relatedTo(int $postId, int $limit = 3): array
    {
        // Strategy: tag-based similarity, then same-author fallback.
        $rows = $this->db->query(
            'SELECT p.*, u.name AS author_name, '
            . '(SELECT COUNT(*) FROM comments c WHERE c.post_id = p.id AND c.status = \'approved\') AS comment_count '
            . 'FROM posts p '
            . 'LEFT JOIN users u ON u.id = p.author_id '
            . 'JOIN post_tags pt ON pt.post_id = p.id '
            . 'WHERE p.status = \'published\' '
            . 'AND p.id != :pid '
            . 'AND pt.tag_id IN (SELECT tag_id FROM post_tags WHERE post_id = :pid2) '
            . 'GROUP BY p.id '
            . 'ORDER BY COUNT(pt.tag_id) DESC, p.published_at DESC '
            . 'LIMIT :limit',
            ['pid' => $postId, 'pid2' => $postId, 'limit' => $limit]
        );
        if (count($rows) < $limit) {
            // Fall back to same-author posts.
            $existing = array_map(static fn (array $r): int => (int) $r['id'], $rows);
            $excluded = array_merge([$postId], $existing);
            $placeholders = implode(',', array_fill(0, count($excluded), '?'));
            $sql = 'SELECT p.*, u.name AS author_name, '
                 . '(SELECT COUNT(*) FROM comments c WHERE c.post_id = p.id AND c.status = \'approved\') AS comment_count '
                 . 'FROM posts p LEFT JOIN users u ON u.id = p.author_id '
                 . 'WHERE p.status = \'published\' '
                 . 'AND p.id NOT IN (' . $placeholders . ') '
                 . 'AND p.author_id = (SELECT author_id FROM posts WHERE id = ?) '
                 . 'ORDER BY p.published_at DESC LIMIT ?';
            $params = $excluded;
            $params[] = $postId;
            $params[] = $limit - count($rows);
            $extra = $this->db->query($sql, $params);
            $rows = array_merge($rows, $extra);
        }
        return array_map(static fn (array $r): Post => Post::fromRow($r), $rows);
    }

    /** Total views for a post. */
    public function viewsFor(int $postId): int
    {
        try {
            return (int) $this->db->fetchScalar(
                'SELECT COUNT(*) FROM post_views WHERE post_id = :pid',
                ['pid' => $postId]
            );
        } catch (\Throwable) {
            return 0;
        }
    }

    /**
     * Popular posts by view count (last N days, default all time).
     *
     * @return array<int, Post>
     */
    public function popularByViews(int $limit = 5, ?int $days = null): array
    {
        $since = $days !== null
            ? date('c', time() - $days * 86400)
            : '1970-01-01T00:00:00';
        try {
            $rows = $this->db->query(
                'SELECT p.*, u.name AS author_name, '
                . '(SELECT COUNT(*) FROM comments c WHERE c.post_id = p.id AND c.status = \'approved\') AS comment_count, '
                . 'COUNT(pv.id) AS view_count '
                . 'FROM posts p '
                . 'LEFT JOIN users u ON u.id = p.author_id '
                . 'LEFT JOIN post_views pv ON pv.post_id = p.id AND pv.viewed_at > :since '
                . 'WHERE p.status = \'published\' '
                . 'GROUP BY p.id '
                . 'ORDER BY view_count DESC, p.published_at DESC '
                . 'LIMIT :limit',
                ['since' => $since, 'limit' => $limit]
            );
        } catch (\Throwable) {
            // post_views table not yet created — fall back to recent
            return $this->recentPublished($limit);
        }
        return array_map(static fn (array $r): Post => Post::fromRow($r), $rows);
    }

    /** Daily view counts for the last N days (for charts). */
    public function viewsTimeSeries(int $days = 30): array
    {
        $since = date('Y-m-d', time() - ($days - 1) * 86400);
        try {
            $rows = $this->db->query(
                "SELECT substr(viewed_at, 1, 10) AS day, COUNT(*) AS count "
                . "FROM post_views WHERE viewed_at >= :since "
                . "GROUP BY day ORDER BY day ASC",
                ['since' => $since . 'T00:00:00']
            );
        } catch (\Throwable) {
            return [];
        }
        $out = [];
        foreach ($rows as $r) {
            $out[] = ['day' => (string) $r['day'], 'count' => (int) $r['count']];
        }
        return $out;
    }
}
