<?php
// Models/AuditLog.php
// Table: audit_logs (see Database/Migrations/backup_requests_and_audit_logs.sql)
// Append-only on purpose: there is no update or delete.

require_once __DIR__ . '/BackupDb.php';

class AuditLog
{
    private PDO $db;

    public function __construct()
    {
        $this->db = BackupDb::get();
    }

    private function baseSelect(bool $rich): string
    {
        if ($rich && BackupDb::tableExists('users')) {
            return "SELECT al.*, CONCAT(u.FirstName, ' ', u.LastName) AS user_name
                    FROM audit_logs al LEFT JOIN users u ON u.ID = al.user_id";
        }
        return 'SELECT al.* FROM audit_logs al';
    }

    private function run(string $tail, array $params)
    {
        foreach ([true, false] as $rich) {
            try {
                $stmt = $this->db->prepare($this->baseSelect($rich) . $tail);
                foreach ($params as $key => $value) {
                    $stmt->bindValue($key, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
                }
                $stmt->execute();
                return $stmt->fetchAll(PDO::FETCH_ASSOC);
            } catch (PDOException $e) {
                if (!$rich) {
                    throw $e;
                }
            }
        }
    }

    public function create(?int $userId, string $action, string $entityType, ?int $entityId, ?string $details, ?string $ipAddress): int
    {
        $sql = "INSERT INTO audit_logs (user_id, action, entity_type, entity_id, details, ip_address, created_at)
                VALUES (:user_id, :action, :entity_type, :entity_id, :details, :ip_address, NOW())";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':user_id'     => $userId,
            ':action'      => $action,
            ':entity_type' => $entityType,
            ':entity_id'   => $entityId,
            ':details'     => $details,
            ':ip_address'  => $ipAddress,
        ]);
        return (int) $this->db->lastInsertId();
    }

    /** Filters: user_id, entity_type, entity_id (exact), action (contains), from, to. */
    public function findAll(array $filters = [], int $limit = 50, int $offset = 0): array
    {
        $where = [];
        $params = [];

        foreach (['user_id', 'entity_type', 'entity_id'] as $col) {
            if (isset($filters[$col]) && $filters[$col] !== '') {
                $where[] = "al.$col = :f_$col";
                $params[":f_$col"] = (string) $filters[$col];
            }
        }
        if (!empty($filters['action'])) {
            $where[] = "al.action LIKE :f_action";
            $params[':f_action'] = '%' . $filters['action'] . '%';
        }
        if (!empty($filters['from'])) {
            $where[] = "al.created_at >= :f_from";
            $params[':f_from'] = $filters['from'];
        }
        if (!empty($filters['to'])) {
            $where[] = "al.created_at <= :f_to";
            $params[':f_to'] = $filters['to'];
        }

        $tail = ($where ? ' WHERE ' . implode(' AND ', $where) : '')
              . ' ORDER BY al.created_at DESC, al.id DESC LIMIT :limit OFFSET :offset';
        $params[':limit'] = $limit;
        $params[':offset'] = $offset;
        return $this->run($tail, $params);
    }

    public function findByEntity(string $entityType, int $entityId): array
    {
        return $this->run(
            ' WHERE al.entity_type = :t AND al.entity_id = :id ORDER BY al.created_at DESC, al.id DESC',
            [':t' => $entityType, ':id' => $entityId]
        );
    }
}
