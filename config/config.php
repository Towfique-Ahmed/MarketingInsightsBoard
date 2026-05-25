<?php
/**
 * Application configuration.
 *
 * Values are read from environment variables (set these in the xCloud panel),
 * falling back to a .env file (searched in several common locations), then to
 * built-in defaults.
 */

if (!function_exists('env')) {
    /** Candidate locations for the .env file, ordered by preference. */
    function env_candidate_paths(): array
    {
        $paths = [
            dirname(__DIR__) . '/.env',            // application root (recommended)
            dirname(__DIR__) . '/public/.env',     // inside the web root (common mistake, still honored)
        ];
        if (!empty($_SERVER['DOCUMENT_ROOT'])) {
            $docroot = rtrim($_SERVER['DOCUMENT_ROOT'], '/');
            $paths[] = $docroot . '/.env';
            $paths[] = dirname($docroot) . '/.env';
        }
        $cwd = getcwd();
        if ($cwd) {
            $paths[] = $cwd . '/.env';
        }
        return array_values(array_unique($paths));
    }

    /** Load the first readable .env file, recording diagnostics in $GLOBALS. */
    function env_bootstrap(): void
    {
        if (!empty($GLOBALS['__ENV_BOOTSTRAPPED'])) {
            return;
        }
        $GLOBALS['__ENV_BOOTSTRAPPED'] = true;
        $GLOBALS['__ENV_DIAG'] = ['checked' => [], 'loaded' => null];

        foreach (env_candidate_paths() as $file) {
            $readable = is_readable($file);
            $GLOBALS['__ENV_DIAG']['checked'][] = ['path' => $file, 'readable' => $readable];
            if (!$readable || $GLOBALS['__ENV_DIAG']['loaded'] !== null) {
                continue;
            }
            foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
                $line = trim($line);
                if ($line === '' || $line[0] === '#') {
                    continue;
                }
                $pos = strpos($line, '=');
                if ($pos === false) {
                    continue;
                }
                $name = trim(substr($line, 0, $pos));
                $value = trim(substr($line, $pos + 1));
                if (strlen($value) >= 2 && ($value[0] === '"' || $value[0] === "'") && substr($value, -1) === $value[0]) {
                    $value = substr($value, 1, -1);
                }
                if (getenv($name) === false) {
                    putenv("$name=$value");
                    $_ENV[$name] = $value;
                }
            }
            $GLOBALS['__ENV_DIAG']['loaded'] = $file;
        }
    }

    /**
     * Read an environment variable with a fallback default.
     * Checks getenv(), then $_ENV / $_SERVER (PHP-FPM with clear_env hides
     * variables from getenv() but exposes them via the superglobals).
     */
    function env(string $key, $default = null)
    {
        env_bootstrap();
        $value = getenv($key);
        if ($value === false || $value === '') {
            if (isset($_ENV[$key]) && $_ENV[$key] !== '') {
                return $_ENV[$key];
            }
            if (isset($_SERVER[$key]) && $_SERVER[$key] !== '') {
                return $_SERVER[$key];
            }
            return $default;
        }
        return $value;
    }
}

$config = [
    // Database connection. driver: 'mysql' (production / xCloud) or 'sqlite' (local dev).
    'db' => [
        'driver'   => env('DB_CONNECTION', 'mysql'),
        'host'     => env('DB_HOST', '127.0.0.1'),
        'port'     => (int) env('DB_PORT', 3306),
        'database' => env('DB_DATABASE', 'marketing_insights'),
        'username' => env('DB_USERNAME', 'root'),
        'password' => env('DB_PASSWORD', ''),
        // Used only when driver = sqlite
        'sqlite_path' => env('DB_SQLITE_PATH', dirname(__DIR__) . '/storage/database.sqlite'),
    ],

    'app' => [
        'name'  => env('APP_NAME', 'Marketing Insights Board'),
        'debug' => filter_var(env('APP_DEBUG', 'false'), FILTER_VALIDATE_BOOLEAN),
    ],
];

// Diagnostics for the setup error page (no secrets included).
$config['diagnostics'] = [
    'env' => $GLOBALS['__ENV_DIAG'] ?? ['checked' => [], 'loaded' => null],
];

return $config;
