<?php

 class home extends Controller
 {
    function __construct()
    {
    echo "i am constructor of home ";
    }

      function index()
    {
       
      echo $this->view('home');
   
    }
 } 
?>