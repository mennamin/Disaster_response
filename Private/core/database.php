
<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

?>


<?php


class database
{

   private function connect()
  {
  
   try
     {
    $host = $_ENV['servername'];
    $name = $_ENV['dbname'];
    $user = $_ENV['username'];
    $pass = $_ENV['password'];
    $conn = new PDO("mysql:host=$host;dbname=$name;charset=utf8mb4",$user,$pass);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
      } 
   catch(PDOException $e) 
      {
        echo "Connection failed: " . $e->getMessage();
      }

       return $conn;
   }


   
   public function query($query ,$data=array(),$data_type="object")
    {
      
      $connect = $this->connect();
     $stm = $connect->prepare($query);
        
      if (!$stm)
        {
          return false;
        }
      
       if (!$stm->execute($data)) 
        {
          return false;
        } 

        if ($data_type=="object")
          {
              $result = $stm->fetchAll(PDO::FETCH_OBJ);
          }
        else
          {
            $result = $stm->fetchAll(PDO::FETCH_ASSOC);
          }  
         
          if (is_array($data) && count($result)>0)
            {
               return $result;
            }
            else
              {
                return false;
              }
    }

















    
}

