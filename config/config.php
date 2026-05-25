<?php
/**
 * Application configuration.
 *
 * Values are read from environment variables (set these in the xCloud panel),
 * falling back to a local .env file in the project root, then to defaults.
 */

if (!function_exists('env')) {
    /**
     * Read an environment variable with a fallback default.
     * On first call, loads a .env file from the project root if present.
     */
    function env(string $key, $default = null)
    {
        static $loaded = false;
        if (!$loaded) {
            $loaded = true;
            $envFile = dirname(__DIR__) . '/.env';
            if (is_readable($envFile)) {
                foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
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
                    if (strlen($value) >= 2 && ($value[0] === '"' || $value[0] === "'")) {
                        $value = substr($value, 1, -1);
                    }
                    if (getenv($name) === false) {
                        putenv("$name=$value");
                        $_ENV[$name] = $value;
                    }
                }
            }
        }
        $value = getenv($key);
        if ($value === false || $value === '') {
            // Some SAPIs (notably PHP-FPM with clear_env) expose variables via
            // the superglobals but not getenv(), so check those too.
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

return [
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
