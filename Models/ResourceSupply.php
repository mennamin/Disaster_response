<?php
declare(strict_types=1);

/**
 * Resource Supply domain model.
 * One record represents one resource type held by one department.
 */
class ResourceSupply
{
    private ?int $id;
    private string $department;
    private string $resourceName;
    private int $totalQuantity;
    private int $availableQuantity;
    private string $unit;
    private ?string $updatedAt;

    public function __construct(
        string $department,
        string $resourceName,
        int $totalQuantity,
        int $availableQuantity,
        string $unit = 'unit',
        ?int $id = null,
        ?string $updatedAt = null
    ) {
        $this->id = $id;
        $this->department = trim($department);
        $this->resourceName = trim($resourceName);
        $this->totalQuantity = $totalQuantity;
        $this->availableQuantity = $availableQuantity;
        $this->unit = trim($unit) !== '' ? trim($unit) : 'unit';
        $this->updatedAt = $updatedAt;
    }

    public static function fromArray(array $data): self
    {
        return new self(
            (string)($data['department'] ?? ''),
            (string)($data['resource_name'] ?? ''),
            (int)($data['total_quantity'] ?? 0),
            (int)($data['available_quantity'] ?? 0),
            (string)($data['unit'] ?? 'unit'),
            isset($data['id']) ? (int)$data['id'] : null,
            isset($data['updated_at']) ? (string)$data['updated_at'] : null
        );
    }

    public function validate(): array
    {
        $errors = [];

        if ($this->department === '') {
            $errors[] = 'Department is required.';
        }
        if ($this->resourceName === '') {
            $errors[] = 'Resource name is required.';
        }
        if ($this->totalQuantity < 0) {
            $errors[] = 'Total quantity cannot be negative.';
        }
        if ($this->availableQuantity < 0) {
            $errors[] = 'Available quantity cannot be negative.';
        }
        if ($this->availableQuantity > $this->totalQuantity) {
            $errors[] = 'Available quantity cannot exceed total quantity.';
        }
        if ($this->unit === '') {
            $errors[] = 'Unit is required.';
        }

        return $errors;
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'department' => $this->department,
            'resource_name' => $this->resourceName,
            'total_quantity' => $this->totalQuantity,
            'available_quantity' => $this->availableQuantity,
            'in_use_quantity' => $this->totalQuantity - $this->availableQuantity,
            'unit' => $this->unit,
            'updated_at' => $this->updatedAt,
        ];
    }

    public function getId(): ?int { return $this->id; }
    public function getDepartment(): string { return $this->department; }
    public function getResourceName(): string { return $this->resourceName; }
    public function getTotalQuantity(): int { return $this->totalQuantity; }
    public function getAvailableQuantity(): int { return $this->availableQuantity; }
    public function getUnit(): string { return $this->unit; }
}
