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
                  require ("../Private/Views/404.view.php");
            }
   
    }
}

