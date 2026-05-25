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

    $db = $config['db'];
    $diag = $config['diagnostics']['env'] ?? ['checked' => [], 'loaded' => null];
    $loaded = $diag['loaded'] ? htmlspecialchars($diag['loaded'], ENT_QUOTES) : '<strong>none — no .env file was found</strong>';
    $rows = '';
    foreach ($diag['checked'] as $c) {
        $mark = $c['readable'] ? '✅ found' : '— not found';
        $rows .= '<li><code>' . htmlspecialchars($c['path'], ENT_QUOTES) . '</code> &nbsp; ' . $mark . '</li>';
    }
    $eff = sprintf(
        "driver:   %s\nhost:     %s\nport:     %d\ndatabase: %s\nusername: %s\npassword: %s",
        htmlspecialchars($db['driver'], ENT_QUOTES),
        htmlspecialchars($db['host'], ENT_QUOTES),
        $db['port'],
        htmlspecialchars($db['database'], ENT_QUOTES),
        htmlspecialchars($db['username'], ENT_QUOTES),
        $db['password'] === '' ? '(empty / not set)' : '(set, ' . strlen($db['password']) . ' chars)'
    );

    echo "<!doctype html><meta charset=utf-8><title>Setup needed</title>"
        . "<body style='font-family:system-ui;max-width:760px;margin:60px auto;padding:24px;line-height:1.6;color:#0f172a'>"
        . "<h1>Database connection failed</h1>"
        . "<p>The app could not connect to the database. The credentials actually in use are shown below — "
        . "if <code>username</code> is <code>root</code> and <code>password</code> is empty, your settings are not being read.</p>"
        . "<h3>MySQL error</h3>"
        . "<pre style='background:#fef2f2;padding:12px;border-radius:8px;white-space:pre-wrap'>$msg</pre>"
        . "<h3>Effective database settings</h3>"
        . "<pre style='background:#f1f5f9;padding:12px;border-radius:8px;white-space:pre-wrap'>$eff</pre>"
        . "<h3>.env file search</h3>"
        . "<p>Loaded from: $loaded</p>"
        . "<ul>$rows</ul>"
        . "<p style='color:#64748b'>Place a <code>.env</code> file at one of the &ldquo;not found&rdquo; paths above "
        . "(the first one is recommended), then reload. Alternatively set <code>DB_*</code> environment variables in the xCloud panel.</p>"
        . "</body>";
    exit;
}

// Inject saved appearance settings server-side to avoid a flash of default theme.
$settings = [];
foreach (Database::pdo()->query('SELECT `key`, `value` FROM `app_settings`')->fetchAll() as $r) {
    $settings[$r['key']] = $r['value'];
}
$settings = array_merge(default_settings(), $settings);

require __DIR__ . '/app.php';
