<?php
declare(strict_types=1);

require_once __DIR__ . '/../Models/ResourceSupply.php';

/**
 * PDO data-access layer for resource_supplies.
 * Pass an already configured PDO connection to the constructor.
 */
class ResourceSupplyRep
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
        $this->db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    }

    /** Creates the table if the project database has not run the migration yet. */
    public function ensureTable(): void
    {
        $sql = "CREATE TABLE IF NOT EXISTS resource_supplies (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            department VARCHAR(80) NOT NULL,
            resource_name VARCHAR(120) NOT NULL,
            total_quantity INT UNSIGNED NOT NULL DEFAULT 0,
            available_quantity INT UNSIGNED NOT NULL DEFAULT 0,
            unit VARCHAR(30) NOT NULL DEFAULT 'unit',
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY uq_department_resource (department, resource_name)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
        $this->db->exec($sql);
    }

    public function getAll(?string $department = null): array
    {
        if ($department !== null && trim($department) !== '') {
            $stmt = $this->db->prepare(
                'SELECT * FROM resource_supplies WHERE department = :department ORDER BY department, resource_name'
            );
            $stmt->execute(['department' => trim($department)]);
        } else {
            $stmt = $this->db->query(
                'SELECT * FROM resource_supplies ORDER BY department, resource_name'
            );
        }

        return $stmt->fetchAll();
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM resource_supplies WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function create(ResourceSupply $supply): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO resource_supplies
                (department, resource_name, total_quantity, available_quantity, unit)
             VALUES (:department, :resource_name, :total_quantity, :available_quantity, :unit)'
        );
        $stmt->execute([
            'department' => $supply->getDepartment(),
            'resource_name' => $supply->getResourceName(),
            'total_quantity' => $supply->getTotalQuantity(),
            'available_quantity' => $supply->getAvailableQuantity(),
            'unit' => $supply->getUnit(),
        ]);

        return (int)$this->db->lastInsertId();
    }

    public function update(int $id, ResourceSupply $supply): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE resource_supplies
             SET department = :department,
                 resource_name = :resource_name,
                 total_quantity = :total_quantity,
                 available_quantity = :available_quantity,
                 unit = :unit
             WHERE id = :id'
        );
        $stmt->execute([
            'department' => $supply->getDepartment(),
            'resource_name' => $supply->getResourceName(),
            'total_quantity' => $supply->getTotalQuantity(),
            'available_quantity' => $supply->getAvailableQuantity(),
            'unit' => $supply->getUnit(),
            'id' => $id,
        ]);

        return $stmt->rowCount() > 0;
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM resource_supplies WHERE id = :id');
        $stmt->execute(['id' => $id]);
        return $stmt->rowCount() > 0;
    }

    /**
     * Adjust available stock atomically.
     * Positive quantity adds stock; negative quantity removes stock.
     */
    public function adjustAvailable(int $id, int $quantity): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE resource_supplies
             SET available_quantity = available_quantity + :quantity
             WHERE id = :id
               AND available_quantity + :quantity >= 0
               AND available_quantity + :quantity <= total_quantity'
        );
        $stmt->execute(['quantity' => $quantity, 'id' => $id]);
        return $stmt->rowCount() > 0;
    }

    public function getSummary(): array
    {
        $stmt = $this->db->query(
            'SELECT
                COUNT(*) AS resource_types,
                COALESCE(SUM(total_quantity), 0) AS total_quantity,
                COALESCE(SUM(available_quantity), 0) AS available_quantity,
                COALESCE(SUM(total_quantity - available_quantity), 0) AS in_use_quantity
             FROM resource_supplies'
        );
        return $stmt->fetch() ?: [
            'resource_types' => 0,
            'total_quantity' => 0,
            'available_quantity' => 0,
            'in_use_quantity' => 0,
        ];
    }
}
