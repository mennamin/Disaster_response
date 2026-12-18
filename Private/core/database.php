
<?php

class database
{
    private $connection = null;

    private function connect(): PDO
    {
        if ($this->connection instanceof PDO) {
            return $this->connection;
        }

        $host = $_ENV['servername'] ?? $_SERVER['servername'] ?? getenv('servername') ?: '';
        $name = $_ENV['dbname'] ?? $_SERVER['dbname'] ?? getenv('dbname') ?: '';
        $user = $_ENV['username'] ?? $_SERVER['username'] ?? getenv('username') ?: '';
        $pass = $_ENV['password'] ?? $_SERVER['password'] ?? getenv('password') ?: '';

        if ($host === '' || $name === '') {
            throw new RuntimeException(
                "Database configuration is missing. Check your .env file."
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
        $connection = $this->connect();
        $statement = $connection->prepare($query);
        $statement->execute($data);

        if ($statement->columnCount() > 0) {
            if ($data_type === "object") {
                $result = $statement->fetchAll(PDO::FETCH_OBJ);
            } else {
                $result = $statement->fetchAll(PDO::FETCH_ASSOC);
            }

            return count($result) > 0 ? $result : false;
        }

        return true;
    }

    public function lastId()
    {
        return $this->connect()->lastInsertId();
    }
}
