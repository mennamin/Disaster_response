<?php

 class login extends Controller
 {

      function index()
    {
       
        $errors = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $email    = strtolower(trim($_POST['Email'] ?? ''));
            $password = $_POST['Psswd'] ?? '';

            $user = $this->load_model("user");
            $rows = $user->where('Email', $email);
            $row  = $rows[0] ?? null;

            if ($row && password_verify($password, $row->Psswd)) {
                session_regenerate_id(true);  
                $_SESSION['user_id'] = $row->id;
                $_SESSION['role']    = $row->Role;
                $_SESSION['name']    = $row->FirstName;

                header("Location: /Disaster_response/Public/create_user");
                exit;
            }

          
            $errors[] = "Invalid email or password.";
        }

        $this->view('login', ['errors' => $errors]);
   
    }

    
 } 
?>