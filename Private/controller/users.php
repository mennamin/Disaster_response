<?php
// The users page (admin only).
//   GET  /users           the page
//   GET  /users/all       the list of users as JSON
//   POST /users/remove    delete one user (the page sends {"id": 5})
// The users come from the user model (Private/Models/user.php, Menna's file). We only use it.

class users extends Controller
{
    function index()
    {
        echo $this->view('users');
    }

    private function respond($data, $code = 200)
    {
        http_response_code($code);
        header('Content-Type: application/json');
        echo json_encode($data);
    }

    // true only for a logged in admin
    private function isAdmin()
    {
        return !empty($_SESSION['user_id']) && isset($_SESSION['role']) && $_SESSION['role'] == 'admin';
    }

    // GET: all users (never the password).
    public function all()
    {
        if (!$this->isAdmin()) {
            return $this->respond(array('ok' => false, 'error' => 'You are not allowed to do this.'), 403);
        }
        try {
            $model = $this->load_model('user');
            $rows = $model->findAll();
            if ($rows === false) {
                $rows = array();
            }
            $list = array();
            foreach ($rows as $row) {
                // the id column is written ID or id depending on the migration, so check both
                $id = 0;
                if (isset($row->id)) { $id = (int)$row->id; }
                elseif (isset($row->ID)) { $id = (int)$row->ID; }

                $started = '';
                if (isset($row->CreatedAt) && $row->CreatedAt) {
                    $started = substr($row->CreatedAt, 0, 7);   // 2026-12
                }
                $list[] = array(
                    'id' => $id,
                    'name' => trim($row->FirstName . ' ' . $row->LastName),
                    'email' => isset($row->Email) ? $row->Email : '',
                    'role' => $row->Role,
                    'started' => $started
                );
            }
            $this->respond(array('ok' => true, 'users' => $list));
        } catch (Exception $e) {
            error_log('Users error: ' . $e->getMessage());
            $this->respond(array('ok' => false, 'error' => 'Something went wrong. Please try again.'), 500);
        }
    }

    // POST: delete one user.
    public function remove()
    {
        if (!$this->isAdmin()) {
            return $this->respond(array('ok' => false, 'error' => 'You are not allowed to do this.'), 403);
        }
        $body = json_decode(file_get_contents('php://input'), true);
        $id = 0;
        if (is_array($body) && isset($body['id'])) {
            $id = (int)$body['id'];
        }
        if ($id <= 0) {
            return $this->respond(array('ok' => false, 'error' => 'User not found.'), 400);
        }
        if ($id == (int)$_SESSION['user_id']) {
            return $this->respond(array('ok' => false, 'error' => 'You cannot delete your own account.'), 400);
        }
        try {
            $model = $this->load_model('user');
            $found = $model->where('ID', $id);
            if (!$found) {
                return $this->respond(array('ok' => false, 'error' => 'User not found.'), 404);
            }
            if ($found[0]->Role == 'admin') {
                return $this->respond(array('ok' => false, 'error' => 'You cannot delete an admin.'), 400);
            }
            $model->delete($id);
            $this->respond(array('ok' => true, 'message' => 'User deleted.'));
        } catch (Exception $e) {
            error_log('Users error: ' . $e->getMessage());
            // 23000 = the database refused because other rows (his reports) point to this user
            if ($e->getCode() == '23000') {
                return $this->respond(array('ok' => false, 'error' => 'This user cannot be deleted because he has reports.'), 409);
            }
            $this->respond(array('ok' => false, 'error' => 'Something went wrong. Please try again.'), 500);
        }
    }
}
