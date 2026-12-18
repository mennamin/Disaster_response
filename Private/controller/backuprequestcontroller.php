<?php
// Private/controller/backuprequestcontroller.php
//
// PAGE (open in the browser):
//   index.php?url=backuprequestcontroller            the Backup Requests page
// FORM HANDLERS (used by the page):
//   backuprequestcontroller/submit                   POST: new request
//   backuprequestcontroller/savestatus/5             POST: change status of request 5
// JSON (for fetch/AJAX if you want it):
//   backuprequestcontroller/listjson   /stats   /show/5   /create (POST)   /updatestatus/5 (POST)

require_once __DIR__ . '/../../Services/PageAuth.php';
require_once __DIR__ . '/../../Services/backupRequestService.php';

class BackupRequestController extends Controller
{
    private ?BackupRequestService $service = null;

    private function service(): BackupRequestService
    {
        if ($this->service === null) {
            $this->service = new BackupRequestService();
        }
        return $this->service;
    }

    // ================= PAGE =================

    public function index(): void
    {
        $this->requireUser();

        $filters = [];
        foreach (['status', 'priority'] as $key) {
            if (!empty($_GET[$key])) {
                $filters[$key] = $_GET[$key];
            }
        }

        $data = [
            'self'          => PageAuth::entryUrl(),
            'cssUrl'        => PageAuth::baseUrl() . '/CSS/style1.css',
            'requests'      => [],
            'stats'         => ['total' => 0, 'waiting' => 0, 'critical' => 0, 'solved' => 0],
            'incidents'     => [],
            'departments'   => BackupRequestService::DEPARTMENTS,
            'resourceTypes' => BackupRequestService::RESOURCE_TYPES,
            'priorities'    => BackupRequestService::PRIORITIES,
            'statuses'      => BackupRequestService::STATUSES,
            'filters'       => $filters,
            'canReview'     => PageAuth::canReview(),
            'isAdmin'       => PageAuth::isAdmin(),
            'roleLabel'     => PageAuth::roleLabel(),
            'flash'         => $this->flashFromUrl(),
            'error'         => null,
        ];

        try {
            $data['requests']  = $this->service()->listRequests($filters, 1, 100);
            $data['stats']     = $this->service()->getStats();
            $data['incidents'] = $this->service()->getIncidentOptions();
        } catch (Throwable $e) {
            $data['error'] = $e->getMessage();
        }

        $this->view('backuprequests', $data);
    }

    // POST from the page's form
    public function submit(): void
    {
        $userId = $this->requireUser();
        $type = 'error';
        $text = 'The form was not submitted correctly.';
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            try {
                $result = $this->service()->createRequest($userId, $_POST);
                if ($result['success']) {
                    $type = 'success';
                    $text = 'Backup request #' . $result['data']['id'] . ' submitted.';
                } else {
                    $text = implode(' ', $result['errors']);
                }
            } catch (Throwable $e) {
                $text = 'Could not save: ' . $e->getMessage();
            }
        }
        $this->redirect($type, $text);
    }

    // POST from the "Update" column
    public function savestatus($id = 0): void
    {
        $userId = $this->requireUser();
        $type = 'error';
        $text = 'The form was not submitted correctly.';
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!PageAuth::canReview()) {
                $text = 'You are not allowed to change request status.';
            } else {
                try {
                    $result = $this->service()->updateStatus((int) $id, $userId, $_POST['status'] ?? '');
                    if ($result['success']) {
                        $type = 'success';
                        $text = 'Request #' . (int) $id . ' updated.';
                    } else {
                        $text = implode(' ', $result['errors']);
                    }
                } catch (Throwable $e) {
                    $text = 'Could not update: ' . $e->getMessage();
                }
            }
        }
        $this->redirect($type, $text);
    }

    // ================= JSON =================

    // POST: same fields as the form: incident_id, department, resource_type, quantity, priority, reason
    public function create(): void
    {
        $userId = $this->jsonUserId();
        $this->respond($this->service()->createRequest($userId, $this->input()), 201);
    }

    // GET: ?status=&priority=&incident_id=&department=&requested_by=&page=&per_page=
    public function listjson(): void
    {
        $this->jsonUserId();
        $filters = [];
        foreach (['status', 'priority', 'incident_id', 'department', 'requested_by'] as $key) {
            if (isset($_GET[$key]) && $_GET[$key] !== '') {
                $filters[$key] = $_GET[$key];
            }
        }
        $data = $this->service()->listRequests($filters, (int) ($_GET['page'] ?? 1), (int) ($_GET['per_page'] ?? 50));
        $this->json(['success' => true, 'data' => $data]);
    }

    public function show($id = 0): void
    {
        $this->jsonUserId();
        $row = $this->service()->getRequest((int) $id);
        if (!$row) {
            $this->json(['success' => false, 'errors' => ['Backup request not found.']], 404);
        }
        $this->json(['success' => true, 'data' => $row]);
    }

    public function stats(): void
    {
        $this->jsonUserId();
        $this->json(['success' => true, 'data' => $this->service()->getStats()]);
    }

    // POST body: status = waiting | approved | solved
    public function updatestatus($id = 0): void
    {
        $userId = $this->jsonUserId();
        if (!PageAuth::canReview()) {
            $this->json(['success' => false, 'errors' => ['Not authorised.']], 403);
        }
        $this->respond($this->service()->updateStatus((int) $id, $userId, $this->input()['status'] ?? ''));
    }

    // ================= helpers =================

    private function input(): array
    {
        $decoded = json_decode(file_get_contents('php://input'), true);
        return is_array($decoded) ? $decoded : $_POST;
    }

    private function requireUser(): int
    {
        $id = PageAuth::userId();
        if ($id === null) {
            http_response_code(401);
            echo 'Please log in first.';
            exit;
        }
        return $id;
    }

    private function jsonUserId(): int
    {
        $id = PageAuth::userId();
        if ($id === null) {
            $this->json(['success' => false, 'errors' => ['Not authenticated.']], 401);
        }
        return $id;
    }

    // Message travels in the URL so it doesn't depend on sessions.
    private function redirect(string $type = '', string $text = ''): void
    {
        $url = PageAuth::entryUrl() . '?url=backuprequestcontroller';
        if ($text !== '') {
            $url .= '&type=' . urlencode($type) . '&msg=' . urlencode(substr($text, 0, 200));
        }
        if (!headers_sent()) {
            header('Location: ' . $url);
        } else {
            // Output already started (stray whitespace somewhere), so header() can't redirect.
            $safe = htmlspecialchars($url, ENT_QUOTES, 'UTF-8');
            echo '<meta http-equiv="refresh" content="0;url=' . $safe . '"><a href="' . $safe . '">Continue</a>';
        }
        exit;
    }

    private function flashFromUrl(): ?array
    {
        if (!isset($_GET['msg']) || $_GET['msg'] === '') {
            return null;
        }
        return [
            'type' => ($_GET['type'] ?? '') === 'success' ? 'success' : 'error',
            'text' => substr((string) $_GET['msg'], 0, 200),
        ];
    }

    private function respond(array $result, int $okCode = 200): void
    {
        if ($result['success']) {
            $this->json($result, $okCode);
        }
        $this->json($result, !empty($result['not_found']) ? 404 : 422);
    }

    private function json(array $payload, int $code = 200): void
    {
        http_response_code($code);
        header('Content-Type: application/json');
        echo json_encode($payload);
        exit;
    }
}
