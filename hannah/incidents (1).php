<?php
// NOTE: this class is called "incidents" (not "incident") on purpose. PHP class names
// are not case sensitive, so a controller called "incident" would clash with the model "Incident".
// URLs (the router in core/app.php turns the url into a method):
//   POST /incidents/store          a reporter sends a new report
//   GET  /incidents                the list each role is allowed to see
//   GET  /incidents/show/5         one incident
//   POST /incidents/update         the manager presses Save on a row
//   POST /incidents/assign         give an incident to a department
//   GET  /incidents/stats          the numbers for the dashboard
//   GET  /incidents/departments    the departments for the drop-down
//   GET  /incidents/me             who is logged in (the pages use it for the name and the role)
//
// Every answer is JSON. The logged in user is read from the session that login.php fills:
// $_SESSION['user_id'] and $_SESSION['role'].
//
// ERROR HANDLING: if the database fails, the model throws an exception. Every method
// catches it and answers with a plain message, so the user never sees SQL or passwords.
// The real error is already in the log.

require_once __DIR__ . '/../../Models/Incident.php';
require_once __DIR__ . '/../../Models/Department.php';

class incidents extends Controller
{
    // The role names the pages use. If login saves other names, change them here.
    private $reporter = 'reporter';
    private $manager = 'incident_managment';   // spelled like the Role column in User3.sql
    private $department = 'department';
    private $admin = 'admin';

    private $user = null;

    public function __construct()
    {
        // Controller (core/controller.php) starts the session with safe cookie settings.
        parent::__construct();
        // Login (login.php) saves these two values in the session.
        if (!empty($_SESSION['user_id'])) {
            $this->user = array('id' => (int)$_SESSION['user_id'], 'role' => $_SESSION['role']);
        }
    }

    // The data of a POST: JSON from fetch(), or a normal form.
    private function getInput()
    {
        $body = json_decode(file_get_contents('php://input'), true);
        if (is_array($body)) {
            return $body;
        }
        return $_POST;
    }

    private function respond($data, $code = 200)
    {
        http_response_code($code);
        header('Content-Type: application/json');
        echo json_encode($data);
    }

    // true if the logged in user has one of these roles
    private function allowed($roles)
    {
        return $this->user && in_array($this->user['role'], $roles);
    }

    private function notAllowed()
    {
        $this->respond(array('ok' => false, 'error' => 'You are not allowed to do this.'), 403);
    }

    // Used when an exception was caught.
    private function serverError($e)
    {
        // The real error goes to the log. The user only gets a plain message,
        // so no SQL, table name or password is ever shown.
        error_log('Incident error: ' . $e->getMessage());
        $this->respond(array('ok' => false, 'error' => 'Something went wrong. Please try again.'), 500);
    }

    private function toArrays($list)
    {
        $result = array();
        foreach ($list as $incident) {
            $result[] = $incident->toArray();
        }
        return $result;
    }

    // GET: the list of incidents each role is allowed to see.
    public function index()
    {
        if (!$this->user) {
            return $this->notAllowed();
        }
        try {
            $role = $this->user['role'];
            if ($role == $this->reporter) {
                $list = Incident::findByReporter($this->user['id']);
            } elseif ($role == $this->department) {
                $list = Incident::findByStatus('assigned');
            } else {
                $list = Incident::findAll();
            }
            $this->respond(array('ok' => true, 'incidents' => $this->toArrays($list)));
        } catch (Exception $e) {
            $this->serverError($e);
        }
    }

    // POST: a reporter (or the admin) sends a new report.
    public function store()
    {
        if (!$this->allowed(array($this->reporter, $this->admin))) {
            return $this->notAllowed();
        }
        try {
            $result = Incident::report($this->getInput(), $this->user['id']);
            if ($result['ok']) {
                $this->respond(array('ok' => true, 'message' => 'Report sent.'), 201);
            } else {
                $this->respond($result, 400);
            }
        } catch (Exception $e) {
            $this->serverError($e);
        }
    }

    // GET: one incident.
    public function show($id = 0)
    {
        if (!$this->user) {
            return $this->notAllowed();
        }
        // the id must be a whole number, anything else becomes 0 and finds nothing
        $id = (int)$id;
        try {
            $incident = Incident::findById($id);
            if (!$incident) {
                return $this->respond(array('ok' => false, 'error' => 'Incident not found.'), 404);
            }
            if ($this->user['role'] == $this->reporter && $incident->reporterId != $this->user['id']) {
                return $this->notAllowed();
            }
            $this->respond(array('ok' => true, 'incident' => $incident->toArray()));
        } catch (Exception $e) {
            $this->serverError($e);
        }
    }

    // POST: the manager or admin presses Save on a row.
    public function update()
    {
        if (!$this->allowed(array($this->manager, $this->admin))) {
            return $this->notAllowed();
        }
        $data = $this->getInput();
        $id = 0;
        if (isset($data['id'])) { $id = (int)$data['id']; }
        $severity = '';
        if (isset($data['severity'])) { $severity = $data['severity']; }
        $status = '';
        if (isset($data['status'])) { $status = $data['status']; }
        $note = '';
        if (isset($data['note'])) { $note = $data['note']; }

        try {
            $result = Incident::updateIncident($id, $severity, $status, $note);
            if ($result['ok']) {
                $this->respond(array('ok' => true, 'message' => 'Incident #' . $id . ' updated.'));
            } else {
                $this->respond($result, 400);
            }
        } catch (Exception $e) {
            $this->serverError($e);
        }
    }

    // POST: give an incident to a department.
    public function assign()
    {
        if (!$this->allowed(array($this->manager, $this->admin))) {
            return $this->notAllowed();
        }
        $data = $this->getInput();
        $incidentId = 0;
        if (isset($data['incident_id'])) { $incidentId = (int)$data['incident_id']; }
        $departmentId = 0;
        if (isset($data['department_id'])) { $departmentId = (int)$data['department_id']; }

        try {
            $result = Incident::assignToDepartment($incidentId, $departmentId);
            if ($result['ok']) {
                $this->respond(array('ok' => true, 'message' => 'Incident assigned.'));
            } else {
                $this->respond($result, 400);
            }
        } catch (Exception $e) {
            $this->serverError($e);
        }
    }

    // GET: the numbers for the dashboard of the logged in user.
    public function stats()
    {
        if (!$this->user) {
            return $this->notAllowed();
        }
        try {
            $role = $this->user['role'];
            if ($role == $this->reporter) {
                $stats = Incident::reporterStats($this->user['id']);
            } elseif ($role == $this->manager) {
                $stats = Incident::managerStats();
            } elseif ($role == $this->department) {
                $stats = Incident::departmentStats();
            } else {
                $stats = Incident::adminStats();
            }
            $this->respond(array('ok' => true, 'stats' => $stats));
        } catch (Exception $e) {
            $this->serverError($e);
        }
    }

    // GET: who is logged in. The pages call this first: no session means they go to the login page.
    public function me()
    {
        if (!$this->user) {
            return $this->respond(array('ok' => false, 'error' => 'Please log in.'), 401);
        }
        $name = '';
        if (isset($_SESSION['name'])) {
            $name = $_SESSION['name'];
        }
        $this->respond(array('ok' => true, 'user' => array(
            'id' => $this->user['id'],
            'role' => $this->user['role'],
            'name' => $name
        )));
    }

    // GET: the list of departments (for the assign drop-down).
    public function departments()
    {
        if (!$this->allowed(array($this->manager, $this->admin, $this->department))) {
            return $this->notAllowed();
        }
        try {
            $result = array();
            foreach (Department::findAll() as $department) {
                $result[] = $department->toArray();
            }
            $this->respond(array('ok' => true, 'departments' => $result));
        } catch (Exception $e) {
            $this->serverError($e);
        }
    }
}
