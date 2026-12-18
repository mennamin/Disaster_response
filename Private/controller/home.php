<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
?> 

<?php

 class home extends Controller
 {

      function index()
    {
 
    // $user->insert($arr);

     $data =$user->findAll();
     $this->view('home',['rows'=>$data]);
     
    }
 } 
?>