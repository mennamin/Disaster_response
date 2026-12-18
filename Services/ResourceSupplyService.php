
<?php
declare(strict_types=1);

require_once __DIR__ . '/../Models/ResourceSupply.php';
require_once __DIR__ . '/../Repository/ResourceSupplyRep.php';

/**
 * Business rules for resource supply management.
 */
class ResourceSupplyService
{
    private ResourceSupplyRep $repository;

    public function __construct(ResourceSupplyRep $repository)
    {
        $this->repository = $repository;
    }

    public function listSupplies(?string $department = null): array
    {
        return $this->repository->getAll($department);
    }

    public function getSupply(int $id): array
    {
        if ($id <= 0) {
            throw new InvalidArgumentException(
                'A valid resource supply ID is required.'
            );
        }

        $supply = $this->repository->findById($id);

        if ($supply === null) {
            throw new RuntimeException(
                'Resource supply was not found.'
            );
        }

        return $supply;
    }

    public function addSupply(array $input): int
    {
        $supply = ResourceSupply::fromArray($input);
        $errors = $supply->validate();

        if ($errors !== []) {
            throw new InvalidArgumentException(
                implode(' ', $errors)
            );
        }

        return $this->repository->create($supply);
    }

    public function updateSupply(int $id, array $input): bool
    {
        if ($id <= 0) {
            throw new InvalidArgumentException(
                'A valid resource supply ID is required.'
            );
        }

        $existing = $this->repository->findById($id);

        if ($existing === null) {
            throw new RuntimeException(
                'Resource supply was not found.'
            );
        }

        // Keep old values for fields that were not submitted.
        $mergedData = array_merge($existing, $input);
        $mergedData['id'] = $id;

        $supply = ResourceSupply::fromArray($mergedData);
        $errors = $supply->validate();

        if ($errors !== []) {
            throw new InvalidArgumentException(
                implode(' ', $errors)
            );
        }

        return $this->repository->update($id, $supply);
    }

    public function removeSupply(int $id): bool
    {
        if ($id <= 0) {
            throw new InvalidArgumentException(
                'A valid resource supply ID is required.'
            );
        }

        if ($this->repository->findById($id) === null) {
            throw new RuntimeException(
                'Resource supply was not found.'
            );
        }

        return $this->repository->delete($id);
    }

    /**
     * Negative quantity means issued stock.
     * Positive quantity means returned stock.
     */
    public function adjustAvailableQuantity(
        int $id,
        int $quantity
    ): bool {
        if ($id <= 0 || $quantity === 0) {
            throw new InvalidArgumentException(
                'A valid ID and a non-zero quantity are required.'
            );
        }

        if ($this->repository->findById($id) === null) {
            throw new RuntimeException(
                'Resource supply was not found.'
            );
        }

        if (!$this->repository->adjustAvailable($id, $quantity)) {
            throw new DomainException(
                'The quantity could not be adjusted. Check that available stock stays between zero and total quantity.'
            );
        }

        return true;
    }

    public function getSummary(): array
    {
        return $this->repository->getSummary();
    }
}
