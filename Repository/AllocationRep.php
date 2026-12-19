<?php
declare(strict_types=1);

/**
 * AllocationRep - PDO data-access layer for the `allocations` table.
 *
 * Author of this file: [your name]. This is new work.
 * It does NOT change stock quantities: stock is only changed through
 * Philopateer's ResourceSupplyRep (see AllocationAlgo). This class only
 *   - locks and reads the supply rows an allocation is planned from,
 *   - stores and reads allocation records and their return history.
 *
 * Methods marked "locking" must be called inside a transaction
 * (AllocationAlgo opens one), otherwise the row locks are released at once.
 */
class AllocationRep
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
        $this->db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    }

    /**
     * Locking. Returns every supply row for the given resource names and holds
     * a row lock until the surrounding transaction ends, so two simultaneous
     * allocations cannot plan from the same stock figures.
     *
     * @param string[] $normalizedNames lower-cased, trimmed resource names
     */
    public function lockSuppliesByResource(array $normalizedNames): array
    {
        $names = array_values(array_unique(array_filter(
            array_map('strval', $normalizedNames),
            static fn(string $n): bool => $n !== ''
        )));

        if ($names === []) {
            return [];
        }

        $placeholders = implode(', ', array_fill(0, count($names), '?'));
        $stmt = $this->db->prepare(
            'SELECT id, department, resource_name, available_quantity, unit
               FROM resource_supplies
              WHERE LOWER(TRIM(resource_name)) IN (' . $placeholders . ')
              ORDER BY id
                FOR UPDATE'
        );
        $stmt->execute($names);

        return $stmt->fetchAll();
    }

    /** Inserts one allocation record and returns its id. */
    public function insert(array $record): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO allocations
                (incident_id, resource_supply_id, supplier_department, resource_name, quantity, status)
             VALUES
                (:incident_id, :resource_supply_id, :supplier_department, :resource_name, :quantity, :status)'
        );
        $stmt->execute([
            'incident_id' => (int)$record['incident_id'],
            'resource_supply_id' => (int)$record['resource_supply_id'],
            'supplier_department' => (string)$record['supplier_department'],
            'resource_name' => (string)$record['resource_name'],
            'quantity' => (int)$record['quantity'],
            'status' => (string)($record['status'] ?? 'active'),
        ]);

        return (int)$this->db->lastInsertId();
    }

    /** Locking. Reads one allocation row and locks it for a return. */
    public function lockById(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM allocations WHERE id = :id LIMIT 1 FOR UPDATE');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    /** Stores the new returned total and status of an allocation. */
    public function recordReturn(int $id, int $returnedQuantity, string $status): void
    {
        $stmt = $this->db->prepare(
            'UPDATE allocations
                SET returned_quantity = :returned_quantity,
                    status = :status,
                    returned_at = CURRENT_TIMESTAMP
              WHERE id = :id'
        );
        $stmt->execute([
            'returned_quantity' => $returnedQuantity,
            'status' => $status,
            'id' => $id,
        ]);
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM allocations WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    /** Allocation history of one incident, oldest first. */
    public function findByIncident(int $incidentId): array
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM allocations WHERE incident_id = :incident_id ORDER BY allocated_at, id'
        );
        $stmt->execute(['incident_id' => $incidentId]);

        return $stmt->fetchAll();
    }

    /** Full history, newest first, optionally filtered by status. */
    public function findAll(?string $status = null, int $limit = 200): array
    {
        $limit = max(1, min($limit, 1000));

        if ($status !== null && $status !== '') {
            $stmt = $this->db->prepare(
                'SELECT * FROM allocations WHERE status = :status ORDER BY allocated_at DESC, id DESC LIMIT ' . $limit
            );
            $stmt->execute(['status' => $status]);
        } else {
            $stmt = $this->db->query(
                'SELECT * FROM allocations ORDER BY allocated_at DESC, id DESC LIMIT ' . $limit
            );
        }

        return $stmt->fetchAll();
    }
}
