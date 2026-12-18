
<?php

class database
{
    private $connection = null;

    private function connect()
    {
        if ($this->connection instanceof PDO) {
            return $this->connection;
        }

        $host = $_ENV['servername'] ?? '';
        $name = $_ENV['dbname'] ?? '';
        $user = $_ENV['username'] ?? '';
        $pass = $_ENV['password'] ?? '';

        if ($host === '' || $name === '') {
            throw new RuntimeException("Database configuration is missing.");
        }

        $this->connection = new PDO(
            "mysql:host=$host;dbname=$name;charset=utf8mb4",
            $user,
            $pass,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_OBJ
            ]
        );

        return $this->connection;
    }

    public function query($query, $data = [], $data_type = "object")
    {
        $connect = $this->connect();
        $statement = $connect->prepare($query);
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
