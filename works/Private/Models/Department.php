<?php


class Department extends model
{
    public $id;
    public $name;

    public static function fromRow($row)
    {
        $department = new Department();
        $department->id = (int)$row['id'];
        $department->name = $row['name'];
        return $department;
    }

    public function toArray()
    {
        return array('id' => $this->id, 'name' => $this->name);
    }

    

    
    private static function rows($sql, $values = array())
    {
        $db = new database();
        $result = $db->query($sql, $values, 'assoc');
        if ($result === false) {
            return array();
        }
        return $result;
    }

    public static function findAll()
    {
        $list = array();
        foreach (Department::rows('SELECT * FROM departments ORDER BY name') as $row) {
            $list[] = Department::fromRow($row);
        }
        return $list;
    }

    public static function findById($id)
    {
        $rows = Department::rows('SELECT * FROM departments WHERE id = ?', array((int)$id));
        if (count($rows) == 0) {
            return null;
        }
        return Department::fromRow($rows[0]);
    }

    public static function findByName($name)
    {
        $rows = Department::rows('SELECT * FROM departments WHERE name = ?', array($name));
        if (count($rows) == 0) {
            return null;
        }
        return Department::fromRow($rows[0]);
    }

    
    public static function create($department)
    {
        Department::rows('INSERT INTO departments (name) VALUES (?)', array($department->name));
    }
}