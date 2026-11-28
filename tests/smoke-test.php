<?php

declare(strict_types=1);

/**
 * Smoke test — verify every core component can be instantiated and
 * the dispatcher correctly routes events to handlers.
 *
 * Run:  php tests/smoke-test.php
 */

require __DIR__ . '/../src/Core/Autoloader.php';

$loader = new App\Core\Autoloader();
$loader->addNamespace('App\\', dirname(__DIR__) . '/src');
$loader->register();

$failures = 0;
$passes   = 0;

function assert_true(bool $cond, string $message): void
{
    global $passes, $failures;
    if ($cond) {
        $passes++;
        echo "[OK]   {$message}\n";
    } else {
        $failures++;
        echo "[FAIL] {$message}\n";
    }
}

// --- 1. Autoloader ---
assert_true(class_exists(App\Core\Autoloader::class), 'Autoloader class is loadable');
assert_true(class_exists(App\Core\Router::class),      'Router class is loadable');
assert_true(class_exists(App\Event\Dispatcher::class), 'Event Dispatcher class is loadable');

// --- 2. Slugify ---
$slug = App\Support\Slugify::make('سلام دنیای PHP');
assert_true($slug !== '' && $slug !== 'sal', 'Slugify produces a non-empty slug for Persian text: "' . $slug . '"');
assert_true(strlen($slug) <= 80, 'Slug length is within 80 chars');
assert_true(App\Support\Slugify::make('Hello, World!') === 'hello-world', 'Slugify turns "Hello, World!" into "hello-world"');

// --- 3. Markdown ---
$md = new App\Support\Markdown();
$out = $md->toHtml('# Title' . "\n\n" . 'Hello **bold** and *italic*.');
assert_true(str_contains($out, '<h1') && str_contains($out, 'Title</h1>'), 'Markdown renders H1 (with id + anchor)');
assert_true(str_contains($out, '<strong>bold</strong>'), 'Markdown renders bold');
assert_true(str_contains($out, '<em>italic</em>'),      'Markdown renders italic');
// TOC extraction
$toc = $md->extractToc("# H1\n\n## H2\n\n### H3");
assert_true(count($toc) === 3, 'extractToc returns 3 headings');
assert_true(isset($toc[0]['id']) && $toc[0]['id'] !== '', 'TOC entries have non-empty ids');

// --- 4. Markdown sanitization ---
$malicious = '<script>alert(1)</script> <a href="javascript:alert(1)">click</a>';
$out = $md->toHtml($malicious);
assert_true(!str_contains($out, '<script>'),       'Markdown strips <script>');
assert_true(!str_contains($out, '<a href="javascript'), 'Markdown does not render a clickable javascript: link');

// --- 5. View rendering ---
$view = new App\Core\View(dirname(__DIR__) . '/views');
// Use the actual home view:
try {
    $body = $view->render('errors/404', ['title' => 'X', 'user' => null, 'appName' => 'EDA Blog']);
    assert_true(str_contains($body, '۴۰۴'), 'View renders 404 page with Persian digits');
} catch (Throwable $e) {
    assert_true(false, 'View render error: ' . $e->getMessage());
}

// --- 6. Router ---
$router = new App\Core\Router();
$router->get('/post/{slug}', static function (array $ctx): void {
    assert_true($ctx['params']['slug'] === 'hello-world', 'Router extracts slug param correctly');
});

// Capture stdout from router dispatch
ob_start();
$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['REQUEST_URI']    = '/post/hello-world';
$router->dispatch('GET', '/post/hello-world');
ob_end_clean();

// --- 7. Event Dispatcher ---
$dispatcher = new App\Event\Dispatcher();
$counter = 0;
$dispatcher->listen(
    App\Event\Domain\PostCreated::class,
    static function (App\Event\Domain\PostCreated $e) use (&$counter): void {
        $counter++;
    }
);
$dispatcher->listen(
    App\Event\Domain\PostCreated::class,
    static function (App\Event\Domain\PostCreated $e) use (&$counter): void {
        $counter++;
    }
);
$dispatcher->dispatch(new App\Event\Domain\PostCreated(
    postId: 1,
    slug:   'test',
    title:  'Test',
    authorId: 1,
    status: 'draft',
));
assert_true($counter === 2, 'Dispatcher invokes all subscribed listeners');

// --- 8. Failing listener doesn't break dispatch ---
$dispatcher = new App\Event\Dispatcher();
$ok = false;
$dispatcher->listen(
    App\Event\Domain\PostCreated::class,
    static function (): void {
        throw new RuntimeException('boom');
    }
);
$dispatcher->listen(
    App\Event\Domain\PostCreated::class,
    static function () use (&$ok): void {
        $ok = true;
    }
);
$dispatcher->dispatch(new App\Event\Domain\PostCreated(
    postId: 2, slug: 'x', title: 'X', authorId: 1, status: 'draft'
));
assert_true($ok, 'Dispatcher continues to next listener after a throw');

// --- 9. Validator ---
$v = new App\Core\Validator(['title' => '', 'body' => 'short']);
$v->required('title')->required('body')->length('body', 10, 1000);
assert_true($v->fails(), 'Validator flags empty required and too-short fields');
assert_true(count($v->errors()) === 2, 'Validator collects 2 errors');

// --- 10. Event payload ---
$event = new App\Event\Domain\PostCreated(
    postId: 42, slug: 'eda', title: 'EDA', authorId: 7, status: 'published'
);
$payload = $event->payload();
assert_true($payload['postId'] === 42,  'Event payload has postId=42');
assert_true($payload['title'] === 'EDA', 'Event payload has title="EDA"');

// --- Summary ---
echo "\n--- Smoke test summary ---\n";
echo "Passed: {$passes}\n";
echo "Failed: {$failures}\n";
exit($failures === 0 ? 0 : 1);
