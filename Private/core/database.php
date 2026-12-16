<?php

class database
{



   private function connect()
  {
   try
     {
    $conn = new PDO("mysql:host=$servername;dbname=$dbname", $username, $password);
  
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    echo "Connected successfully";
      } 
   catch(PDOException $e) 
      {
        echo "Connection failed: " . $e->getMessage();
      }
   }


    private function run($query ,$data=array())
    {
      
      $conn = $this->connect();
      $stm = $con->prepare($query);
      if ($stm)
        {
          $check = $stm->excecute();
        }
       
    }

    public function query()
    {

    }







}

