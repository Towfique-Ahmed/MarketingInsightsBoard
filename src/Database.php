<?php

require_once __DIR__ . '/entities.php';

/**
 * Thin PDO wrapper that connects to MySQL or SQLite and creates the schema
 * from the entity registry. Dialect differences are confined to this class.
 */
class Database
{
    private static ?PDO $pdo = null;
    private static array $config = [];

    public static function init(array $dbConfig): void
    {
        self::$config = $dbConfig;
    }

    public static function driver(): string
    {
        return self::$config['driver'] ?? 'mysql';
    }

    public static function pdo(): PDO
    {
        if (self::$pdo instanceof PDO) {
            return self::$pdo;
        }

        $c = self::$config;
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];

        if (($c['driver'] ?? 'mysql') === 'sqlite') {
            $path = $c['sqlite_path'];
            $dir = dirname($path);
            if (!is_dir($dir)) {
                @mkdir($dir, 0775, true);
            }
            self::$pdo = new PDO('sqlite:' . $path, null, null, $options);
            self::$pdo->exec('PRAGMA foreign_keys = ON');
        } else {
            $dsn = sprintf(
                'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
                $c['host'],
                $c['port'],
                $c['database']
            );
            self::$pdo = new PDO($dsn, $c['username'], $c['password'], $options);
        }

        return self::$pdo;
    }

    private static function sqlType(string $type): string
    {
        $isSqlite = self::driver() === 'sqlite';
        switch ($type) {
            case 'int':
                return 'INTEGER';
            case 'float':
            case 'percent':
                return $isSqlite ? 'REAL' : 'DOUBLE';
            case 'textarea':
                return 'TEXT';
            case 'date':
                return 'VARCHAR(20)';
            default: // text, url, select
                return $isSqlite ? 'TEXT' : 'VARCHAR(1024)';
        }
    }

    private static function defaultClause(array $field): string
    {
        $type = $field['type'];
        if (in_array($type, ['int', 'float', 'percent'], true)) {
            return 'DEFAULT 0';
        }
        if (isset($field['default'])) {
            return "DEFAULT '" . str_replace("'", "''", (string) $field['default']) . "'";
        }
        if ($type === 'textarea') {
            return self::driver() === 'sqlite' ? "DEFAULT ''" : '';
        }
        return "DEFAULT ''";
    }

    /** Create all tables if they do not yet exist, then seed default settings. */
    public static function migrate(): void
    {
        $pdo = self::pdo();
        $isSqlite = self::driver() === 'sqlite';
        $pk = $isSqlite
            ? 'id INTEGER PRIMARY KEY AUTOINCREMENT'
            : 'id INT AUTO_INCREMENT PRIMARY KEY';
        $tableSuffix = $isSqlite ? '' : ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4';

        foreach (entity_definitions() as $def) {
            $cols = [$pk];
            foreach ($def['fields'] as $f) {
                $cols[] = sprintf('`%s` %s %s', $f['name'], self::sqlType($f['type']), self::defaultClause($f));
            }
            if (!empty($def['periodic'])) {
                $cols[] = '`month` INTEGER DEFAULT NULL';
                $cols[] = '`year` INTEGER DEFAULT NULL';
            }
            $cols[] = '`created_at` VARCHAR(25)';
            $sql = sprintf(
                'CREATE TABLE IF NOT EXISTS `%s` (%s)%s',
                $def['table'],
                implode(', ', $cols),
                $tableSuffix
            );
            $pdo->exec($sql);
        }

        // Monthly overview (one row per month/year).
        $ovCols = [$pk, '`month` INTEGER NOT NULL', '`year` INTEGER NOT NULL'];
        foreach (monthly_overview_fields() as $f) {
            $ovCols[] = sprintf('`%s` %s DEFAULT 0', $f['name'], self::sqlType($f['type']));
        }
        $ovCols[] = '`notes` TEXT';
        $ovCols[] = '`created_at` VARCHAR(25)';
        $ovCols[] = '`updated_at` VARCHAR(25)';
        $ovCols[] = 'UNIQUE(`month`, `year`)';
        $pdo->exec(sprintf('CREATE TABLE IF NOT EXISTS `monthly_overview` (%s)%s', implode(', ', $ovCols), $tableSuffix));

        // Settings key/value store.
        $pdo->exec(sprintf(
            'CREATE TABLE IF NOT EXISTS `app_settings` (`key` VARCHAR(100) PRIMARY KEY, `value` TEXT)%s',
            $tableSuffix
        ));

        // Seed defaults without overwriting user changes.
        $ins = $pdo->prepare('INSERT INTO `app_settings` (`key`, `value`) VALUES (:k, :v)');
        $existing = $pdo->query('SELECT `key` FROM `app_settings`')->fetchAll(PDO::FETCH_COLUMN);
        foreach (default_settings() as $k => $v) {
            if (!in_array($k, $existing, true)) {
                $ins->execute([':k' => $k, ':v' => $v]);
            }
        }
    }
}
