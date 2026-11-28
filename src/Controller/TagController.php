<?php

declare(strict_types=1);

/**
 * TagController — public tag pages and tag cloud.
 *
 * @package App\Controller
 */

namespace App\Controller;

use App\Core\Config;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Domain\Post;
use App\Repository\PostRepository;
use App\Repository\TagRepository;
use App\Service\AuthService;

final class TagController
{
    public function __construct(
        private TagRepository $tags,
        private PostRepository $posts,
        private View $view,
        private Config $config,
    ) {
    }

    /** Single tag page: shows all published posts with this tag. */
    public function show(array $ctx): Response
    {
        $slug = (string) ($ctx['params']['slug'] ?? '');
        $tag = $this->tags->findBySlug($slug);
        if ($tag === null) {
            return $this->notFound();
        }
        $rows = $this->tags->postsForTag($slug, 100);
        $posts = array_map(static fn (array $r): Post => Post::fromRow($r), $rows);

        $body = $this->view->render('tag/show', [
            'title'   => 'تگ: ' . $tag->name . ' — ' . $this->config->get('app.name'),
            'tag'     => $tag,
            'posts'   => $posts,
            'user'    => AuthService::current(),
            'flash'   => [
                'success' => Session::flash('success'),
                'error'   => Session::flash('error'),
            ],
        ]);
        return (new Response())->html($body);
    }

    /** Tag cloud: all tags with their post counts. */
    public function cloud(array $ctx): Response
    {
        $tags = $this->tags->all();
        $body = $this->view->render('tag/cloud', [
            'title' => 'تگ‌ها — ' . $this->config->get('app.name'),
            'tags'  => $tags,
            'user'  => AuthService::current(),
        ]);
        return (new Response())->html($body);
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
