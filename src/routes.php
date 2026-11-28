<?php

declare(strict_types=1);

/**
 * Routes registration.
 *
 * Each route is wired to a controller method via a closure that pulls the
 * controller from the container. Admin routes are guarded by an inline
 * auth check (the Router's `use()` middleware applies to ALL routes, so
 * we cannot use it for selective guarding).
 *
 * @var \App\Core\Router $router
 * @var \App\Core\Container $container
 */

use App\Controller\AdminController;
use App\Controller\AuthController;
use App\Controller\FeedController;
use App\Controller\HomeController;
use App\Controller\PostController;
use App\Core\Csrf;
use App\Core\Response;
use App\Core\Session;
use App\Service\AuthService;

// === Helper: build context for handlers ===
$buildCtx = function () use ($container): array {
    /** @var Csrf $csrf */
    $csrf = $container->get(Csrf::class);
    return [
        '_csrf'    => $csrf,
        'user'     => AuthService::current(),
        'container' => $container,
    ];
};

// === Helper: require auth for admin routes ===
$requireAdmin = function () use ($container): array {
    $user = AuthService::current();
    if ($user === null) {
        Session::flash('error', 'برای دسترسی به این بخش باید وارد شوید');
        (new Response())->redirect('/login')->send();
        exit;
    }
    if (!in_array($user['role'], ['admin', 'author'], true)) {
        Session::flash('error', 'دسترسی به این بخش محدود به مدیران است');
        (new Response())->redirect('/')->send();
        exit;
    }
    return $user;
};

// === Public routes ===
$router->get('/',  fn (array $ctx) => $container->get(HomeController::class)->index($ctx));

// Paginated home (page 2, 3, ...)
$router->get('/page/{page}', function (array $ctx) use ($container) {
    $container->get(HomeController::class)->index($ctx);
});

$router->get('/about', fn (array $ctx) => $container->get(HomeController::class)->about($ctx));

// Single post
$router->get('/post/{slug}', fn (array $ctx) => $container->get(PostController::class)->show($ctx));

// Comment submission
$router->post('/post/{slug}/comment', fn (array $ctx) => $container->get(PostController::class)->storeComment($ctx));

// Auth
$router->get('/login',    fn (array $ctx) => $container->get(AuthController::class)->loginForm($ctx));
$router->post('/login',   fn (array $ctx) => $container->get(AuthController::class)->login($ctx));
$router->get('/register', fn (array $ctx) => $container->get(AuthController::class)->registerForm($ctx));
$router->post('/register',fn (array $ctx) => $container->get(AuthController::class)->register($ctx));
$router->post('/logout',  fn (array $ctx) => $container->get(AuthController::class)->logout($ctx));

// Feeds
$router->get('/feed.xml',    fn (array $ctx) => $container->get(FeedController::class)->rss($ctx));
$router->get('/sitemap.xml', fn (array $ctx) => $container->get(FeedController::class)->sitemap($ctx));
$router->get('/robots.txt',  fn (array $ctx) => $container->get(FeedController::class)->robots($ctx));
$router->get('/feed.opml',   fn (array $ctx) => $container->get(\App\Controller\ApiController::class)->opml($ctx));

// JSON REST API (read-only)
$router->get('/api/posts',                fn (array $ctx) => $container->get(\App\Controller\ApiController::class)->posts($ctx));
$router->get('/api/posts/{slug}',         fn (array $ctx) => $container->get(\App\Controller\ApiController::class)->post($ctx));
$router->get('/api/posts/{slug}/comments',fn (array $ctx) => $container->get(\App\Controller\ApiController::class)->postComments($ctx));
$router->get('/api/tags',                 fn (array $ctx) => $container->get(\App\Controller\ApiController::class)->tags($ctx));
$router->get('/api/tag/{slug}',           fn (array $ctx) => $container->get(\App\Controller\ApiController::class)->tag($ctx));
$router->get('/api/stats',                fn (array $ctx) => $container->get(\App\Controller\ApiController::class)->stats($ctx));

// Tags
$router->get('/tags',         fn (array $ctx) => $container->get(\App\Controller\TagController::class)->cloud($ctx));
$router->get('/tag/{slug}',   fn (array $ctx) => $container->get(\App\Controller\TagController::class)->show($ctx));

// Search
$router->get('/search',       fn (array $ctx) => $container->get(\App\Controller\SearchController::class)->search($ctx));

// Authors
$router->get('/author/{id}',  fn (array $ctx) => $container->get(\App\Controller\AuthorController::class)->show($ctx));

// Archive
$router->get('/archive',      fn (array $ctx) => $container->get(\App\Controller\ArchiveController::class)->index($ctx));
$router->get('/archive/{month}', fn (array $ctx) => $container->get(\App\Controller\ArchiveController::class)->month($ctx));

// === Admin (guarded inline) ===
$router->get('/admin',                function (array $ctx) use ($container, $requireAdmin) {
    $requireAdmin();
    return $container->get(AdminController::class)->dashboard($ctx);
});
$router->get('/admin/posts',          function (array $ctx) use ($container, $requireAdmin) {
    $requireAdmin();
    return $container->get(AdminController::class)->posts($ctx);
});
$router->get('/admin/posts/new',      function (array $ctx) use ($container, $requireAdmin) {
    $requireAdmin();
    return $container->get(PostController::class)->createForm($ctx);
});
$router->post('/admin/posts',         function (array $ctx) use ($container, $requireAdmin) {
    $requireAdmin();
    return $container->get(PostController::class)->store($ctx);
});
$router->get('/admin/posts/{id}/edit',function (array $ctx) use ($container, $requireAdmin) {
    $requireAdmin();
    return $container->get(PostController::class)->editForm($ctx);
});
$router->post('/admin/posts/{id}',    function (array $ctx) use ($container, $requireAdmin) {
    $requireAdmin();
    return $container->get(PostController::class)->update($ctx);
});
$router->post('/admin/posts/{id}/delete', function (array $ctx) use ($container, $requireAdmin) {
    $requireAdmin();
    return $container->get(PostController::class)->delete($ctx);
});
$router->get('/admin/comments',       function (array $ctx) use ($container, $requireAdmin) {
    $requireAdmin();
    return $container->get(AdminController::class)->comments($ctx);
});
$router->post('/admin/comments/{id}/approve', function (array $ctx) use ($container, $requireAdmin) {
    $requireAdmin();
    return $container->get(AdminController::class)->approveComment($ctx);
});
$router->post('/admin/comments/{id}/spam',    function (array $ctx) use ($container, $requireAdmin) {
    $requireAdmin();
    return $container->get(AdminController::class)->spamComment($ctx);
});
$router->post('/admin/comments/{id}/delete',  function (array $ctx) use ($container, $requireAdmin) {
    $requireAdmin();
    return $container->get(AdminController::class)->deleteComment($ctx);
});
$router->get('/admin/events',         function (array $ctx) use ($container, $requireAdmin) {
    $requireAdmin();
    return $container->get(AdminController::class)->events($ctx);
});
