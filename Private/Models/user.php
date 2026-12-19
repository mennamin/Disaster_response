
<?php

class user extends model
{
    protected $table ="users";
    protected $allowed_columns = [
         'FirstName','LastName','Email','Gender','Role','Birthdate','shift_time','Psswd'
    ];
}