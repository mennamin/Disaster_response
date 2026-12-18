<?php 
class model extends database

{
  protected $table;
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
          $keys =array_keys($data);
          $columns =implode(',',$keys);
          $values =':' . implode(',:',$keys);

          $query=("insert into $this->table ($columns) values ($values)");
          return $this->query($query,$data);
    }

}