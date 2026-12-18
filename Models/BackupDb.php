<?php
// Models/BackupDb.php
// Connection helper for the backup request / audit log classes.
// Uses the team's Database::getConnection() if it exists; otherwise falls back to the
// XAMPP defaults (localhost, user root, no password, database datasetp).
// To change the fallback database name, edit the DSN below.

class BackupDb
{
    private static ?PDO $pdo = null;
    private static array $tables = [];

    public static function get(): PDO
    {
        if (self::$pdo === null) {
            if (class_exists('Database') && method_exists('Database', 'getConnection')) {
                $pdo = Database::getConnection();
            } else {
                $pdo = new PDO('mysql:host=localhost;dbname=datasetp;charset=utf8mb4', 'root', '');
            }
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
            self::$pdo = $pdo;
        }
        return self::$pdo;
    }

    public static function tableExists(string $name): bool
    {
        if (!isset(self::$tables[$name])) {
            $pdo = self::get();
            $stmt = $pdo->query('SHOW TABLES LIKE ' . $pdo->quote($name));
            self::$tables[$name] = $stmt->fetchColumn() !== false;
        }
        return self::$tables[$name];
    }
}
