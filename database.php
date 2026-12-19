<?php
declare(strict_types=1);

/**
 * Database - single shared PDO connection for the whole application.
 *
 * Replaces the empty database.php. Credentials are read from a `.env` file in
 * the project root (never committed). Example .env:
 *
 *   DB_HOST=127.0.0.1
 *   DB_PORT=3306
 *   DB_NAME=disaster_response
 *   DB_USER=root
 *   DB_PASS=
 *
 * Defaults match a fresh XAMPP install, so the app also runs without a .env.
 */
class Database
{
    /** @var array<string, PDO> */
    private static array $connections = [];

    public static function config(): array
    {
        $env = self::readEnv(dirname(__DIR__, 2) . '/.env');

        return [
            'host' => $env['DB_HOST'] ?? '127.0.0.1',
            'port' => $env['DB_PORT'] ?? '3306',
            'name' => $env['DB_NAME'] ?? 'disaster_response',
            'user' => $env['DB_USER'] ?? 'root',
            'pass' => $env['DB_PASS'] ?? '',
        ];
    }

    public static function connection(?string $databaseName = null): PDO
    {
        $cfg = self::config();
        $name = $databaseName ?? $cfg['name'];

        if (!isset(self::$connections[$name])) {
            $dsn = sprintf(
                'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
                $cfg['host'],
                $cfg['port'],
                $name
            );

            self::$connections[$name] = new PDO($dsn, $cfg['user'], $cfg['pass'], [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                // Kept ON because ResourceSupplyRep::adjustAvailable() repeats a named parameter.
                PDO::ATTR_EMULATE_PREPARES => true,
            ]);
        }

        return self::$connections[$name];
    }

    private static function readEnv(string $file): array
    {
        if (!is_file($file)) {
            return [];
        }

        $lines = file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if ($lines === false) {
            return [];
        }

        $vars = [];
        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '' || $line[0] === '#' || strpos($line, '=') === false) {
                continue;
            }
            [$key, $value] = explode('=', $line, 2);
            $vars[trim($key)] = trim(trim($value), "\"'");
        }

        return $vars;
    }
}
