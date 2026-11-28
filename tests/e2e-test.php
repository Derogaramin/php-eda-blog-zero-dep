<?php

declare(strict_types=1);

/**
 * End-to-end test — boots the PHP built-in server, exercises the full
 * EDA pipeline (login -> create post -> post comment), and verifies
 * every domain event is recorded in the EventStore.
 *
 * Run:  php tests/e2e-test.php
 *
 * Requires the PHP binary on $PATH or via $PHP env var.
 */

require __DIR__ . '/../src/Core/Autoloader.php';

$loader = new App\Core\Autoloader();
$loader->addNamespace('App\\', dirname(__DIR__) . '/src');
$loader->register();

$failures = 0;
$passes   = 0;

function check(bool $cond, string $message): void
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

// === Bootstrap ===
$phpBin = getenv('PHP') ?: '/home/z/my-project/bin/php';
$projectRoot = dirname(__DIR__);
$dbPath = $projectRoot . '/storage/blog.sqlite';

// Clean state
@unlink($dbPath);
@unlink($dbPath . '-wal');
@unlink($dbPath . '-shm');
@unlink($projectRoot . '/storage/logs/app.log');
@unlink($projectRoot . '/.env');

// Write a minimal .env
file_put_contents($projectRoot . '/.env', <<<ENV
APP_NAME="EDA Blog"
APP_ENV=development
APP_DEBUG=true
APP_URL=http://127.0.0.1:8765
APP_KEY=68ab0d81d450c2cab80c9f920eecd677632a687ab2252b3b836e525b56f8c2d6
APP_LOCALE=fa_IR
APP_TIMEZONE=Asia/Tehran
DB_PATH=storage/blog.sqlite
SESSION_NAME=eda_blog_test
SESSION_SECURE=false
ENV);

// Start server
$serverPid = (int) trim((string) shell_exec(
    "nohup {$phpBin} -S 127.0.0.1:8765 -t {$projectRoot}/public > /tmp/e2e-server.log 2>&1 & echo \$!"
));
echo "Server PID: {$serverPid}\n";

// Wait for it to come up
$ready = false;
for ($i = 0; $i < 30; $i++) {
    $code = (int) @shell_exec("curl -s -o /dev/null -w '%{http_code}' http://127.0.0.1:8765/ 2>/dev/null");
    if ($code === 200) { $ready = true; break; }
    usleep(200_000);
}
check($ready, 'Dev server is reachable on http://127.0.0.1:8765/');

if (!$ready) {
    echo "Server not ready. Log:\n" . file_get_contents('/tmp/e2e-server.log') . "\n";
    exit(1);
}

// === Helpers ===
function curlGet(string $url, string $cookieFile = '/tmp/e2e-cookies.txt'): array
{
    $cmd = "curl -sS -c {$cookieFile} -b {$cookieFile} -w '\\n%{http_code}|%{size_download}' {$url}";
    $out = (string) shell_exec($cmd);
    $lines = explode("\n", $out);
    $meta = array_pop($lines);
    [$code, $size] = explode('|', $meta);
    return ['body' => implode("\n", $lines), 'code' => (int) $code, 'size' => (int) $size];
}

function curlPost(string $url, array $data, string $cookieFile = '/tmp/e2e-cookies.txt'): array
{
    $fields = [];
    foreach ($data as $k => $v) {
        $fields[] = '--data-urlencode';
        $fields[] = escapeshellarg("{$k}={$v}");
    }
    $fieldsStr = implode(' ', $fields);
    $cmd = "curl -sS -c {$cookieFile} -b {$cookieFile} -w '\\n%{http_code}|%{size_download}|%{redirect_url}' {$fieldsStr} {$url}";
    $out = (string) shell_exec($cmd);
    $lines = explode("\n", $out);
    $meta = array_pop($lines);
    $parts = explode('|', $meta);
    return [
        'body' => implode("\n", $lines),
        'code' => (int) ($parts[0] ?? 0),
        'size' => (int) ($parts[1] ?? 0),
        'redirect' => $parts[2] ?? '',
    ];
}

function extractCsrf(string $html): string
{
    if (preg_match('/name="_csrf" value="([a-f0-9]{64})"/', $html, $m)) {
        return $m[1];
    }
    return '';
}

// === Test 1: Home page loads with seeded posts ===
$home = curlGet('http://127.0.0.1:8765/');
check($home['code'] === 200, "GET / returns 200 (got {$home['code']})");
check(str_contains($home['body'], 'EDA Blog'), 'Home page contains brand name');
check(str_contains($home['body'], 'معماری رویدادمحور'), 'Home page shows first seed post');
check(str_contains($home['body'], 'PHP بدون وابستگی'), 'Home page shows second seed post');

// === Test 2: Login page renders ===
$login = curlGet('http://127.0.0.1:8765/login');
check($login['code'] === 200, "GET /login returns 200 (got {$login['code']})");
$csrf = extractCsrf($login['body']);
check(strlen($csrf) === 64, "CSRF token present on login page (len=" . strlen($csrf) . ")");

// === Test 3: Login succeeds ===
$result = curlPost('http://127.0.0.1:8765/login', [
    '_csrf'    => $csrf,
    'email'    => 'admin@example.com',
    'password' => 'ChangeMe!2026',
]);
check($result['code'] === 302, "Login POST returns 302 redirect (got {$result['code']})");
check(str_contains($result['redirect'] ?? '', '/admin'), 'Login redirects to /admin');

// === Test 4: Admin dashboard accessible ===
$admin = curlGet('http://127.0.0.1:8765/admin');
check($admin['code'] === 200, "GET /admin returns 200 after login (got {$admin['code']})");
check(str_contains($admin['body'], 'داشبورد مدیریت'), 'Admin dashboard renders');
check(str_contains($admin['body'], 'رویدادهای اخیر'), 'Admin dashboard shows events section');

// === Test 5: Create a new published post (triggers PostCreated + PostPublished) ===
$form = curlGet('http://127.0.0.1:8765/admin/posts/new');
check($form['code'] === 200, "GET /admin/posts/new returns 200");
$csrf2 = extractCsrf($form['body']);
check(strlen($csrf2) === 64, 'CSRF token on post form');

$createResult = curlPost('http://127.0.0.1:8765/admin/posts', [
    '_csrf'   => $csrf2,
    'title'   => 'پست E2E آزمایشی',
    'excerpt' => 'خلاصه کوتاه پست E2E',
    'body'    => "# عنوان\n\nمتن پست آزمایشی برای تست E2E.\n\n- مورد اول\n- مورد دوم",
    'status'  => 'published',
]);
check($createResult['code'] === 302, "Create post returns 302 redirect (got {$createResult['code']})");
check(str_contains($createResult['redirect'] ?? '', '/post/'), 'Create redirects to /post/{slug}');

// === Test 6: Verify post was saved ===
$postPage = curlGet('http://127.0.0.1:8765/post/pst-e2e-azmayshy');
check($postPage['code'] === 200, "New post is reachable at its slug");
check(str_contains($postPage['body'], 'پست E2E آزمایشی'), 'New post title appears on its page');
check(str_contains($postPage['body'], '<h1') && str_contains($postPage['body'], 'عنوان</h1>'), 'Markdown body was rendered to HTML (heading now has id + anchor)');

// === Test 7: Post a comment (triggers CommentPosted) ===
$csrf3 = extractCsrf($postPage['body']);
$commentResult = curlPost('http://127.0.0.1:8765/post/pst-e2e-azmayshy/comment', [
    '_csrf'       => $csrf3,
    'author_name' => 'کاربر E2E',
    'body'        => 'این یک نظر آزمایشی از تست E2E است.',
]);
check($commentResult['code'] === 302, "Comment POST returns 302 (got {$commentResult['code']})");
check(str_contains($commentResult['redirect'] ?? '', '#comments'), 'Comment redirects to #comments anchor');

// === Test 8: Verify all events in EventStore ===
$db = new SQLite3($dbPath);
$events = [];
$res = $db->query('SELECT event_type FROM events ORDER BY id ASC');
while ($row = $res->fetchArray(SQLITE3_ASSOC)) {
    $events[] = $row['event_type'];
}
echo "\nRecorded events: " . implode(', ', $events) . "\n";

$expected = ['UserLoggedIn', 'PostPublished', 'PostCreated', 'CommentPosted'];
foreach ($expected as $evt) {
    check(in_array($evt, $events, true), "EventStore contains {$evt}");
}

// Comment activity (RateLimitHandler)
$caCount = (int) $db->querySingle('SELECT COUNT(*) FROM comment_activity');
check($caCount >= 1, "RateLimitHandler recorded comment_activity (count={$caCount})");

// Comment count on post
$commentCount = (int) $db->querySingle("SELECT COUNT(*) FROM comments WHERE post_id = (SELECT id FROM posts WHERE slug='pst-e2e-azmayshy')");
check($commentCount === 1, "Comment was saved (count={$commentCount})");

// === Test 9: Feed regenerated (cache file dropped) ===
// Trigger feed render
$feed = curlGet('http://127.0.0.1:8765/feed.xml');
check($feed['code'] === 200, "GET /feed.xml returns 200");
check(str_contains($feed['body'], '<?xml'), 'RSS feed is valid XML');
check(str_contains($feed['body'], 'پست E2E آزمایشی'), 'RSS feed includes the new post');

// Sitemap
$sm = curlGet('http://127.0.0.1:8765/sitemap.xml');
check($sm['code'] === 200, "GET /sitemap.xml returns 200");
check(str_contains($sm['body'], 'pst-e2e-azmayshy'), 'Sitemap includes new post slug');

// === Test 10: Logout flow ===
$csrfLogout = extractCsrf($admin['body']);
$logoutResult = curlPost('http://127.0.0.1:8765/logout', ['_csrf' => $csrfLogout]);
check($logoutResult['code'] === 302, "Logout POST returns 302");

// After logout, /admin should redirect to /login
$postLogoutAdmin = curlGet('http://127.0.0.1:8765/admin');
check($postLogoutAdmin['code'] === 302, "After logout, GET /admin redirects (got {$postLogoutAdmin['code']})");

// === Cleanup ===
exec("kill {$serverPid} 2>/dev/null");
@unlink($projectRoot . '/.env');
@unlink('/tmp/e2e-cookies.txt');

echo "\n--- E2E test summary ---\n";
echo "Passed: {$passes}\n";
echo "Failed: {$failures}\n";
exit($failures === 0 ? 0 : 1);
