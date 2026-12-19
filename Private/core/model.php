
<?php

class model extends database
{
    protected $table;
    protected $primary_key = 'ID';
    protected $allowed_columns = [];

    public function __construct()
    {
        if (!isset($this->table)) {
            $this->table = $this::class . "s";
        }
    }

    protected function checkColumn($column)
    {
        if (!in_array($column, $this->allowed_columns, true)) {
            throw new InvalidArgumentException("Invalid column: $column");
        }

        return "`$column`";
    }

    public function where($column, $value)
    {
        $column = $this->checkColumn($column);

        $query = "SELECT * FROM `{$this->table}` WHERE $column = :value";

        return $this->query($query, [
            'value' => $value
        ]);
    }

    public function findAll()
    {
        $query = "SELECT * FROM `{$this->table}`";

        return $this->query($query);
    }

    public function insert($data)
    {
        $data = array_intersect_key(
            $data,
            array_flip($this->allowed_columns)
        );

        if (empty($data)) {
            return false;
        }

        $keys = array_keys($data);

        $columns = implode(',', array_map(
            fn($key) => "`$key`",
            $keys
        ));

        $values = ':' . implode(',:', $keys);

        $query = "INSERT INTO `{$this->table}` ($columns)
                  VALUES ($values)";

        return $this->query($query, $data);
    }

    public function update($id, $data, $id_column = 'ID')
    {
        $data = array_intersect_key(
            $data,
            array_flip($this->allowed_columns)
        );

        if (empty($data)) {
            return false;
        }

        $set = [];

        foreach (array_keys($data) as $key) {
            $set[] = "`$key` = :$key";
        }

        $data['__id'] = $id;

        $query = "UPDATE `{$this->table}` SET "
               . implode(', ', $set)
               . " WHERE `$id_column` = :__id";

        return $this->query($query, $data);
    }

    public function delete($id, $id_column = 'ID')
    {
        $query = "DELETE FROM `{$this->table}`
                  WHERE `$id_column` = :__id";

        return $this->query($query, [
            '__id' => $id
        ]);
    }

    public function findById($id)
    {
        $query = "SELECT * FROM `{$this->table}`
                  WHERE `{$this->primary_key}` = :id LIMIT 1";

        $rows = $this->query($query, [
            'id' => $id
        ]);

        return $rows[0] ?? null;
    }
}
