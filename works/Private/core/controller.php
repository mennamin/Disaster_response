<?php

class Controller
{
 public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_set_cookie_params([
                'lifetime' => 0,                       
                'path'     => '/',
                'secure'   => !empty($_SERVER['HTTPS']), 
                'httponly' => true,                  
                'samesite' => 'Lax',
            ]);
            session_start();
        }
    }
     
     public function require_login($roles = null)
{
    if (empty($_SESSION['user_id'])) {
        header("Location: /Disaster_response/Public/login");
        exit;
    }

    if ($roles !== null) {
        $roles = (array) $roles; 

        if (!in_array($_SESSION['role'] ?? null, $roles, true)) {
            http_response_code(403);
            die("Access denied");
        }
    }
}
    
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
           require_once ("../Private/Models/".$model.".php");
            return $model = new $model();
        }
        return false;

    }
     

    


}

