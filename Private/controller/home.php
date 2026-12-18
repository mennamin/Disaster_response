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
    $user = $this->load_model("user");



          /*  $arr['ID'] = '501';
          $arr['FirstName'] = 'Hana';
      $arr['LastName'] = 'Aevetba';
$arr['CreatedAt'] = '2025-12-17';
$arr['URL_ID'] = '3562';
$arr['Gender'] = 'female';
$arr['Role'] = 'incident_managment';
$arr['Birthdate'] = '2000-12-12';
$arr['shift_time'] = 'night';
     $user->insert($arr);
 */

   /*    $user->update(456, [
    'FirstName' => 'sunday',
    'LastName'  => 'monday',
]);
*/
    //   $user->delete(598695);
     $data =$user->findAll();
     $this->view('home',['rows'=>$data]);
     
    }
 } 
?>