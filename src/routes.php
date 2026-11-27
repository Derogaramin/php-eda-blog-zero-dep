<?php

declare(strict_types=1);

/**
 * Routes registration.
 *
 * Each route is wired to a controller method via a closure that pulls the
 * controller from the container. This keeps the file explicit — no magic
 * reflection-based dispatch.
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

// === Middleware: auth guard for /admin/* ===
$authGuard = static function (array $ctx, callable $next): void {
    $user = AuthService::current();
    if ($user === null) {
        Session::flash('error', 'برای دسترسی به این بخش باید وارد شوید');
        (new \App\Core\Response())->redirect('/login')->send();
        return;
    }
    if (!in_array($user['role'], ['admin', 'author'], true)) {
        Session::flash('error', 'دسترسی به این بخش محدود به مدیران است');
        (new \App\Core\Response())->redirect('/')->send();
        return;
    }
    $next($ctx);
};
$router->use($authGuard);

// === Public routes ===
$router->get('/',  fn (array $ctx) => $container->get(HomeController::class)->index($ctx));

// Paginated home (page 2, 3, ...)
$router->get('/page/{page}', function (array $ctx) use ($container) {
    // Re-route to HomeController::index, which reads params['page']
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

// === Admin (guarded by auth middleware above) ===
$router->get('/admin',                fn (array $ctx) => $container->get(AdminController::class)->dashboard($ctx));
$router->get('/admin/posts',          fn (array $ctx) => $container->get(AdminController::class)->posts($ctx));
$router->get('/admin/posts/new',      fn (array $ctx) => $container->get(PostController::class)->createForm($ctx));
$router->post('/admin/posts',         fn (array $ctx) => $container->get(PostController::class)->store($ctx));
$router->get('/admin/posts/{id}/edit',fn (array $ctx) => $container->get(PostController::class)->editForm($ctx));
$router->post('/admin/posts/{id}',    fn (array $ctx) => $container->get(PostController::class)->update($ctx));
$router->post('/admin/posts/{id}/delete', fn (array $ctx) => $container->get(PostController::class)->delete($ctx));
$router->get('/admin/comments',       fn (array $ctx) => $container->get(AdminController::class)->comments($ctx));
$router->post('/admin/comments/{id}/approve', fn (array $ctx) => $container->get(AdminController::class)->approveComment($ctx));
$router->post('/admin/comments/{id}/spam',    fn (array $ctx) => $container->get(AdminController::class)->spamComment($ctx));
$router->post('/admin/comments/{id}/delete',  fn (array $ctx) => $container->get(AdminController::class)->deleteComment($ctx));
$router->get('/admin/events',         fn (array $ctx) => $container->get(AdminController::class)->events($ctx));
