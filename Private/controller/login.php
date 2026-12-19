<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
?> 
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

                $base = "/Disaster_response/Public/";

                $routes = [
                    'admin'              => 'admin_dashboard',
                    'incident_managment' => 'manager_dashboard',
                    'reporter'           => 'reporter_dashboard',
                    'department'         => 'department_dashboard',
                ];

                $target = $routes[$row->Role] ?? null;

                if ($target === null) {
                    // Unknown role: don't leave them logged in with no destination
                    session_destroy();
                    $errors[] = "Your account has no valid role. Contact an administrator.";
                } else {
                    header("Location: " . $base . $target);
                    exit;
                }
            } else {
                $errors[] = "Invalid email or password.";
            }
        }

        $this->view('login', ['errors' => $errors]);
    }
}