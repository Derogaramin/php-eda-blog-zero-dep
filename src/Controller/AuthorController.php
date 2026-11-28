<?php

declare(strict_types=1);

/**
 * AuthorController — public author profile pages.
 *
 * @package App\Controller
 */

namespace App\Controller;

use App\Core\Config;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Domain\Post;
use App\Domain\User;
use App\Repository\PostRepository;
use App\Repository\UserRepository;
use App\Service\AuthService;

final class AuthorController
{
    public function __construct(
        private UserRepository $users,
        private PostRepository $posts,
        private View $view,
        private Config $config,
    ) {
    }

    public function show(array $ctx): Response
    {
        $id = (int) ($ctx['params']['id'] ?? 0);
        $user = $this->users->findById($id);
        if ($user === null) {
            return $this->notFound();
        }
        // Show only this author's published posts
        $allPosts = $this->posts->all(100);
        $posts = array_values(array_filter(
            $allPosts,
            static fn (Post $p): bool => $p->authorId === $id && $p->isPublished()
        ));

        $body = $this->view->render('author/show', [
            'title'   => 'نویسنده: ' . $user->name . ' — ' . $this->config->get('app.name'),
            'author'  => $user,
            'posts'   => $posts,
            'user'    => AuthService::current(),
            'flash'   => [
                'success' => Session::flash('success'),
                'error'   => Session::flash('error'),
            ],
        ]);
        return (new Response())->html($body);
    }

    /** @return array<int, User> */
    public function list(): array
    {
        return $this->users->all(100);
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
