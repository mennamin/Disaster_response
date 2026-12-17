<?php


class Department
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

    

    public static function findAll()
    {
        $db = new database();
        $list = array();
        foreach ($db->query('SELECT * FROM departments ORDER BY name') as $row) {
            $list[] = Department::fromRow($row);
        }
        return $list;
    }

    public static function findById($id)
    {
        $db = new database();
        $rows = $db->query('SELECT * FROM departments WHERE id = ?', array((int)$id));
        if (count($rows) == 0) {
            return null;
        }
        return Department::fromRow($rows[0]);
    }

    public static function findByName($name)
    {
        $db = new database();
        $rows = $db->query('SELECT * FROM departments WHERE name = ?', array($name));
        if (count($rows) == 0) {
            return null;
        }
        return Department::fromRow($rows[0]);
    }

    
    public static function create($department)
    {
        $db = new database();
        $db->query('INSERT INTO departments (name) VALUES (?)', array($department->name));
        return $db->lastId();
    }
}