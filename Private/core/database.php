
<?php
declare(strict_types=1);

ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
error_reporting(E_ALL);

class database
{
    private ?PDO $connection = null;

    private function connect(): PDO
    {
        if ($this->connection instanceof PDO) {
            return $this->connection;
        }

        $envPath = dirname(__DIR__, 2) . '/.env';
        $config = [];

        if (is_file($envPath)) {
            $parsed = parse_ini_file(
                $envPath,
                false,
                INI_SCANNER_RAW
            );

            if ($parsed === false) {
                throw new RuntimeException(
                    'Unable to read the .env file.'
                );
            }

            $config = $parsed;
        }

        $host = $config['servername'] ?? getenv('servername') ?: '';
        $name = $config['dbname'] ?? getenv('dbname') ?: '';
        $user = $config['username'] ?? getenv('username') ?: '';
        $pass = $config['password'] ?? getenv('password') ?: '';

        if ($host === '' || $name === '') {
            throw new RuntimeException(
                'Database configuration is missing. Check your .env file.'
            );
        }

        $this->connection = new PDO(
            "mysql:host={$host};dbname={$name};charset=utf8mb4",
            $user,
            $pass,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_OBJ,
                PDO::ATTR_EMULATE_PREPARES => false
            ]
        );

        return $this->connection;
    }

    public function getConnection(): PDO
    {
        return $this->connect();
    }

    public function query($query, $data = [], $data_type = "object")
    {
        $statement = $this->connect()->prepare($query);
        $statement->execute($data);

        if ($statement->columnCount() > 0) {
            $result = ($data_type === "object")
                ? $statement->fetchAll(PDO::FETCH_OBJ)
                : $statement->fetchAll(PDO::FETCH_ASSOC);

            return count($result) > 0 ? $result : false;
        }

        return true;
    }

    public function value($query, $data = [])
    {
        $statement = $this->connect()->prepare($query);
        $statement->execute($data);

        return $statement->fetchColumn();
    }

    public function lastId()
    {
        return $this->connect()->lastInsertId();
    }
}
