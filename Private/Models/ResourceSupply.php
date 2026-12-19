
<?php
declare(strict_types=1);

class ResourceSupply extends model
{
    private ?int $id;
    private string $department;
    private string $resourceName;
    private int $totalQuantity;
    private int $availableQuantity;
    private string $unit;
    private ?string $updatedAt;
    private array $inputErrors;

    private const MAX_UNSIGNED_INT = 4294967295;

    public function __construct(
        string $department,
        string $resourceName,
        int $totalQuantity,
        int $availableQuantity,
        string $unit = 'unit',
        ?int $id = null,
        ?string $updatedAt = null,
        array $inputErrors = []
    ) {
        $this->id = $id;
        $this->department = trim($department);
        $this->resourceName = trim($resourceName);
        $this->totalQuantity = $totalQuantity;
        $this->availableQuantity = $availableQuantity;
        $this->unit = trim($unit);
        $this->updatedAt = $updatedAt;
        $this->inputErrors = $inputErrors;
    }

    public static function fromArray(array $data): self
    {
        $errors = [];

        $department = self::readText($data, 'department', '', $errors);
        $resourceName = self::readText($data, 'resource_name', '', $errors);
        $unit = self::readText($data, 'unit', 'unit', $errors);

        $totalQuantity = self::readInteger(
            $data, 'total_quantity', 0, $errors
        );

        $availableQuantity = self::readInteger(
            $data, 'available_quantity', 0, $errors
        );

        $id = null;

        if (isset($data['id'])) {
            $parsedId = filter_var($data['id'], FILTER_VALIDATE_INT);

            if ($parsedId === false || $parsedId <= 0) {
                $errors[] = 'ID must be a positive whole number.';
            } else {
                $id = $parsedId;
            }
        }

        $updatedAt = null;

        if (isset($data['updated_at'])) {
            if (!is_string($data['updated_at'])) {
                $errors[] = 'Updated date must be text.';
            } else {
                $updatedAt = $data['updated_at'];
            }
        }

        return new self(
            $department,
            $resourceName,
            $totalQuantity,
            $availableQuantity,
            $unit,
            $id,
            $updatedAt,
            $errors
        );
    }

    private static function readText(
        array $data,
        string $key,
        string $default,
        array &$errors
    ): string {
        if (!array_key_exists($key, $data)) {
            return $default;
        }

        if (!is_string($data[$key]) && !is_numeric($data[$key])) {
            $errors[] = ucfirst(str_replace('_', ' ', $key))
                . ' must be text.';
            return '';
        }

        return trim((string) $data[$key]);
    }

    private static function readInteger(
        array $data,
        string $key,
        int $default,
        array &$errors
    ): int {
        if (!array_key_exists($key, $data)) {
            return $default;
        }

        $value = $data[$key];

        if (!is_int($value) && !is_string($value)) {
            $errors[] = ucfirst(str_replace('_', ' ', $key))
                . ' must be a whole number.';
            return 0;
        }

        $value = trim((string) $value);
        $parsed = filter_var($value, FILTER_VALIDATE_INT);

        if ($parsed === false) {
            $errors[] = ucfirst(str_replace('_', ' ', $key))
                . ' must be a whole number.';
            return 0;
        }

        return $parsed;
    }

    private static function textLength(string $value): int
    {
        return function_exists('mb_strlen')
            ? mb_strlen($value, 'UTF-8')
            : strlen($value);
    }

    public function validate(): array
    {
        $errors = $this->inputErrors;

        if ($this->department === '') {
            $errors[] = 'Department is required.';
        } elseif (self::textLength($this->department) > 80) {
            $errors[] = 'Department cannot exceed 80 characters.';
        }

        if ($this->resourceName === '') {
            $errors[] = 'Resource name is required.';
        } elseif (self::textLength($this->resourceName) > 120) {
            $errors[] = 'Resource name cannot exceed 120 characters.';
        }

        if (
            $this->totalQuantity < 0 ||
            $this->totalQuantity > self::MAX_UNSIGNED_INT
        ) {
            $errors[] = 'Total quantity must be between 0 and 4294967295.';
        }

        if (
            $this->availableQuantity < 0 ||
            $this->availableQuantity > self::MAX_UNSIGNED_INT
        ) {
            $errors[] = 'Available quantity must be between 0 and 4294967295.';
        }

        if ($this->availableQuantity > $this->totalQuantity) {
            $errors[] = 'Available quantity cannot exceed total quantity.';
        }

        if ($this->unit === '') {
            $errors[] = 'Unit is required.';
        } elseif (self::textLength($this->unit) > 30) {
            $errors[] = 'Unit cannot exceed 30 characters.';
        }

        return array_values(array_unique($errors));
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

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getDepartment(): string
    {
        return $this->department;
    }

    public function getResourceName(): string
    {
        return $this->resourceName;
    }

    public function getTotalQuantity(): int
    {
        return $this->totalQuantity;
    }

    public function getAvailableQuantity(): int
    {
        return $this->availableQuantity;
    }

    public function getUnit(): string
    {
        return $this->unit;
    }
}
