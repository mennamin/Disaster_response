<?php

class Controller
{
    public function view($view,$data =array())
    {
        extract($data);
        if(file_exists("../Private/Views/".$view.".view.php"))
            {
                require ("../Private/Views/".$view.".view.php");
            }
            else
            {
                  require("../Private/Views/404.view.php");
            }
   
    }

 public function load_model($model)
    {

    if (file_exists("../Private/Models/".$model.".php"))
        {
           require ("../Private/Models/".$model.".php");
            return $model = new $model();
        }
        return false;

    }



}

