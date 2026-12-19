<?php

class BackupDb extends model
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
