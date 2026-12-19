<?php
declare(strict_types=1);

require_once __DIR__ . '/../../Services/AccessPolicy.php';
require_once __DIR__ . '/../../Services/PageAuth.php';
require_once __DIR__ . '/../../Models/ResourceSupply.php';
require_once __DIR__ . '/../../Repository/ResourceSupplyRep.php';
require_once __DIR__ . '/../../Repository/AllocationRep.php';
require_once __DIR__ . '/../../Services/AllocationAlgo.php';

/**
 * AllocationController - HTTP entry point for resource allocation (new work).
 *
 * It is placed in Private/controller/ with a lower-case file name because the
 * project's router (App) only loads controllers from there.
 *
 * Routes (JSON in, JSON out):
 *   POST  ?url=allocationcontroller/allocate
 *         body: {"incident_id": 7,
 *                "requirements": [{"resource_name": "Medical kits", "quantity": 20}],
 *                "allow_partial": true,
 *                "preferred_department": "Rescue"}
 *   POST  ?url=allocationcontroller/release/12
 *         body (optional): {"quantity": 5}
 *   GET   ?url=allocationcontroller/history/7      (one incident)
 *   GET   ?url=allocationcontroller/history        (all, optional ?status=active)
 *
 * The caller's role comes from PageAuth::role() (the team's login/dev-mode helper)
 * and is checked by AccessPolicy. The database connection is the team's
 * `database` class (Private/core/database.php), not a new one.
 */
class AllocationController extends Controller
{
    private PDO $db;
    private AllocationAlgo $algo;
    private AllocationRep $allocationRep;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? (new database())->getConnection();
        $supplyRep = new ResourceSupplyRep($this->db);
        $this->allocationRep = new AllocationRep($this->db);
        $this->algo = new AllocationAlgo(
            $this->db,
            $supplyRep,
            $this->allocationRep,
            fn(int $incidentId): bool => $this->incidentExists($incidentId)
        );
    }

    public function index(): void
    {
        $this->respond(200, [
            'module' => 'allocation',
            'routes' => ['POST allocate', 'POST release/{allocationId}', 'GET history/{incidentId?}'],
        ]);
    }

    public function allocate(): void
    {
        if (!$this->requireMethod('POST') || !$this->authorize('allocate')) {
            return;
        }

        $input = $this->input();

        try {
            $allowPartial = filter_var(
                $input['allow_partial'] ?? true,
                FILTER_VALIDATE_BOOLEAN,
                FILTER_NULL_ON_FAILURE
            );

            $result = $this->algo->allocate(
                (int)($input['incident_id'] ?? 0),
                (array)($input['requirements'] ?? []),
                [
                    'allow_partial' => $allowPartial ?? true,
                    'preferred_department' => $input['preferred_department'] ?? null,
                ]
            );

            $this->respond($result['success'] ? 201 : 409, $result);
        } catch (Throwable $e) {
            $this->fail($e);
        }
    }

    public function release($allocationId = ''): void
    {
        if (!$this->requireMethod('POST') || !$this->authorize('release_allocation')) {
            return;
        }

        if (!ctype_digit((string)$allocationId) || (int)$allocationId <= 0) {
            $this->respond(422, ['error' => 'A valid allocation id is required in the URL.']);
            return;
        }

        $input = $this->input();
        $quantity = isset($input['quantity']) ? (int)$input['quantity'] : null;

        try {
            $this->respond(200, $this->algo->releaseAllocation((int)$allocationId, $quantity));
        } catch (Throwable $e) {
            $this->fail($e);
        }
    }

    public function history($incidentId = ''): void
    {
        if (!$this->requireMethod('GET') || !$this->authorize('view_allocations')) {
            return;
        }

        try {
            if (ctype_digit((string)$incidentId) && (int)$incidentId > 0) {
                $rows = $this->allocationRep->findByIncident((int)$incidentId);
            } else {
                $status = isset($_GET['status']) ? (string)$_GET['status'] : null;
                $rows = $this->allocationRep->findAll($status);
            }

            $this->respond(200, ['count' => count($rows), 'allocations' => $rows]);
        } catch (Throwable $e) {
            $this->fail($e);
        }
    }

    /* ---------------------------- helpers ---------------------------- */

    /** Checks the incident exists in the team's incidents table. */
    private function incidentExists(int $incidentId): bool
    {
        $stmt = $this->db->prepare('SELECT 1 FROM incidents WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $incidentId]);

        return (bool)$stmt->fetchColumn();
    }

    private function requireMethod(string $expected): bool
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== $expected) {
            header('Allow: ' . $expected);
            $this->respond(405, ['error' => 'Use ' . $expected . ' for this route.']);
            return false;
        }

        return true;
    }

    private function authorize(string $permission): bool
    {
        $role = PageAuth::role();

        if ($role === '') {
            $this->respond(401, ['error' => 'Please sign in.']);
            return false;
        }
        if (!AccessPolicy::can($role, $permission)) {
            $this->respond(403, ['error' => 'Your role is not allowed to do this.']);
            return false;
        }

        return true;
    }

    private function input(): array
    {
        $raw = file_get_contents('php://input');
        $decoded = ($raw !== false && $raw !== '') ? json_decode($raw, true) : null;

        return is_array($decoded) ? $decoded : $_POST;
    }

    private function fail(Throwable $e): void
    {
        if ($e instanceof InvalidArgumentException) {
            $this->respond(422, ['error' => $e->getMessage()]);
        } elseif ($e instanceof DomainException) {
            $this->respond(404, ['error' => $e->getMessage()]);
        } elseif ($e instanceof RuntimeException && !($e instanceof PDOException)) {
            $this->respond(409, ['error' => $e->getMessage()]);
        } else {
            error_log('[AllocationController] ' . $e->getMessage());
            $this->respond(500, ['error' => 'Internal error. The operation was not applied.']);
        }
    }

    private function respond(int $status, array $payload): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}
