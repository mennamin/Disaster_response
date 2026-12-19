<?php

 class create_user extends Controller
 {
     private $roles  = ['reporter', 'incident_management', 'department', 'admin'];
    private $shifts = ['day', 'night'];
      function index()
    {  
      
  
    $this->require_login('admin');

        if (empty($_SESSION['user_id'])) {
            header("Location: Disaster_response/Public/home");
            exit;
        }
        if ($_SESSION['role']  !== 'admin') {
            http_response_code(403);
            die("Access denied");
        }


        $errors = [];
        $user   = $this->load_model("user");

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {

         
            $firstname  = trim($_POST['FirstName'] ?? '');
            $lastname   = trim($_POST['LastName'] ?? '');
            $email      = strtolower(trim($_POST['Email'] ?? ''));
            $password   = $_POST['Psswd'] ?? '';
            $confirm    = $_POST['Confirm'] ?? '';
            $shift      = $_POST['shift_time'] ?? '';
            $role       = $_POST['Role'] ?? '';
            $birthdate  = $_POST['Birthdate'] ?? '';
            $gender     = $_POST['Gender'] ?? '';

      

            if ($firstname === '' || $lastname === '') {
                $errors[] = "First and last name are required.";
            }
            if (preg_match('/\d/', $firstname . $lastname)) {
                $errors[] = "Names cannot contain numbers.";
            }
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $errors[] = "Enter a valid email address.";
            }
            if (!in_array($role, $this->roles, true)) {
                $errors[] = "Invalid role.";
            }
            if (!in_array($shift, $this->shifts, true)) {
                $errors[] = "Invalid shift time.";
            }
            if (!in_array($gender, ['male', 'female'], true)) {
                $errors[] = "Invalid gender.";
            }
            if (strlen($password) < 8) {
                $errors[] = "Password must be at least 8 characters.";
            }
            if ($password !== $confirm) {
                $errors[] = "Passwords do not match.";
            }
            $d = DateTime::createFromFormat('Y-m-d', $birthdate);
            if (!$d || $d->format('Y-m-d') !== $birthdate) {
                $errors[] = "Invalid birth date.";
            }
            if (!$errors && $user->where('Email', $email)) {
                $errors[] = "That email already exists.";
            }

            if (!$errors) {
                $data = [
                    'FirstName'  => $firstname,
                    'LastName'   => $lastname,
                    'Email'      => $email,
                    'Psswd'      => password_hash($password, PASSWORD_DEFAULT),
                    'shift_time' => $shift,
                    'Role'       => $role,
                    'Birthdate'  => $birthdate,
                    'Gender'     => $gender,
                ];

                try {
                    $user->insert($data);
                      header("Location: Disaster_response/Public/admin_dashboard"); 
                    exit;
                } catch (PDOException $e) {
                    error_log($e->getMessage());
                    $errors[] = "Could not create the user.";
                }
            }
        }

        $this->view('create_user', [
            'errors' => $errors,
            'roles'  => $this->roles,
       
        ]);

    }
 } 
?>