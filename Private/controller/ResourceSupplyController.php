
<?php
declare(strict_types=1);

require_once __DIR__ . '/../Private/core/controller.php';
require_once __DIR__ . '/../Repository/ResourceSupplyRep.php';
require_once __DIR__ . '/../Services/ResourceSupplyService.php';

class ResourceSupplyController extends Controller
{
    private ResourceSupplyService $service;

    public function __construct(PDO $db)
    {
        $repository = new ResourceSupplyRep($db);
        $this->service = new ResourceSupplyService($repository);
    }

    public function index(?string $department = null): array
    {
        return [
            'success' => true,
            'summary' => $this->service->getSummary(),
            'supplies' => $this->service->listSupplies($department),
        ];
    }

    public function show(int $id): array
    {
        return [
            'success' => true,
            'supply' => $this->service->getSupply($id),
        ];
    }

    public function store(array $input): array
    {
        $id = $this->service->addSupply($input);

        return [
            'success' => true,
            'id' => $id,
            'message' => 'Resource supply created successfully.',
        ];
    }

    public function update(int $id, array $input): array
    {
        $this->service->updateSupply($id, $input);

        return [
            'success' => true,
            'message' => 'Resource supply updated successfully.',
        ];
    }

    public function destroy(int $id): array
    {
        $this->service->removeSupply($id);

        return [
            'success' => true,
            'message' => 'Resource supply deleted successfully.',
        ];
    }

    public function issue(int $id, int $quantity): array
    {
        if ($quantity <= 0) {
            throw new InvalidArgumentException(
                'Issue quantity must be greater than zero.'
            );
        }

        $this->service->adjustAvailableQuantity($id, -$quantity);

        return [
            'success' => true,
            'message' => 'Resource quantity issued successfully.',
        ];
    }

    public function returnStock(int $id, int $quantity): array
    {
        if ($quantity <= 0) {
            throw new InvalidArgumentException(
                'Return quantity must be greater than zero.'
            );
        }

        $this->service->adjustAvailableQuantity($id, $quantity);

        return [
            'success' => true,
            'message' => 'Resource quantity returned successfully.',
        ];
    }
}
