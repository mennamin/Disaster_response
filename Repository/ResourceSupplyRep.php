
<?php
declare(strict_types=1);

require_once __DIR__ . '/../Models/ResourceSupply.php';

class ResourceSupplyRep
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
        $this->db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    }

    public function getAll(?string $department = null): array
    {
        if ($department !== null && trim($department) !== '') {
            $stmt = $this->db->prepare(
                'SELECT * FROM resource_supplies
                 WHERE department = :department
                 ORDER BY department, resource_name'
            );

            $stmt->execute(['department' => trim($department)]);
        } else {
            $stmt = $this->db->query(
                'SELECT * FROM resource_supplies
                 ORDER BY department, resource_name'
            );
        }

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM resource_supplies WHERE id = :id LIMIT 1'
        );

        $stmt->execute(['id' => $id]);

        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    public function create(ResourceSupply $supply): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO resource_supplies
            (department, resource_name, total_quantity,
             available_quantity, unit)
            VALUES
            (:department, :resource_name, :total_quantity,
             :available_quantity, :unit)'
        );

        $stmt->execute([
            'department' => $supply->getDepartment(),
            'resource_name' => $supply->getResourceName(),
            'total_quantity' => $supply->getTotalQuantity(),
            'available_quantity' => $supply->getAvailableQuantity(),
            'unit' => $supply->getUnit()
        ]);

        return (int) $this->db->lastInsertId();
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
            'id' => $id
        ]);

        return true;
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare(
            'DELETE FROM resource_supplies WHERE id = :id'
        );

        $stmt->execute(['id' => $id]);

        return $stmt->rowCount() > 0;
    }

    public function adjustAvailable(int $id, int $quantity): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE resource_supplies
             SET available_quantity = available_quantity + :delta_set
             WHERE id = :id
             AND available_quantity + :delta_min >= 0
             AND available_quantity + :delta_max <= total_quantity'
        );

        $stmt->execute([
            'delta_set' => $quantity,
            'delta_min' => $quantity,
            'delta_max' => $quantity,
            'id' => $id
        ]);

        return $stmt->rowCount() > 0;
    }

    public function getSummary(): array
    {
        $stmt = $this->db->query(
            'SELECT
                COUNT(*) AS resource_types,
                COALESCE(SUM(total_quantity), 0) AS total_quantity,
                COALESCE(SUM(available_quantity), 0) AS available_quantity,
                COALESCE(SUM(total_quantity - available_quantity), 0)
                    AS in_use_quantity
             FROM resource_supplies'
        );

        return $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
    }
}
