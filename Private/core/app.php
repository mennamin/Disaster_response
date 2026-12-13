<?php
class App {
protected $controller ="home";
protected $method ="index";
protected $params = array();

public function __construct()
{
   
    
   $URL=$this->getURL();
  
   if (file_exists("../Private/controller/".$URL[0].".php"))//just for safety
    {
     $this->controller = strtolower($URL[0]);
      unset($URL[0]);
    }

    require "../Private/controller/".$this->controller.".php";
    
    $this->controller = new $this->controller();//this->controller is the variable 
    //and it changes depending on URL
     if (isset($URL[1]))
        {
         if (method_exists($this->controller,$URL[1]))
            {
           $this->method = strtolower($URL[1]) ;
           unset($URL[1]);
            }
       } 
       $URL= array_values($URL);
       $this->params=$URL;
        call_user_func_array([$this->controller,$this->method],$this->params);
}


private function getURL()
{
   
   $url =  preg_replace('/[^A-Za-z0-9\-\/!_]/', '', $_GET["url"]);
    if ($url ==="")
        {
            $url ="home";
        }
     return explode("/", trim($url, '/') );
}





}

?>