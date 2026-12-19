<?php 
class model extends database

{
  protected $table;
   protected $primary_key = 'ID'; 
  protected $allowed_columns = [];


    function __construct()
    {
        if (!property_exists($this ,'table'))
            {
                $this->table = $this::class ."s";
            }

    }
     protected function checkColumn($column)
    {
        if (!in_array($column, $this->allowed_columns, true)) {
            throw new InvalidArgumentException("Invalid column: $column");
        }
        return "$column";
    }  

    public function where($column,$value)
    {

        $query= "select * from $this->table where $column = :value";
        return $this->query($query,[

           'value'=>$value
           //to prevent sqli

        ]);
    }

    public function findAll()
    {
        $query ="select * from $this->table";
        return $this->query($query);
    }

    public function insert ( $data )
    {
        $data = array_intersect_key($data, array_flip($this->allowed_columns));

          if (empty($data)) {
        return false;
    }
          $keys =array_keys($data);
          $columns =implode(',',$keys);
          $values =':' . implode(',:',$keys);

          $query=("insert into $this->table ($columns) values ($values)");
          return $this->query($query,$data);
    }
     

   public function update($id, $data, $id_column = 'ID')
{
    
    $data = array_intersect_key($data, array_flip($this->allowed_columns));

    if (empty($data)) {
        return false;
    }

   
    $set = [];
    foreach (array_keys($data) as $key) {
        $set[] = "`$key` = :$key";
    }

    
    $data['__id'] = $id;

    $query = "update `{$this->table}` set " . implode(', ', $set) .
             " where `$id_column` = :__id";

    return $this->query($query, $data);
}

public function delete($id, $id_column = 'ID')
{
    $query = "delete from `{$this->table}` where `$id_column` = :__id";
    return $this->query($query, ['__id' => $id]);
}

public function findById($id)
{
    $query = "select * from `{$this->table}` where `{$this->primary_key}` = :id limit 1";
    $rows  = $this->query($query, ['id' => $id]);
    return $rows[0] ?? null;
}

}