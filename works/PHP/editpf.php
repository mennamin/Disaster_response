
<?php

class editpf extends Controller
{
    private $base = '/Disaster_response/Public/';

    private $roles = [
        'reporter'           => 'Reporter',
        'incident_managment' => 'Incident Manager',
        'department'         => 'Department',
        'admin'              => 'Admin',
    ];

    public function index($id = 0)
    {
        $me = $this->requireAdmin();

        $id = (int)$id;

        $model = $this->load_model('user');
        $user = $model->findById($id);

        if (!$user) {
            $this->setMessage('User not found.', 'error');
            $this->go('users');
        }

        $errors = [];
        $values = (array)$user;

        unset($values['Psswd']);

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {

            $values = $_POST;

            $data = $this->validate($_POST, $id, $errors);

            // Prevent changing your own role.
            if (
                $id === (int)$me->id &&
                ($data['Role'] ?? '') !== $user->Role
            ) {
                $errors[] = "You cannot change your own role.";
            }

            if (!$errors) {

                $result = $model->update($id, $data);

                if ($result === false) {
                    $errors[] = 'Could not update the user.';
                } else {

                    if ($id === (int)$me->id) {
                        $_SESSION['name'] = $data['FirstName'];
                    }

                    $this->setMessage('User profile updated.');
                    $this->go('profile/' . $id);
                }
            }
        }

        $this->view('editpf', [
            'me'     => $me,
            'user'   => $user,
            'values' => $values,
            'errors' => $errors,
            'roles'  => $this->roles
        ]);
    }


    public function delete()
    {
        $me = $this->requireAdmin();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->go('users');
        }

        $id = (int)($_POST['id'] ?? 0);

        if ($id === (int)$me->id) {
            $this->setMessage(
                'You cannot delete your own account.',
                'error'
            );

            $this->go('users');
        }

        $model = $this->load_model('user');

        if (!$model->findById($id)) {
            $this->setMessage('User not found.', 'error');
            $this->go('users');
        }

        try {

            $result = $model->delete($id);

            if ($result === false) {
                $this->setMessage('Delete failed.', 'error');
            } else {
                $this->setMessage('User deleted successfully.');
            }

        } catch (Throwable $ex) {

            error_log($ex->getMessage());

            $this->setMessage(
                'This user cannot be deleted because other records depend on them.',
                'error'
            );
        }

        $this->go('users');
    }


    private function validate($in, $id, &$errors)
    {
        $data = [

            'FirstName' => trim($in['FirstName'] ?? ''),

            'LastName' => trim($in['LastName'] ?? ''),

            'Email' => strtolower(trim($in['Email'] ?? '')),

            'Gender' => $in['Gender'] ?? '',

            'Role' => $in['Role'] ?? '',

            'Birthdate' => trim($in['Birthdate'] ?? ''),

            'shift_time' => trim($in['shift_time'] ?? ''),

        ];

        $password = $in['Psswd'] ?? '';

        if ($data['FirstName'] === '' || $data['LastName'] === '') {
            $errors[] = 'First and last name are required.';
        }

        if (!filter_var($data['Email'], FILTER_VALIDATE_EMAIL)) {

            $errors[] = 'Invalid email address.';

        } else {

            $rows = $this->load_model('user')
                         ->where('Email', $data['Email']);

            foreach ($rows ?: [] as $row) {

                if ((int)$row->id !== (int)$id) {
                    $errors[] = 'This email is already used.';
                    break;
                }
            }
        }

        if (!isset($this->roles[$data['Role']])) {
            $errors[] = 'Invalid role.';
        }

        if (!in_array($data['Gender'], ['Male', 'Female'], true)) {
            $errors[] = 'Please choose a valid gender.';
        }

        $date = DateTime::createFromFormat(
            'Y-m-d',
            $data['Birthdate']
        );

        if (
            !$date ||
            $date->format('Y-m-d') !== $data['Birthdate']
        ) {
            $errors[] = 'Please enter a valid birth date.';
        }

        if ($data['shift_time'] === '') {
            $errors[] = 'Shift is required.';
        }

        // Password is optional when editing.
        if ($password !== '') {

            if (strlen($password) < 8) {

                $errors[] = 'Password must be at least 8 characters.';

            } else {

                $data['Psswd'] = password_hash(
                    $password,
                    PASSWORD_DEFAULT
                );
            }
        }

        return $data;
    }


    private function requireAdmin()
    {
        if (empty($_SESSION['user_id'])) {
            $this->go('login');
        }

        if (($_SESSION['role'] ?? '') !== 'admin') {
            http_response_code(403);
            exit('Access denied');
        }

        $me = $this->load_model('user')
                   ->findById($_SESSION['user_id']);

        if (!$me) {
            session_destroy();
            $this->go('login');
        }

        unset($me->Psswd);

        return $me;
    }


    private function setMessage($text, $type = 'ok')
    {
        $_SESSION['message'] = [
            'text' => $text,
            'type' => $type
        ];
    }


    private function go($path)
    {
        header('Location: ' . $this->base . $path);
        exit;
    }
}
