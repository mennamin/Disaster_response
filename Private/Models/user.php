
<?php

class user extends model
{
    protected $table ="users";
    protected $allowed_columns = [
        'ID', 'FirstName','LastName','CreatedAt','URL_ID','Gender','Role','Birthdate','shift_time'
    ];
}