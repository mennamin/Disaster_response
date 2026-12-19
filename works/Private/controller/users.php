<?php

class users extends Controller
{
    private $base = '/Disaster_response/Public/';

  
    private $roles = [
        'reporter'           => 'Reporter',
        'incident_managment' => 'Incident Manager',
        'department'         => 'Department',
        'admin'              => 'Admin',
    ];

 
    function index()
    {
        $me = $this->requireAdmin();

        $users = $this->load_model('user')->findAll();
        foreach ($users as $u) {
            unset($u->Psswd);
        }

        $message = $_SESSION['message'] ?? null;
        unset($_SESSION['message']);

        $this->view('users', [
            'me'      => $me,
            'users'   => $users,
            'roles'   => $this->roles,
            'message' => $message,
        ]);
    }

  
    function create()
    {
        $me     = $this->requireAdmin();
        $errors = [];
        $values = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $values = $_POST;
            [$data, $errors] = $this->validate($_POST, null);

            if (!$errors) {
                $this->load_model('user')->insert($data);
                $this->setMessage('User created.');
                $this->go('users');
            }
        }

        $this->showForm($me, null, $values, $errors);
    }

  
    function edit($id = 0)
    {
        $me    = $this->requireAdmin();
        $id    = (int)$id;
        $model = $this->load_model('user');
        $user  = $model->findById($id);

        if (!$user) {
            $this->setMessage('User not found.', 'error');
            $this->go('users');
        }

        $errors = [];
        $values = (array)$user;
        unset($values['Psswd']);

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $values = $_POST;
            [$data, $errors] = $this->validate($_POST, $id);

            if ($id === (int)$me->id && ($data['Role'] ?? '') !== $user->Role) {
                $errors[] = "You can't change your own role.";
            }

            if (!$errors) {
                $model->update($id, $data);

                if ($id === (int)$me->id) {
                    $_SESSION['name'] = $data['FirstName'];
                }

                $this->setMessage('User updated.');
                $this->go('users');
            }
        }

        $this->showForm($me, $id, $values, $errors);
    }
    
    private function validate(array $in, $skipId)
    {
        $errors = [];

        $data = [
            'FirstName'  => trim($in['FirstName'] ?? ''),
            'LastName'   => trim($in['LastName'] ?? ''),
            'Email'      => strtolower(trim($in['Email'] ?? '')),
            'Gender'     => $in['Gender'] ?? '',
            'Role'       => $in['Role'] ?? '',
            'Birthdate'  => trim($in['Birthdate'] ?? ''),
            'shift_time' => trim($in['shift_time'] ?? ''),
        ];
        $password = $in['Psswd'] ?? '';

        if ($data['FirstName'] === '' || $data['LastName'] === '') {
            $errors[] = 'First and last name are required.';
        }

        if (!filter_var($data['Email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Invalid email address.';
        } else {
            $rows = $this->load_model('user')->where('Email', $data['Email']);
            foreach ($rows ?: [] as $row) {
                if ($skipId === null || (int)$row->id !== (int)$skipId) {
                    $errors[] = 'That email is already used by another user.';
                    break;
                }
            }
        }

        if (!isset($this->roles[$data['Role']])) {
            $errors[] = 'Invalid role.';
        }

        if (!in_array($data['Gender'], ['Male', 'Female'], true)) {
            $errors[] = 'Please choose a gender.';
        }

        $date = DateTime::createFromFormat('Y-m-d', $data['Birthdate']);
        if (!$date || $date->format('Y-m-d') !== $data['Birthdate']) {
            $errors[] = 'Please enter a valid birth date.';
        }

        if ($data['shift_time'] === '') {
            $errors[] = 'Shift is required.';
        }

        if ($password === '') {
            if ($skipId === null) {
                $errors[] = 'Password is required.';
            }
        } elseif (strlen($password) < 8) {
            $errors[] = 'Password must be at least 8 characters.';
        } else {
            $data['Psswd'] = password_hash($password, PASSWORD_DEFAULT);
        }

        return [$data, $errors];
    }

    private function showForm($me, $id, $values, $errors)
    {
        $this->view('user_form', [
            'me'     => $me,
            'id'     => $id,
            'values' => $values,
            'errors' => $errors,
            'roles'  => $this->roles,
        ]);
    }

    // Only logged-in admins get through. Returns the current user.
    private function requireAdmin()
    {
        if (empty($_SESSION['user_id'])) {
            $this->go('login');
        }

        if (($_SESSION['role'] ?? '') !== 'admin') {
            http_response_code(403);
            exit('Access denied');
        }

        $me = $this->load_model('user')->findById($_SESSION['user_id']);

        if (!$me) {
            session_destroy();
            $this->go('login');
        }

        unset($me->Psswd);
        return $me;
    }

    private function setMessage($text, $type = 'ok')
    {
        $_SESSION['message'] = ['text' => $text, 'type' => $type];
    }

    private function go($path)
    {
        header('Location: ' . $this->base . $path);
        exit;
    }
}