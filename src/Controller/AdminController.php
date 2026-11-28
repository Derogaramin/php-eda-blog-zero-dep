<?php

declare(strict_types=1);

/**
 * AdminController — dashboard, post list, comment moderation.
 *
 * All routes are guarded by an auth middleware (registered in routes.php).
 *
 * @package App\Controller
 */

namespace App\Controller;

use App\Core\Config;
use App\Core\Csrf;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Event\EventStore;
use App\Repository\CommentRepository;
use App\Repository\PostRepository;
use App\Repository\UserRepository;
use App\Service\AuthService;
use App\Service\CommentService;

final class AdminController
{
    public function __construct(
        private PostRepository $posts,
        private CommentRepository $comments,
        private UserRepository $users,
        private CommentService $commentService,
        private EventStore $eventStore,
        private View $view,
        private Config $config,
    ) {
    }

    public function dashboard(array $ctx): Response
    {
        $user = AuthService::current();
        $recentPosts = $this->posts->all(5);
        $pendingComments = $this->comments->recent(5);
        $recentEvents = $this->eventStore->recent(10);
        $popularPosts = $this->posts->popularByViews(5);
        $viewsSeries = $this->posts->viewsTimeSeries(14);

        $body = $this->view->render('admin/dashboard', [
            'title'           => 'داشبورد مدیریت — ' . $this->config->get('app.name'),
            'user'            => $user,
            'recentPosts'     => $recentPosts,
            'pendingComments' => $pendingComments,
            'recentEvents'    => $recentEvents,
            'popularPosts'    => $popularPosts,
            'viewsSeries'     => $viewsSeries,
            'stats'           => [
                'posts'          => $this->posts->countPublished(),
                'commentsTotal'  => $this->comments->countTotal(),
                'commentsPending' => $this->comments->countPending(),
                'users'          => $this->users->count(),
                'totalViews'     => array_sum(array_column($viewsSeries, 'count')),
            ],
            'flash' => [
                'success' => Session::flash('success'),
                'error'   => Session::flash('error'),
            ],
            'csrf' => $ctx['_csrf'] ?? null,
        ]);
        return (new Response())->html($body);
    }

    public function posts(array $ctx): Response
    {
        $user = AuthService::current();
        $posts = $this->posts->all(100);
        $body = $this->view->render('admin/posts', [
            'title' => 'مدیریت پست‌ها — ' . $this->config->get('app.name'),
            'user'  => $user,
            'posts' => $posts,
            'flash' => [
                'success' => Session::flash('success'),
                'error'   => Session::flash('error'),
            ],
            'csrf' => $ctx['_csrf'] ?? null,
        ]);
        return (new Response())->html($body);
    }

    public function comments(array $ctx): Response
    {
        $user = AuthService::current();
        $comments = $this->comments->recent(100);
        $body = $this->view->render('admin/comments', [
            'title'    => 'مدیریت نظرات — ' . $this->config->get('app.name'),
            'user'     => $user,
            'comments' => $comments,
            'flash'    => [
                'success' => Session::flash('success'),
                'error'   => Session::flash('error'),
            ],
            'csrf' => $ctx['_csrf'] ?? null,
        ]);
        return (new Response())->html($body);
    }

    public function approveComment(array $ctx): Response
    {
        $csrf = $ctx['_csrf'] ?? null;
        if (!$csrf->verify((string) ($_POST['_csrf'] ?? ''))) {
            Session::flash('error', 'توکن CSRF نامعتبر است');
            return (new Response())->redirect('/admin/comments');
        }
        $id = (int) ($ctx['params']['id'] ?? 0);
        $this->commentService->setStatus($id, 'approved');
        Session::flash('success', 'نظر تأیید شد');
        return (new Response())->redirect('/admin/comments');
    }

    public function spamComment(array $ctx): Response
    {
        $csrf = $ctx['_csrf'] ?? null;
        if (!$csrf->verify((string) ($_POST['_csrf'] ?? ''))) {
            Session::flash('error', 'توکن CSRF نامعتبر است');
            return (new Response())->redirect('/admin/comments');
        }
        $id = (int) ($ctx['params']['id'] ?? 0);
        $this->commentService->setStatus($id, 'spam');
        Session::flash('success', 'نظر به‌عنوان اسپم علامت‌گذاری شد');
        return (new Response())->redirect('/admin/comments');
    }

    public function deleteComment(array $ctx): Response
    {
        $csrf = $ctx['_csrf'] ?? null;
        if (!$csrf->verify((string) ($_POST['_csrf'] ?? ''))) {
            Session::flash('error', 'توکن CSRF نامعتبر است');
            return (new Response())->redirect('/admin/comments');
        }
        $id = (int) ($ctx['params']['id'] ?? 0);
        $this->commentService->delete($id);
        Session::flash('success', 'نظر حذف شد');
        return (new Response())->redirect('/admin/comments');
    }

    public function events(array $ctx): Response
    {
        $user = AuthService::current();
        $events = $this->eventStore->recent(100);
        $body = $this->view->render('admin/events', [
            'title'  => 'رویدادها — ' . $this->config->get('app.name'),
            'user'   => $user,
            'events' => $events,
            'flash'  => [
                'success' => Session::flash('success'),
                'error'   => Session::flash('error'),
            ],
            'csrf' => $ctx['_csrf'] ?? null,
        ]);
        return (new Response())->html($body);
    }
}
