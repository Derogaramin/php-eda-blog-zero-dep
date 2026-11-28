<?php

declare(strict_types=1);

/**
 * Front controller — entry point for every HTTP request.
 *
 * Flow:
 *   1. Load .env if present (dev only)
 *   2. Boot autoloader
 *   3. Load config
 *   4. Configure session
 *   5. Register error handler
 *   6. Run migrations if database missing (zero-touch setup)
 *   7. Build container + wire subscribers
 *   8. Build router + register routes
 *   9. Dispatch request
 *
 * For production, set APP_KEY, APP_DEBUG=false, and serve via nginx+PHP-FPM
 * pointing the document root at this `public/` directory.
 *
 * @package App
 */

// === 1. Load .env (dev convenience — production uses real env vars) ===
$envFile = __DIR__ . '/../.env';
if (is_file($envFile)) {
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#')) {
            continue;
        }
        if (!str_contains($line, '=')) {
            continue;
        }
        [$key, $value] = explode('=', $line, 2);
        $key = trim($key);
        $value = trim($value);
        // Strip surrounding quotes
        if (strlen($value) >= 2 && $value[0] === '"' && $value[strlen($value) - 1] === '"') {
            $value = substr($value, 1, -1);
        }
        if (getenv($key) === false) {
            putenv("{$key}={$value}");
            $_ENV[$key] = $value;
        }
    }
}

// === 2. Boot autoloader ===
require __DIR__ . '/../src/Core/Autoloader.php';
$loader = new App\Core\Autoloader();
$loader->addNamespace('App\\', dirname(__DIR__) . '/src');
$loader->register();

// === 3. Load config ===
$config = new App\Core\Config(__DIR__ . '/../config/app.php');

// === 4. Configure session ===
App\Core\Session::configure([
    'name'      => (string) $config->get('session.name', 'eda_blog'),
    'lifetime'  => (int) $config->get('session.lifetime', 0),
    'path'      => (string) $config->get('session.path', '/'),
    'domain'    => (string) $config->get('session.domain', ''),
    'secure'    => (bool) $config->get('session.secure', false),
    'httponly'  => (bool) $config->get('session.httponly', true),
    'samesite'  => (string) $config->get('session.samesite', 'Strict'),
]);

// === 5. Error handler ===
$logger = new App\Core\Logger(
    dirname(__DIR__) . '/storage/logs/app.log',
    $config->get('app.debug') ? 'debug' : 'info'
);
$errHandler = new App\Core\ErrorHandler($logger, (bool) $config->get('app.debug'));
$errHandler->register();

// === 5b. Maintenance mode — short-circuit BEFORE container bootstrap ===
$maintenanceFlag = dirname(__DIR__) . '/storage/maintenance.flag';
if (is_file($maintenanceFlag) && !str_starts_with($_SERVER['REQUEST_URI'] ?? '/', '/assets/')) {
    http_response_code(503);
    header('Retry-After: 3600');
    header('Content-Type: text/html; charset=UTF-8');
    $appName = $config->get('app.name', 'EDA Blog');
    echo "<!doctype html><html lang=\"fa\" dir=\"rtl\"><head><meta charset=\"utf-8\">"
       . "<meta name=\"viewport\" content=\"width=device-width,initial-scale=1\">"
       . "<title>حالت تعمیر — {$appName}</title>"
       . "<style>body{font-family:sans-serif;background:#f4f1ea;color:#1d1d1f;text-align:center;padding:3rem}"
       . "h1{font-size:2rem}p{color:#6b6b70}</style></head><body>"
       . "<h1>🔧 در حال به‌روزرسانی</h1>"
       . "<p>سرور در حال تعمیر است. لطفاً بعداً دوباره تلاش کنید.</p>"
       . "<p><small>" . e(file_get_contents($maintenanceFlag) ?: '') . "</small></p>"
       . "</body></html>";
    exit(0);
}

// Helper for maintenance page (defined early since we don't autoload yet)
function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

// === 6. Build container ===
$container = new App\Core\Container();
$container->bind('config', $config);
require __DIR__ . '/../src/bootstrap.php';

// === 7. Ensure database exists and is migrated (Database factory resolves path) ===
$container->get(App\Core\Database::class);
$migrator = new App\Core\Migrator($container->get(App\Core\Database::class), dirname(__DIR__) . '/migrations');
$migrator->ensureTable();
$applied = $migrator->migrate();
if ($applied !== []) {
    $logger->info('Migrations applied: {list}', ['list' => implode(', ', $applied)]);
}

// === 8. Build router ===
$router = new App\Core\Router();
require __DIR__ . '/../src/routes.php';

// === 9. Dispatch ===
$request = App\Core\Request::fromGlobals();
App\Core\Session::start();

// Build the shared context that every handler receives: the CSRF signer
// (for form tokens + verification) and the current user (for nav rendering).
$ctx = [
    '_csrf'    => $container->get(App\Core\Csrf::class),
    'user'     => App\Service\AuthService::current(),
    'container' => $container,
    'request'  => $request,
];
$router->dispatch($request->method, $request->path, $ctx);
