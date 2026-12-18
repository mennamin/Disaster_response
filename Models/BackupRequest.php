<?php
// Models/BackupRequest.php
// Table: backup_requests (see Database/Migrations/backup_requests_and_audit_logs.sql)
//
// Names are shown by joining teammates' tables ONLY if they exist:
//   incidents(id, type, location)   users(ID, FirstName, LastName)
// If a table is missing or its columns differ, the join is skipped and the page still works.

require_once __DIR__ . '/BackupDb.php';

class BackupRequest
{
    private PDO $db;

    public function __construct()
    {
        $this->db = BackupDb::get();
    }

    private function baseSelect(bool $rich): string
    {
        $cols = ['br.*'];
        $joins = '';
        if ($rich && BackupDb::tableExists('incidents')) {
            $cols[] = 'i.type AS incident_type';
            $cols[] = 'i.location AS incident_location';
            $joins .= ' LEFT JOIN incidents i ON i.id = br.incident_id';
        }
        if ($rich && BackupDb::tableExists('users')) {
            $cols[] = "CONCAT(u.FirstName, ' ', u.LastName) AS requested_by_name";
            $joins .= ' LEFT JOIN users u ON u.ID = br.requested_by';
        }
        return 'SELECT ' . implode(', ', $cols) . ' FROM backup_requests br' . $joins;
    }

    /** Runs a SELECT with the joins; if that fails (e.g. different column names) retries without them. */
    private function run(string $tail, array $params, bool $one)
    {
        foreach ([true, false] as $rich) {
            try {
                $stmt = $this->db->prepare($this->baseSelect($rich) . $tail);
                foreach ($params as $key => $value) {
                    $stmt->bindValue($key, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
                }
                $stmt->execute();
                return $one ? ($stmt->fetch(PDO::FETCH_ASSOC) ?: null) : $stmt->fetchAll(PDO::FETCH_ASSOC);
            } catch (PDOException $e) {
                if (!$rich) {
                    throw $e;
                }
            }
        }
    }

    public function create(int $incidentId, string $department, int $requestedBy, string $resourceType, int $quantity, string $priority, string $reason): int
    {
        $sql = "INSERT INTO backup_requests
                    (incident_id, department, requested_by, resource_type, quantity, priority, reason, status, created_at, updated_at)
                VALUES
                    (:incident_id, :department, :requested_by, :resource_type, :quantity, :priority, :reason, 'waiting', NOW(), NOW())";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':incident_id'   => $incidentId,
            ':department'    => $department,
            ':requested_by'  => $requestedBy,
            ':resource_type' => $resourceType,
            ':quantity'      => $quantity,
            ':priority'      => $priority,
            ':reason'        => $reason,
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function findById(int $id): ?array
    {
        return $this->run(' WHERE br.id = :id', [':id' => $id], true);
    }

    /** Optional filters: status, priority, incident_id, department, requested_by. */
   public function findAll(array $filters = [], int $limit = 50, int $offset = 0): array
{
    $sql = "SELECT br.*, CONCAT_WS(' ', u.FirstName, u.LastName) AS requested_by_name
        FROM backup_requests br
        LEFT JOIN users u ON u.id = br.requested_by
        WHERE 1=1";

    $params = [];

    $allowedStatuses = ['waiting', 'approved', 'solved', 'rejected'];
    if (!empty($filters['status']) && in_array($filters['status'], $allowedStatuses, true)) {
        $sql .= ' AND br.status = :status';
        $params[':status'] = $filters['status'];
    } else {
        $sql .= " AND br.status NOT IN ('solved', 'rejected')";
    }

    if (!empty($filters['priority'])) {
        $sql .= ' AND br.priority = :priority';
        $params[':priority'] = $filters['priority'];
    }

    if (!empty($filters['incident_id'])) {
        $sql .= ' AND br.incident_id = :incident_id';
        $params[':incident_id'] = (int) $filters['incident_id'];
    }

    if (!empty($filters['department'])) {
        $sql .= ' AND br.department = :department';
        $params[':department'] = $filters['department'];
    }

    if (!empty($filters['requested_by'])) {
        $sql .= ' AND br.requested_by = :requested_by';
        $params[':requested_by'] = (int) $filters['requested_by'];
    }

    $sql .= ' ORDER BY br.created_at DESC LIMIT :limit OFFSET :offset';

    $stmt = $this->db->prepare($sql);
    foreach ($params as $key => $val) {
        $stmt->bindValue($key, $val);
    }
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}


    public function updateStatus(int $id, string $newStatus): bool
    {
        $stmt = $this->db->prepare("UPDATE backup_requests SET status = :status, updated_at = NOW() WHERE id = :id");
        $stmt->execute([':status' => $newStatus, ':id' => $id]);
        return $stmt->rowCount() > 0;
    }

    /** Counts for the stat cards. */
    public function getStats(): array
    {
        $row = $this->db->query(
            "SELECT COUNT(*) AS total,
                    COALESCE(SUM(status = 'waiting'), 0)    AS waiting,
                    COALESCE(SUM(priority = 'critical' AND status NOT IN ('solved', 'rejected')), 0) AS critical,
                    COALESCE(SUM(status = 'solved'), 0)     AS solved
             FROM backup_requests"
        )->fetch(PDO::FETCH_ASSOC);
        return array_map('intval', $row);
    }

    /** Incidents for the form dropdown. Empty if the incidents table doesn't exist yet. */
    public function getIncidentOptions(): array
    {
        try {
            if (!BackupDb::tableExists('incidents')) {
                return [];
            }
            return $this->db->query("SELECT id, type, location FROM incidents ORDER BY id DESC LIMIT 200")->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            return [];
        }
    }
}