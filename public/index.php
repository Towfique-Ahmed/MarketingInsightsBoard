<?php

declare(strict_types=1);

$config = require __DIR__ . '/../config/config.php';

require_once __DIR__ . '/../src/Database.php';
require_once __DIR__ . '/../src/Api.php';
require_once __DIR__ . '/../src/helpers.php';

Database::init($config['db']);

// Resolve the request path relative to the app's base directory.
$uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$base = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
if ($base !== '' && strpos($uri, $base) === 0) {
    $uri = substr($uri, strlen($base));
}
$path = trim($uri, '/');
$segments = $path === '' ? [] : explode('/', $path);
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

// API routes.
if (($segments[0] ?? '') === 'api') {
    try {
        Database::migrate();
        (new Api())->handle($method, array_slice($segments, 1));
    } catch (Throwable $e) {
        $debug = $config['app']['debug'] ?? false;
        json_response([
            'error' => $debug ? $e->getMessage() : 'Server error',
            'trace' => $debug ? $e->getTraceAsString() : null,
        ], 500);
    }
    exit;
}

// Health check.
if (($segments[0] ?? '') === 'health') {
    try {
        Database::migrate();
        json_response(['status' => 'ok', 'driver' => Database::driver()]);
    } catch (Throwable $e) {
        json_response(['status' => 'error', 'message' => $e->getMessage()], 500);
    }
}

// Otherwise serve the single-page app shell.
try {
    Database::migrate();
} catch (Throwable $e) {
    // Surface a friendly setup message if the DB is not reachable yet.
    http_response_code(500);
    $msg = htmlspecialchars($e->getMessage(), ENT_QUOTES);
    echo "<!doctype html><meta charset=utf-8><title>Setup needed</title>"
        . "<body style='font-family:system-ui;max-width:640px;margin:80px auto;padding:24px;line-height:1.6'>"
        . "<h1>Database connection failed</h1>"
        . "<p>The app could not connect to the database. Check your <code>.env</code> / environment variables "
        . "(<code>DB_HOST</code>, <code>DB_DATABASE</code>, <code>DB_USERNAME</code>, <code>DB_PASSWORD</code>).</p>"
        . "<pre style='background:#f1f5f9;padding:12px;border-radius:8px;white-space:pre-wrap'>$msg</pre></body>";
    exit;
}

// Inject saved appearance settings server-side to avoid a flash of default theme.
$settings = [];
foreach (Database::pdo()->query('SELECT `key`, `value` FROM `app_settings`')->fetchAll() as $r) {
    $settings[$r['key']] = $r['value'];
}
$settings = array_merge(default_settings(), $settings);

require __DIR__ . '/app.php';
