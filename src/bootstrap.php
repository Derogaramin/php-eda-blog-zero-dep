<?php

declare(strict_types=1);

/**
 * Bootstrap — wires every service into the DI container and registers
 * every event subscriber. This is the single composition root of the app.
 *
 * @var \App\Core\Container $container
 * @var \App\Core\Config $config
 */

use App\Core\Config;
use App\Core\Container;
use App\Core\Csrf;
use App\Core\Database;
use App\Core\Logger;
use App\Core\View;
use App\Event\Dispatcher;
use App\Event\EventStore;
use App\Handler\AuditLogHandler;
use App\Handler\CacheInvalidateHandler;
use App\Handler\FeedRegenerateHandler;
use App\Handler\NotificationHandler;
use App\Handler\RateLimitHandler;
use App\Handler\SearchIndexHandler;
use App\Repository\CommentRepository;
use App\Repository\PostRepository;
use App\Repository\UserRepository;
use App\Service\AuthService;
use App\Service\CommentService;
use App\Service\PostService;
use App\Support\Markdown;
use App\Support\Slugify;

/** @var Container $container */
/** @var Config $config */

// === 1. Core services ===
$container->set(Database::class, function (Container $c) use ($config): Database {
    $path = (string) $config->get('database.path');
    // Resolve relative paths against the project root so the built-in
    // server (docroot=public/) still finds the SQLite file.
    if (!str_starts_with($path, '/') && !str_starts_with($path, '\\')) {
        $base = (string) $config->get('database.base', dirname(__DIR__));
        $path = rtrim($base, '/') . '/' . ltrim($path, '/');
    }
    $dir = dirname($path);
    if (!is_dir($dir)) {
        mkdir($dir, 0775, true);
    }
    if (!is_file($path)) {
        touch($path);
    }
    return new Database([
        'path'    => $path,
        'timeout' => $config->get('database.timeout', 5000),
        'journal' => $config->get('database.journal', 'WAL'),
        'foreign' => $config->get('database.foreign', true),
    ]);
});

$container->set(Logger::class, fn (Container $c): Logger => new Logger(
    $config->get('app.env') === 'production'
        ? $config->get('app.env', 'development') . '_log' // placeholder, replaced below
        : '/dev/null',
    $config->get('app.debug') ? 'debug' : 'info',
));
// Override logger to real file path
$container->set(Logger::class, function (Container $c) use ($config): Logger {
    $path = dirname(__DIR__) . '/storage/logs/app.log';
    return new Logger($path, $config->get('app.debug') ? 'debug' : 'info');
});

// === 2. Repositories ===
$container->set(UserRepository::class,    fn (Container $c): UserRepository    => new UserRepository($c->get(Database::class)));
$container->set(PostRepository::class,    fn (Container $c): PostRepository    => new PostRepository($c->get(Database::class)));
$container->set(CommentRepository::class, fn (Container $c): CommentRepository => new CommentRepository($c->get(Database::class)));
$container->set(\App\Repository\TagRepository::class, fn (Container $c): \App\Repository\TagRepository => new \App\Repository\TagRepository($c->get(Database::class), $c->get(Slugify::class)));

// === 3. Event infrastructure ===
$container->set(Dispatcher::class, fn (Container $c): Dispatcher => new Dispatcher($c->get(Logger::class)));
$container->set(EventStore::class, fn (Container $c): EventStore => new EventStore($c->get(Database::class), $c->get(Logger::class)));

// === 4. Helpers ===
$container->set(Slugify::class,  fn (Container $c): Slugify  => new Slugify());
$container->set(Markdown::class, fn (Container $c): Markdown => new Markdown());
$container->set(\App\Support\ReadingTime::class, fn (Container $c): \App\Support\ReadingTime => new \App\Support\ReadingTime());
$container->set(\App\Support\SeoHelper::class, fn (Container $c): \App\Support\SeoHelper => new \App\Support\SeoHelper(
    (string) $config->get('app.url', 'http://localhost:8000'),
    (string) $config->get('app.name', 'EDA Blog'),
));
$container->set(View::class, fn (Container $c): View => new View(__DIR__ . '/../views'));

// === 5. CSRF ===
$container->set(Csrf::class, fn (Container $c): Csrf => new Csrf((string) $config->get('app.key')));

// === 6. Domain services ===
$container->set(AuthService::class, fn (Container $c): AuthService => new AuthService(
    $c->get(UserRepository::class),
    $c->get(Dispatcher::class),
    $c->get(Logger::class),
    $config->get('security.argon_cost', ['memory_cost' => 1 << 16, 'time_cost' => 4, 'threads' => 2]),
));

$container->set(PostService::class, fn (Container $c): PostService => new PostService(
    $c->get(PostRepository::class),
    $c->get(Dispatcher::class),
    $c->get(Slugify::class),
    $c->get(\App\Repository\TagRepository::class),
));

$container->set(CommentService::class, fn (Container $c): CommentService => new CommentService(
    $c->get(CommentRepository::class),
    $c->get(PostRepository::class),
    $c->get(Dispatcher::class),
    $config->get('blog.comment_rate', 3),
));

// === 7. Wire event subscribers (this is the heart of EDA) ===
// Instantiate SearchIndexHandler directly (the container set() below is
// registered AFTER this block, so we cannot rely on $container->get()).
$search = new SearchIndexHandler($container->get(Database::class), $container->get(PostRepository::class));
$search->ensureSchema();
$container->set(SearchIndexHandler::class, fn () => $search);

$cacheDir = dirname(__DIR__) . '/storage/cache/';
$tagHandler = new \App\Handler\TagHandler($cacheDir);
// All subscribers, eagerly instantiated.
$subscribers = [
    // Audit handler subscribes to ALL domain events (denoted by '*').
    ['*',                                   new AuditLogHandler($container->get(EventStore::class))],
    [\App\Event\Domain\PostCreated::class,  new CacheInvalidateHandler($cacheDir)],
    [\App\Event\Domain\PostUpdated::class,  new CacheInvalidateHandler($cacheDir)],
    [\App\Event\Domain\PostPublished::class,new CacheInvalidateHandler($cacheDir)],
    [\App\Event\Domain\PostDeleted::class,  new CacheInvalidateHandler($cacheDir)],
    [\App\Event\Domain\CommentPosted::class,new CacheInvalidateHandler($cacheDir)],
    [\App\Event\Domain\PostCreated::class,  new FeedRegenerateHandler($cacheDir)],
    [\App\Event\Domain\PostUpdated::class,  new FeedRegenerateHandler($cacheDir)],
    [\App\Event\Domain\PostPublished::class,new FeedRegenerateHandler($cacheDir)],
    [\App\Event\Domain\PostDeleted::class,  new FeedRegenerateHandler($cacheDir)],
    [\App\Event\Domain\PostCreated::class,  $search],
    [\App\Event\Domain\PostUpdated::class,  $search],
    [\App\Event\Domain\PostPublished::class,$search],
    [\App\Event\Domain\PostDeleted::class,  $search],
    [\App\Event\Domain\UserRegistered::class, new NotificationHandler($container->get(Logger::class))],
    [\App\Event\Domain\PostPublished::class, new NotificationHandler($container->get(Logger::class))],
    [\App\Event\Domain\CommentPosted::class,  new NotificationHandler($container->get(Logger::class))],
    [\App\Event\Domain\CommentPosted::class,  new RateLimitHandler($container->get(Database::class))],
    [\App\Event\Domain\TagsSynced::class,     $tagHandler],
    [\App\Event\Domain\PostViewed::class,     new \App\Handler\PostViewHandler($container->get(Database::class))],
];

// Register subscribers with the dispatcher eagerly.
$dispatcher = $container->get(Dispatcher::class);
foreach ($subscribers as [$eventClass, $handler]) {
    if ($eventClass === '*') {
        // Audit handler subscribes to all domain events.
        foreach ([
            \App\Event\Domain\UserRegistered::class,
            \App\Event\Domain\UserLoggedIn::class,
            \App\Event\Domain\UserLoggedOut::class,
            \App\Event\Domain\PostCreated::class,
            \App\Event\Domain\PostUpdated::class,
            \App\Event\Domain\PostPublished::class,
            \App\Event\Domain\PostDeleted::class,
            \App\Event\Domain\CommentPosted::class,
            \App\Event\Domain\TagsSynced::class,
            \App\Event\Domain\PostViewed::class,
        ] as $domainEventClass) {
            $dispatcher->subscribe($domainEventClass, $handler);
        }
    } else {
        $dispatcher->subscribe($eventClass, $handler);
    }
}

// === 8. Controllers ===
$container->set(\App\Controller\HomeController::class, fn (Container $c): \App\Controller\HomeController => new \App\Controller\HomeController(
    $c->get(PostRepository::class),
    $c->get(View::class),
    $config,
));

$container->set(\App\Controller\PostController::class, fn (Container $c): \App\Controller\PostController => new \App\Controller\PostController(
    $c->get(PostRepository::class),
    $c->get(CommentRepository::class),
    $c->get(PostService::class),
    $c->get(CommentService::class),
    $c->get(View::class),
    $config,
    $c->get(Markdown::class),
    $c->get(\App\Repository\TagRepository::class),
    $c->get(Dispatcher::class),
    $c->get(\App\Support\ReadingTime::class),
    $c->get(\App\Support\SeoHelper::class),
));

$container->set(\App\Controller\TagController::class, fn (Container $c): \App\Controller\TagController => new \App\Controller\TagController(
    $c->get(\App\Repository\TagRepository::class),
    $c->get(PostRepository::class),
    $c->get(View::class),
    $config,
));

$container->set(\App\Controller\SearchController::class, fn (Container $c): \App\Controller\SearchController => new \App\Controller\SearchController(
    $c->get(Database::class),
    $c->get(PostRepository::class),
    $c->get(View::class),
    $config,
));

$container->set(\App\Controller\AuthorController::class, fn (Container $c): \App\Controller\AuthorController => new \App\Controller\AuthorController(
    $c->get(UserRepository::class),
    $c->get(PostRepository::class),
    $c->get(View::class),
    $config,
));

$container->set(\App\Controller\ArchiveController::class, fn (Container $c): \App\Controller\ArchiveController => new \App\Controller\ArchiveController(
    $c->get(Database::class),
    $c->get(View::class),
    $config,
));

$container->set(\App\Controller\ApiController::class, fn (Container $c): \App\Controller\ApiController => new \App\Controller\ApiController(
    $c->get(PostRepository::class),
    $c->get(CommentRepository::class),
    $c->get(\App\Repository\TagRepository::class),
    $c->get(UserRepository::class),
    $c->get(Database::class),
    $config,
));

$container->set(\App\Controller\AuthController::class, fn (Container $c): \App\Controller\AuthController => new \App\Controller\AuthController(
    $c->get(AuthService::class),
    $c->get(View::class),
    $config,
));

$container->set(\App\Controller\AdminController::class, fn (Container $c): \App\Controller\AdminController => new \App\Controller\AdminController(
    $c->get(PostRepository::class),
    $c->get(CommentRepository::class),
    $c->get(UserRepository::class),
    $c->get(CommentService::class),
    $c->get(EventStore::class),
    $c->get(View::class),
    $config,
));

$container->set(\App\Controller\FeedController::class, fn (Container $c): \App\Controller\FeedController => new \App\Controller\FeedController(
    $c->get(PostRepository::class),
    $config,
    dirname(__DIR__) . '/storage/cache/',
));
