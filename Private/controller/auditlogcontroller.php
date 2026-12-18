<?php
// Private/controller/auditlogcontroller.php
//
//   index.php?url=auditlogcontroller            the Audit Log page (admin only)
//   index.php?url=auditlogcontroller/listjson   same data as JSON (?action=&entity_type=&user_id=&page=)

require_once __DIR__ . '/../../Services/PageAuth.php';
require_once __DIR__ . '/../../Services/AuditLogService.php';

class AuditLogController extends Controller
{
    const PER_PAGE = 25;

    public function index(): void
    {
        $this->requireAdmin();

        $filters = $this->filters();
        $page = max(1, (int) ($_GET['page'] ?? 1));

        $data = [
            'self'      => PageAuth::entryUrl(),
            'cssUrl'    => PageAuth::baseUrl() . '/CSS/style1.css',
            'logs'      => [],
            'filters'   => $filters,
            'page'      => $page,
            'hasNext'   => false,
            'roleLabel' => PageAuth::roleLabel(),
            'error'     => null,
        ];

        try {
            // ask for one extra row to know whether there is a next page
            $rows = (new AuditLogService())->getLogs($filters, $page, self::PER_PAGE + 1);
            $data['hasNext'] = count($rows) > self::PER_PAGE;
            $data['logs'] = array_slice($rows, 0, self::PER_PAGE);
        } catch (Throwable $e) {
            $data['error'] = $e->getMessage();
        }

        $this->view('auditlog', $data);
    }

    public function listjson(): void
    {
        $this->requireAdmin(true);
        $logs = (new AuditLogService())->getLogs($this->filters(), (int) ($_GET['page'] ?? 1), (int) ($_GET['per_page'] ?? 50));
        header('Content-Type: application/json');
        echo json_encode(['success' => true, 'data' => $logs]);
        exit;
    }

    private function filters(): array
    {
        $filters = [];
        foreach (['action', 'entity_type', 'user_id', 'entity_id'] as $key) {
            if (isset($_GET[$key]) && $_GET[$key] !== '') {
                $filters[$key] = $_GET[$key];
            }
        }
        return $filters;
    }

    private function requireAdmin(bool $json = false): void
    {
        if (PageAuth::userId() === null) {
            http_response_code(401);
            echo $json ? json_encode(['success' => false, 'errors' => ['Not authenticated.']]) : 'Please log in first.';
            exit;
        }
        if (!PageAuth::isAdmin()) {
            http_response_code(403);
            echo $json ? json_encode(['success' => false, 'errors' => ['Not authorised.']]) : 'Only admins can view the audit log.';
            exit;
        }
    }
}
