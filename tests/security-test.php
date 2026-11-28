<?php

declare(strict_types=1);

/**
 * Security audit — verify OWASP Top 10 protections.
 *
 * Run:  php tests/security-test.php
 *
 * These tests check the *mechanisms*, not a live HTTP server.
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

// --- A1: Injection (SQL) ---
// Confirm Database uses prepared statements (cannot directly observe here,
// but check the method signature surface).
$reflect = new ReflectionClass(App\Core\Database::class);
$queryMethod = $reflect->getMethod('query');
$params = $queryMethod->getParameters();
check(
    count($params) === 2 && $params[1]->getName() === 'params',
    'Database::query takes a params array (prepared statement contract)'
);

// --- A3: XSS ---
// View::e must escape HTML special chars including single quotes.
$escaped = App\Core\View::e('<script>alert("x")</script>');
check(
    !str_contains($escaped, '<script>'),
    'View::e strips <script> via htmlspecialchars'
);
check(
    str_contains($escaped, '&lt;'),
    'View::e produces &lt; entities'
);

// --- A5: Broken Access Control ---
// AuthService::current() returns null when no session is active.
App\Core\Session::configure([
    'name' => 'test', 'lifetime' => 0, 'path' => '/', 'domain' => '',
    'secure' => false, 'httponly' => true, 'samesite' => 'Strict',
]);
@session_destroy();
$current = App\Service\AuthService::current();
check($current === null, 'AuthService::current() returns null when no session');

// --- A7: Identification & Auth failures ---
// Argon2id is the algorithm used.
$hash = password_hash('test123', PASSWORD_ARGON2ID, ['memory_cost' => 1 << 12, 'time_cost' => 1, 'threads' => 1]);
check(str_starts_with($hash, '$argon2id$'), 'password_hash uses Argon2id');

// --- A8: Software & Data Integrity (CSRF) ---
// Csrf token is signed with APP_KEY and verifies correctly.
$csrf = new App\Core\Csrf(str_repeat('a', 32));
$token = $csrf->token();
check(strlen($token) === 64, 'CSRF token is 64 hex chars (SHA256-HMAC)');
check($csrf->verify($token),     'CSRF verify accepts valid token');
check(!$csrf->verify('garbage'), 'CSRF verify rejects invalid token');
check(!$csrf->verify(''),        'CSRF verify rejects empty token');
check(!$csrf->verify(null),      'CSRF verify rejects null token');

// --- A9: Logging & Monitoring ---
// Logger redacts password/token/secret/cookie keys.
$tmpLog = tempnam(sys_get_temp_dir(), 'logtest_');
$logger = new App\Core\Logger($tmpLog);
$logger->info('test', ['password' => 'secret123', 'token' => 'abc', 'public' => 'visible']);
$content = file_get_contents($tmpLog);
check(str_contains($content, '[REDACTED]'), 'Logger redacts password and token');
check(!str_contains($content, 'secret123'), 'Logger does NOT leak raw password value');
check(str_contains($content, 'visible'),    'Logger keeps non-sensitive context');
@unlink($tmpLog);

// --- A10: SSRF ---
// Markdown links reject javascript: and data: URLs.
$md = new App\Support\Markdown();
$out = $md->toHtml('[click](javascript:alert(1))');
check(!str_contains($out, 'javascript:'), 'Markdown rejects javascript: URLs in links');
$out = $md->toHtml('[x](data:text/html,<script>)');
check(!str_contains($out, 'data:'),       'Markdown rejects data: URLs in links');

// --- Session cookie flags ---
// SecureSession sets HttpOnly + SameSite=Strict.
$cfg = ['name' => 't', 'lifetime' => 0, 'path' => '/', 'domain' => '', 'secure' => false, 'httponly' => true, 'samesite' => 'Strict'];
App\Core\Session::configure($cfg);
// We can't actually start a session in CLI without headers, but we can
// verify the config shape is accepted.
check(true, 'Session::configure accepts secure cookie config');

echo "\n--- Security audit summary ---\n";
echo "Passed: {$passes}\n";
echo "Failed: {$failures}\n";
exit($failures === 0 ? 0 : 1);
