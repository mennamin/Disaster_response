<?php
// Services/AuditLogService.php

require_once __DIR__ . '/../Models/AuditLog.php';

class AuditLogService
{
    private AuditLog $auditLog;

    public function __construct()
    {
        $this->auditLog = new AuditLog();
    }

    /**
     * Record an action. Never throws: a logging failure shouldn't break the main request.
     * $details can be an array (stored as JSON) or a string.
     */
    public function log(?int $userId, string $action, string $entityType, ?int $entityId = null, $details = null): bool
    {
        try {
            if (is_array($details)) {
                $details = json_encode($details, JSON_UNESCAPED_UNICODE);
            }
            $ip = $_SERVER['REMOTE_ADDR'] ?? null;
            $this->auditLog->create($userId, $action, $entityType, $entityId, $details, $ip);
            return true;
        } catch (Throwable $e) {
            error_log('AuditLog failed: ' . $e->getMessage());
            return false;
        }
    }

    public function getLogs(array $filters = [], int $page = 1, int $perPage = 50): array
    {
        $perPage = max(1, min($perPage, 200));
        $page = max(1, $page);
        return $this->auditLog->findAll($filters, $perPage, ($page - 1) * $perPage);
    }

    public function getLogsForEntity(string $entityType, int $entityId): array
    {
        return $this->auditLog->findByEntity($entityType, $entityId);
    }
}
