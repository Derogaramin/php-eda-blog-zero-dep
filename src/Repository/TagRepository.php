<?php

declare(strict_types=1);

/**
 * Tag repository — CRUD + relation management for tags and post_tags.
 *
 * @package App\Repository
 * @security-level data
 */

namespace App\Repository;

use App\Core\Database;
use App\Domain\Tag;
use App\Support\Slugify;

final class TagRepository
{
    public function __construct(
        private Database $db,
        private ?Slugify $slugifier = null,
    ) {
    }

    /** Find-or-create a tag by name; returns its id. */
    public function findOrCreate(string $name, string $slug): int
    {
        $existing = $this->db->fetchOne(
            'SELECT * FROM tags WHERE slug = :slug',
            ['slug' => $slug]
        );
        if ($existing !== null) {
            return (int) $existing['id'];
        }
        $this->db->execute(
            'INSERT INTO tags (slug, name, created_at) VALUES (:slug, :name, :at)',
            ['slug' => $slug, 'name' => $name, 'at' => date('c')]
        );
        return $this->db->lastInsertId();
    }

    public function findBySlug(string $slug): ?Tag
    {
        $row = $this->db->fetchOne(
            'SELECT t.*, '
            . '(SELECT COUNT(*) FROM post_tags pt WHERE pt.tag_id = t.id) AS post_count '
            . 'FROM tags t WHERE t.slug = :slug',
            ['slug' => $slug]
        );
        return $row === null ? null : Tag::fromRow($row);
    }

    /** @return array<int, Tag> all tags with post counts */
    public function all(): array
    {
        $rows = $this->db->query(
            'SELECT t.*, '
            . '(SELECT COUNT(*) FROM post_tags pt JOIN posts p ON p.id = pt.post_id WHERE pt.tag_id = t.id AND p.status = \'published\') AS post_count '
            . 'FROM tags t ORDER BY t.name ASC'
        );
        return array_map(static fn (array $r): Tag => Tag::fromRow($r), $rows);
    }

    /** @return array<int, Tag> tags attached to a post */
    public function forPost(int $postId): array
    {
        $rows = $this->db->query(
            'SELECT t.* FROM tags t '
            . 'JOIN post_tags pt ON pt.tag_id = t.id '
            . 'WHERE pt.post_id = :pid ORDER BY t.name ASC',
            ['pid' => $postId]
        );
        return array_map(static fn (array $r): Tag => Tag::fromRow($r), $rows);
    }

    /** Replace all tags for a post. Idempotent. */
    public function syncForPost(int $postId, array $tagNames): void
    {
        $this->db->transaction(function (Database $db) use ($postId, $tagNames): void {
            $db->execute('DELETE FROM post_tags WHERE post_id = :pid', ['pid' => $postId]);
            foreach ($tagNames as $raw) {
                $name = trim((string) $raw);
                if ($name === '') {
                    continue;
                }
                $slug = $this->slugifier !== null
                    ? $this->slugifier->make($name)
                    : self::fallbackSlugify($name);
                $tagId = $this->findOrCreate($name, $slug);
                $db->execute(
                    'INSERT OR IGNORE INTO post_tags (post_id, tag_id) VALUES (:pid, :tid)',
                    ['pid' => $postId, 'tid' => $tagId]
                );
            }
        });
    }

    /** @return array<int, Tag> popular tags (by post count) */
    public function popular(int $limit = 12): array
    {
        $rows = $this->db->query(
            'SELECT t.*, '
            . '(SELECT COUNT(*) FROM post_tags pt JOIN posts p ON p.id = pt.post_id WHERE pt.tag_id = t.id AND p.status = \'published\') AS post_count '
            . 'FROM tags t '
            . 'ORDER BY post_count DESC, t.name ASC LIMIT :limit',
            ['limit' => $limit]
        );
        return array_map(static fn (array $r): Tag => Tag::fromRow($r), $rows);
    }

    /** @return array<int, Post> posts tagged with this slug */
    public function postsForTag(string $slug, int $limit = 50): array
    {
        // PostRepository::fromRow-style return: joined rows
        // We return raw rows; the caller (controller) can use App\Domain\Post::fromRow
        return $this->db->query(
            'SELECT p.*, u.name AS author_name '
            . 'FROM posts p '
            . 'JOIN post_tags pt ON pt.post_id = p.id '
            . 'JOIN tags t ON t.id = pt.tag_id '
            . 'LEFT JOIN users u ON u.id = p.author_id '
            . 'WHERE t.slug = :slug AND p.status = :published '
            . 'ORDER BY p.published_at DESC LIMIT :limit',
            ['slug' => $slug, 'published' => 'published', 'limit' => $limit]
        );
    }

    public function count(): int
    {
        return (int) $this->db->fetchScalar('SELECT COUNT(*) FROM tags');
    }

    private static function fallbackSlugify(string $name): string
    {
        // Persian digit + letter transliteration (small subset) — used only
        // when no Slugify instance was injected.
        $map = [
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
            '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
            'ا' => 'a', 'ب' => 'b', 'پ' => 'p', 'ت' => 't', 'ث' => 's',
            'ج' => 'j', 'چ' => 'ch', 'ح' => 'h', 'خ' => 'kh', 'د' => 'd',
            'ر' => 'r', 'ز' => 'z', 'ژ' => 'zh', 'س' => 's', 'ش' => 'sh',
            'ص' => 's', 'ط' => 't', 'ع' => 'a', 'غ' => 'gh', 'ف' => 'f',
            'ق' => 'q', 'ک' => 'k', 'گ' => 'g', 'ل' => 'l', 'م' => 'm',
            'ن' => 'n', 'و' => 'v', 'ه' => 'h', 'ی' => 'y', 'ئ' => 'y',
        ];
        $name = strtr($name, $map);
        if (function_exists('transliterator_transliterate')) {
            $name = transliterator_transliterate('Any-Latin; Latin-ASCII; Lower()', $name);
        } else {
            $name = strtolower($name);
        }
        $name = preg_replace('/[^a-z0-9]+/', '-', (string) $name) ?? '';
        $name = trim($name, '-');
        $name = preg_replace('/-+/', '-', $name) ?? $name;
        return $name === '' ? 'tag' : substr($name, 0, 60);
    }
}
