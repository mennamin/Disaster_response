<?php
// Services/backupRequestService.php

require_once __DIR__ . '/../Models/BackupRequest.php';
require_once __DIR__ . '/AuditLogService.php';

class BackupRequestService
{
    // Must match the options in the front end dropdowns
    const DEPARTMENTS    = ['Police Department', 'Hospital Department', 'Fire Department', 'Rescue Department', 'Civil Defense Department'];
    const RESOURCE_TYPES = ['Ambulance', 'Fire engine', 'Rescue team', 'Medical supplies', 'Other'];
    const PRIORITIES     = ['low', 'medium', 'high', 'critical'];
    const STATUSES = ['waiting', 'approved', 'solved', 'rejected'];

    private BackupRequest $backupRequest;
    private AuditLogService $audit;

    public function __construct()
    {
        $this->backupRequest = new BackupRequest();
        $this->audit = new AuditLogService();
    }

    /** Returns ['success' => bool, 'data' => ..., 'errors' => [...]] */
    public function createRequest(int $userId, array $input): array
    {
        $errors = [];
        $incidentId   = filter_var($input['incident_id'] ?? null, FILTER_VALIDATE_INT);
        $department   = trim($input['department'] ?? '');
        $resourceType = trim($input['resource_type'] ?? '');
        $quantity     = filter_var($input['quantity'] ?? null, FILTER_VALIDATE_INT);
        $priority     = strtolower(trim($input['priority'] ?? ''));
        $reason       = trim($input['reason'] ?? '');

        if (!$incidentId) $errors[] = 'Please select an incident.';
        if (!in_array($department, self::DEPARTMENTS, true))      $errors[] = 'Please select your department.';
        if (!in_array($resourceType, self::RESOURCE_TYPES, true)) $errors[] = 'Invalid resource type.';
        if (!$quantity || $quantity < 1 || $quantity > 1000)      $errors[] = 'Quantity must be between 1 and 1000.';
        if (!in_array($priority, self::PRIORITIES, true))         $errors[] = 'Invalid priority.';
        if ($reason === '') $errors[] = 'Please explain what is needed and why.';

        if ($errors) {
            return ['success' => false, 'errors' => $errors];
        }

        $id = $this->backupRequest->create($incidentId, $department, $userId, $resourceType, $quantity, $priority, $reason);

        $this->audit->log($userId, 'backup_request.created', 'backup_request', $id, [
            'incident_id'   => $incidentId,
            'department'    => $department,
            'resource_type' => $resourceType,
            'quantity'      => $quantity,
            'priority'      => $priority,
        ]);

        return ['success' => true, 'data' => $this->backupRequest->findById($id)];
    }

    public function getRequest(int $id): ?array
    {
        return $this->backupRequest->findById($id);
    }

    public function listRequests(array $filters = [], int $page = 1, int $perPage = 50): array
    {
        $perPage = max(1, min($perPage, 200));
        $page = max(1, $page);
        return $this->backupRequest->findAll($filters, $perPage, ($page - 1) * $perPage);
    }

    public function getStats(): array
    {
        return $this->backupRequest->getStats();
    }

    public function getIncidentOptions(): array
    {
        return $this->backupRequest->getIncidentOptions();
    }

    /** Change a request's status to waiting / approved / solved (the "Update" column). */
    public function updateStatus(int $id, int $userId, string $status): array
    {
        $status = strtolower(trim($status));
        if (!in_array($status, self::STATUSES, true)) {
            return ['success' => false, 'errors' => ['Invalid status.']];
        }

        $existing = $this->backupRequest->findById($id);
        if (!$existing) {
            return ['success' => false, 'errors' => ['Backup request not found.'], 'not_found' => true];
        }
        if ($existing['status'] === $status) {
            return ['success' => true, 'data' => $existing]; // nothing to change, nothing to log
        }

        $this->backupRequest->updateStatus($id, $status);

        $this->audit->log($userId, 'backup_request.status_changed', 'backup_request', $id, [
            'from' => $existing['status'],
            'to'   => $status,
        ]);

        return ['success' => true, 'data' => $this->backupRequest->findById($id)];
    }
}
