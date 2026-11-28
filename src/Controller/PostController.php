<?php

declare(strict_types=1);

/**
 * PostController — menampilkan, membuat, mengedit, menghapus post.
 *
 * @package App\Controller
 */

namespace App\Controller;

use App\Core\Config;
use App\Core\Csrf;
use App\Core\Response;
use App\Core\Session;
use App\Core\Validator;
use App\Core\View;
use App\Repository\CommentRepository;
use App\Repository\PostRepository;
use App\Service\AuthService;
use App\Service\CommentService;
use App\Service\PostService;
use App\Support\Markdown;
use App\Support\TimeFormatter;

final class PostController
{
    public function __construct(
        private PostRepository $posts,
        private CommentRepository $comments,
        private PostService $postService,
        private CommentService $commentService,
        private View $view,
        private Config $config,
        private Markdown $markdown,
        private ?\App\Repository\TagRepository $tags = null,
        private ?\App\Event\Dispatcher $dispatcher = null,
        private ?\App\Support\ReadingTime $readingTime = null,
        private ?\App\Support\SeoHelper $seo = null,
    ) {
    }

    /** Parse comma-separated tag string into an array of clean names. */
    private function parseTags(string $raw): array
    {
        $tags = [];
        // The /u flag is REQUIRED so PCRE treats the pattern as UTF-8 code
        // points, not bytes. Without it, the byte 0xd8 (which appears in
        // many Persian letters) would match the Persian comma byte 0xd8
        // and split Persian words at wrong boundaries.
        foreach (preg_split('/[,،]/u', $raw) ?: [] as $piece) {
            $t = trim($piece);
            if ($t !== '') {
                $tags[] = mb_substr($t, 0, 60);
            }
        }
        return array_slice($tags, 0, 10);
    }

    public function show(array $ctx): Response
    {
        $slug = (string) ($ctx['params']['slug'] ?? '');
        $post = $this->posts->findBySlug($slug);
        if ($post === null || !$post->isPublished()) {
            return $this->notFound();
        }
        $comments = $this->comments->approvedForPost($post->id);
        $bodyHtml = $this->markdown->toHtml($post->bodyMarkdown);
        $toc = $this->markdown->extractToc($post->bodyMarkdown);
        $allowComments = (bool) $this->config->get('blog.allow_comments', true);
        $tags = $this->tags !== null ? $this->tags->forPost($post->id) : [];
        $related = $this->posts->relatedTo($post->id, 3);
        $views = $this->posts->viewsFor($post->id);
        $readingMinutes = $this->readingTime !== null
            ? $this->readingTime->estimate($post->bodyMarkdown)
            : 1;

        // Emit PostViewed event — handlers record the view + audit it.
        if ($this->dispatcher !== null) {
            $user = AuthService::current();
            $this->dispatcher->dispatch(new \App\Event\Domain\PostViewed(
                postId:        $post->id,
                slug:          $post->slug,
                ip:            (string) ($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1'),
                viewerUserId:  $user['id'] ?? null,
                userAgent:     (string) ($_SERVER['HTTP_USER_AGENT'] ?? ''),
            ));
        }

        $postUrl = rtrim((string) $this->config->get('app.url'), '/') . '/post/' . rawurlencode($post->slug);

        $body = $this->view->render('post/show', [
            'title'           => $post->title . ' — ' . $this->config->get('app.name'),
            'post'            => $post,
            'bodyHtml'        => $bodyHtml,
            'toc'             => $toc,
            'comments'        => $comments,
            'allowComments'   => $allowComments,
            'tags'            => $tags,
            'related'         => $related,
            'views'           => $views,
            'readingMinutes'  => $readingMinutes,
            'postUrl'         => $postUrl,
            'user'            => AuthService::current(),
            'flash'           => [
                'success' => Session::flash('success'),
                'error'   => Session::flash('error'),
            ],
            'csrf'            => $ctx['_csrf'] ?? null,
            'seo'             => $this->seo,
            'seoData'         => [
                'title'        => $post->title,
                'description'  => $post->excerpt,
                'url'          => $postUrl,
                'type'         => 'article',
                'publishedAt'  => $post->publishedAt,
                'authorName'   => $post->authorName,
            ],
        ]);
        return (new Response())->html($body);
    }

    /** Form: create new post (admin/author only). */
    public function createForm(array $ctx): Response
    {
        $this->requireAuthor();
        $body = $this->view->render('post/form', [
            'title'   => 'پست جدید — ' . $this->config->get('app.name'),
            'post'    => null,
            'user'    => AuthService::current(),
            'errors'  => [],
            'old'     => ['title' => '', 'excerpt' => '', 'body' => '', 'status' => 'draft', 'tags' => ''],
            'csrf'    => $ctx['_csrf'] ?? null,
        ]);
        return (new Response())->html($body);
    }

    public function store(array $ctx): Response
    {
        $user = $this->requireAuthor();
        $csrf = $ctx['_csrf'] ?? null;
        if (!$csrf->verify((string) ($_POST['_csrf'] ?? ''))) {
            Session::flash('error', 'توکن CSRF نامعتبر است');
            return (new Response())->redirect('/admin/posts/new');
        }
        $v = new Validator($_POST);
        $v->required('title')->length('title', 3, 200)
          ->required('body')->length('body', 10, 50000)
          ->required('status')->in('status', ['draft', 'published']);
        $excerpt = trim((string) ($_POST['excerpt'] ?? ''));
        if ($excerpt === '') {
            $bodyText = strip_tags((string) $_POST['body']);
            $excerpt = mb_substr($bodyText, 0, (int) $this->config->get('blog.excerpt_length', 280));
            if (mb_strlen($bodyText) > mb_strlen($excerpt)) {
                $excerpt .= '...';
            }
        }
        $tagNames = $this->parseTags((string) ($_POST['tags'] ?? ''));
        if ($v->fails()) {
            $body = $this->view->render('post/form', [
                'title'  => 'پست جدید',
                'post'   => null,
                'errors' => $v->errors(),
                'old'    => array_merge($_POST, ['tags' => (string) ($_POST['tags'] ?? '')]),
                'user'   => AuthService::current(),
                'csrf'   => $csrf,
            ]);
            return (new Response())->html($body, 422);
        }
        try {
            $postId = $this->postService->create(
                title:        trim((string) $_POST['title']),
                excerpt:      $excerpt,
                bodyMarkdown: trim((string) $_POST['body']),
                authorId:     $user['id'],
                status:       (string) $_POST['status'],
                tagNames:     $tagNames,
            );
            $post = $this->posts->findById($postId);
            Session::flash('success', 'پست با موفقیت ساخته شد');
            return (new Response())->redirect('/post/' . rawurlencode((string) ($post->slug ?? '')));
        } catch (\Throwable $e) {
            Session::flash('error', 'خطا در ذخیره‌سازی: ' . $e->getMessage());
            return (new Response())->redirect('/admin/posts/new');
        }
    }

    public function editForm(array $ctx): Response
    {
        $this->requireAuthor();
        $id = (int) ($ctx['params']['id'] ?? 0);
        $post = $this->posts->findById($id);
        if ($post === null) {
            return $this->notFound();
        }
        // Fetch current tag names joined as comma-separated string
        $tagNames = [];
        if (isset($this->tags)) {
            foreach ($this->tags->forPost($id) as $tag) {
                $tagNames[] = $tag->name;
            }
        }
        $body = $this->view->render('post/form', [
            'title'  => 'ویرایش پست — ' . $this->config->get('app.name'),
            'post'   => $post,
            'errors' => [],
            'old'    => [
                'title'   => $post->title,
                'excerpt' => $post->excerpt,
                'body'    => $post->bodyMarkdown,
                'status'  => $post->status,
                'tags'    => implode(', ', $tagNames),
            ],
            'user'   => AuthService::current(),
            'csrf'   => $ctx['_csrf'] ?? null,
        ]);
        return (new Response())->html($body);
    }

    public function update(array $ctx): Response
    {
        $user = $this->requireAuthor();
        $id = (int) ($ctx['params']['id'] ?? 0);
        $csrf = $ctx['_csrf'] ?? null;
        if (!$csrf->verify((string) ($_POST['_csrf'] ?? ''))) {
            Session::flash('error', 'توکن CSRF نامعتبر است');
            return (new Response())->redirect('/admin/posts/' . $id . '/edit');
        }
        $v = new Validator($_POST);
        $v->required('title')->length('title', 3, 200)
          ->required('body')->length('body', 10, 50000)
          ->required('status')->in('status', ['draft', 'published']);
        if ($v->fails()) {
            $post = $this->posts->findById($id);
            $body = $this->view->render('post/form', [
                'title'  => 'ویرایش پست',
                'post'   => $post,
                'errors' => $v->errors(),
                'old'    => $_POST,
                'user'   => AuthService::current(),
                'csrf'   => $csrf,
            ]);
            return (new Response())->html($body, 422);
        }
        $excerpt = trim((string) ($_POST['excerpt'] ?? ''));
        if ($excerpt === '') {
            $bodyText = strip_tags((string) $_POST['body']);
            $excerpt = mb_substr($bodyText, 0, (int) $this->config->get('blog.excerpt_length', 280));
            if (mb_strlen($bodyText) > mb_strlen($excerpt)) {
                $excerpt .= '...';
            }
        }
        try {
            $tagNames = $this->parseTags((string) ($_POST['tags'] ?? ''));
            $this->postService->update(
                id:           $id,
                title:        trim((string) $_POST['title']),
                excerpt:      $excerpt,
                bodyMarkdown: trim((string) $_POST['body']),
                status:       (string) $_POST['status'],
                tagNames:     $tagNames,
            );
            Session::flash('success', 'پست به‌روزرسانی شد');
            $post = $this->posts->findById($id);
            return (new Response())->redirect('/post/' . rawurlencode((string) ($post->slug ?? '')));
        } catch (\Throwable $e) {
            Session::flash('error', 'خطا در به‌روزرسانی: ' . $e->getMessage());
            return (new Response())->redirect('/admin/posts/' . $id . '/edit');
        }
    }

    public function delete(array $ctx): Response
    {
        $user = $this->requireAuthor();
        $id = (int) ($ctx['params']['id'] ?? 0);
        $csrf = $ctx['_csrf'] ?? null;
        if (!$csrf->verify((string) ($_POST['_csrf'] ?? ''))) {
            Session::flash('error', 'توکن CSRF نامعتبر است');
            return (new Response())->redirect('/admin');
        }
        try {
            $this->postService->delete($id, $user['id']);
            Session::flash('success', 'پست حذف شد');
        } catch (\Throwable $e) {
            Session::flash('error', 'خطا در حذف: ' . $e->getMessage());
        }
        return (new Response())->redirect('/admin');
    }

    /** Submit a comment on a published post. */
    public function storeComment(array $ctx): Response
    {
        $slug = (string) ($ctx['params']['slug'] ?? '');
        $post = $this->posts->findBySlug($slug);
        if ($post === null) {
            return $this->notFound();
        }
        $csrf = $ctx['_csrf'] ?? null;
        if (!$csrf->verify((string) ($_POST['_csrf'] ?? ''))) {
            Session::flash('error', 'توکن CSRF نامعتبر است');
            return (new Response())->redirect('/post/' . rawurlencode($slug));
        }
        $v = new Validator($_POST);
        $v->required('body')->length('body', 3, 2000);
        $user = AuthService::current();
        if ($user === null) {
            $v->required('author_name')->length('author_name', 2, 80);
        }
        if ($v->fails()) {
            Session::flash('error', implode(' | ', $v->errors()));
            return (new Response())->redirect('/post/' . rawurlencode($slug) . '#comments');
        }
        try {
            $this->commentService->post(
                postId:      $post->id,
                authorId:    $user['id'] ?? null,
                authorName:  $user['name'] ?? trim((string) $_POST['author_name']),
                body:        trim((string) $_POST['body']),
                ip:          $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1',
            );
            Session::flash('success', 'نظر شما ثبت شد');
        } catch (\DomainException $e) {
            Session::flash('error', $e->getMessage());
        }
        return (new Response())->redirect('/post/' . rawurlencode($slug) . '#comments');
    }

    private function requireAuthor(): array
    {
        $user = AuthService::current();
        if ($user === null || !in_array($user['role'], ['admin', 'author'], true)) {
            Session::flash('error', 'دسترسی غیرمجاز');
            (new Response())->redirect('/login')->send();
            exit;
        }
        return $user;
    }

    private function notFound(): Response
    {
        $body = $this->view->render('errors/404', [
            'title' => 'یافت نشد — ' . $this->config->get('app.name'),
            'user'  => AuthService::current(),
        ]);
        return (new Response())->html($body, 404);
    }
}
