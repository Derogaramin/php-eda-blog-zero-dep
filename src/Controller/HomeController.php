<?php

declare(strict_types=1);

/**
 * HomeController — halaman utama: daftar post published terbaru.
 *
 * @package App\Controller
 */

namespace App\Controller;

use App\Core\Config;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Repository\PostRepository;
use App\Service\AuthService;
use App\Support\TimeFormatter;

final class HomeController
{
    public function __construct(
        private PostRepository $posts,
        private View $view,
        private Config $config,
    ) {
    }

    public function index(array $ctx): Response
    {
        $page = max(1, (int) ($ctx['params']['page'] ?? 1));
        $perPage = (int) $this->config->get('blog.posts_per_page', 6);
        $posts = $this->posts->published($page, $perPage);
        $total = $this->posts->countPublished();
        $totalPages = max(1, (int) ceil($total / $perPage));

        $body = $this->view->render('home', [
            'title'       => $this->config->get('app.name', 'EDA Blog'),
            'posts'       => $posts,
            'page'        => $page,
            'totalPages'  => $totalPages,
            'user'        => AuthService::current(),
            'flash'       => [
                'success' => Session::flash('success'),
                'error'   => Session::flash('error'),
            ],
            'csrf'        => $ctx['_csrf'] ?? null,
        ]);
        return (new Response())->html($body);
    }

    public function about(array $ctx): Response
    {
        $body = $this->view->render('about', [
            'title' => 'دربارهٔ ما — ' . $this->config->get('app.name', 'EDA Blog'),
            'user'  => AuthService::current(),
        ]);
        return (new Response())->html($body);
    }
}
