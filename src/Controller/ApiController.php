<?php

declare(strict_types=1);

/**
 * ApiController — JSON REST API for blog content.
 *
 * All responses are application/json with proper status codes.
 * Currently read-only (GET). Writes go through the HTML form flow
 * (which has CSRF protection); a future token-based API could add
 * POST endpoints.
 *
 * Endpoints:
 *   GET /api/posts                  List published posts (?page=1&per_page=6)
 *   GET /api/posts/{slug}           Single post by slug
 *   GET /api/posts/{slug}/comments  Approved comments for a post
 *   GET /api/tags                   All tags with post counts
 *   GET /api/tag/{slug}             Posts tagged with this slug
 *   GET /api/stats                  Aggregate counts
 *   GET /api/feed.opml              OPML subscription list (blogroll)
 *
 * @package App\Controller
 */

namespace App\Controller;

use App\Core\Config;
use App\Core\Database;
use App\Core\Response;
use App\Core\View;
use App\Repository\CommentRepository;
use App\Repository\PostRepository;
use App\Repository\TagRepository;
use App\Repository\UserRepository;
use App\Service\AuthService;

final class ApiController
{
    public function __construct(
        private PostRepository $posts,
        private CommentRepository $comments,
        private TagRepository $tags,
        private UserRepository $users,
        private Database $db,
        private Config $config,
    ) {
    }

    public function posts(array $ctx): Response
    {
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $perPage = min(50, max(1, (int) ($_GET['per_page'] ?? (int) $this->config->get('blog.posts_per_page', 6))));
        $items = $this->posts->published($page, $perPage);
        $total = $this->posts->countPublished();
        return $this->json([
            'data' => array_map(fn ($p): array => $this->serializePost($p), $items),
            'meta' => [
                'page'        => $page,
                'per_page'    => $perPage,
                'total'       => $total,
                'total_pages' => max(1, (int) ceil($total / $perPage)),
            ],
        ]);
    }

    public function post(array $ctx): Response
    {
        $slug = (string) ($ctx['params']['slug'] ?? '');
        $post = $this->posts->findBySlug($slug);
        if ($post === null || !$post->isPublished()) {
            return $this->json(['error' => 'Post not found'], 404);
        }
        $tagRows = $this->tags->forPost($post->id);
        return $this->json([
            'data' => $this->serializePost($post, true),
            'tags' => array_map(static fn ($t): array => [
                'slug' => $t->slug,
                'name' => $t->name,
            ], $tagRows),
        ]);
    }

    public function postComments(array $ctx): Response
    {
        $slug = (string) ($ctx['params']['slug'] ?? '');
        $post = $this->posts->findBySlug($slug);
        if ($post === null) {
            return $this->json(['error' => 'Post not found'], 404);
        }
        $comments = $this->comments->approvedForPost($post->id);
        return $this->json([
            'data' => array_map(static fn ($c): array => [
                'id'          => $c->id,
                'author_name' => $c->authorName,
                'body'        => $c->body,
                'created_at'  => $c->createdAt,
            ], $comments),
            'meta' => ['post_id' => $post->id, 'count' => count($comments)],
        ]);
    }

    public function tags(array $ctx): Response
    {
        $tags = $this->tags->all();
        return $this->json([
            'data' => array_map(static fn ($t): array => [
                'slug'       => $t->slug,
                'name'       => $t->name,
                'post_count' => $t->postCount,
            ], $tags),
            'meta' => ['count' => count($tags)],
        ]);
    }

    public function tag(array $ctx): Response
    {
        $slug = (string) ($ctx['params']['slug'] ?? '');
        $tag = $this->tags->findBySlug($slug);
        if ($tag === null) {
            return $this->json(['error' => 'Tag not found'], 404);
        }
        $rows = $this->tags->postsForTag($slug, 100);
        return $this->json([
            'data' => [
                'tag'   => ['slug' => $tag->slug, 'name' => $tag->name, 'post_count' => $tag->postCount],
                'posts' => array_map(static fn (array $r): array => [
                    'id'           => (int) $r['id'],
                    'slug'         => $r['slug'],
                    'title'        => $r['title'],
                    'excerpt'      => $r['excerpt'],
                    'published_at' => $r['published_at'],
                    'author'       => ['name' => $r['author_name'] ?? ''],
                ], $rows),
            ],
        ]);
    }

    public function stats(array $ctx): Response
    {
        try {
            $views = (int) $this->db->fetchScalar('SELECT COUNT(*) FROM post_views');
        } catch (\Throwable) {
            $views = 0;
        }
        return $this->json([
            'data' => [
                'posts'           => $this->posts->countPublished(),
                'comments_total'  => $this->comments->countTotal(),
                'comments_pending'=> $this->comments->countPending(),
                'users'           => $this->users->count(),
                'tags'            => $this->tags->count(),
                'post_views'      => $views,
            ],
        ]);
    }

    /** OPML subscription list — a single <outline> for this blog's RSS. */
    public function opml(array $ctx): Response
    {
        $baseUrl = rtrim((string) $this->config->get('app.url'), '/');
        $name = (string) $this->config->get('app.name', 'EDA Blog');
        $nameXml = htmlspecialchars($name, ENT_XML1, 'UTF-8');
        $urlXml = htmlspecialchars($baseUrl . '/feed.xml', ENT_XML1, 'UTF-8');
        $homeXml = htmlspecialchars($baseUrl, ENT_XML1, 'UTF-8');
        $body = <<<OPML
<?xml version="1.0" encoding="UTF-8"?>
<opml version="2.0">
  <head>
    <title>{$nameXml} — OPML subscription list</title>
    <dateCreated>{$this->now()->format('c')}</dateCreated>
  </head>
  <body>
    <outline type="rss" text="{$nameXml}" title="{$nameXml}" xmlUrl="{$urlXml}" htmlUrl="{$homeXml}" />
  </body>
</opml>
OPML;
        return (new Response())
            ->setHeader('Content-Type', 'text/x-opml; charset=UTF-8')
            ->setHeader('Content-Disposition', 'attachment; filename="eda-blog.opml"')
            ->setBody($body);
    }

    // --- Helpers ---

    private function serializePost($post, bool $full = false): array
    {
        $data = [
            'id'           => $post->id,
            'slug'         => $post->slug,
            'title'        => $post->title,
            'excerpt'      => $post->excerpt,
            'author'       => ['id' => $post->authorId, 'name' => $post->authorName ?? ''],
            'status'       => $post->status,
            'published_at' => $post->publishedAt,
            'url'          => rtrim((string) $this->config->get('app.url'), '/') . '/post/' . rawurlencode($post->slug),
            'comment_count'=> $post->commentCount,
        ];
        if ($full) {
            $data['body_markdown'] = $post->bodyMarkdown;
            $data['created_at']    = $post->createdAt;
            $data['updated_at']    = $post->updatedAt;
        }
        return $data;
    }

    private function json(mixed $data, int $status = 200): Response
    {
        return (new Response())->json($data, $status)
            ->setHeader('Access-Control-Allow-Origin', '*')
            ->setHeader('Cache-Control', 'public, max-age=60');
    }

    private function now(): \DateTimeImmutable
    {
        return new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
    }
}
