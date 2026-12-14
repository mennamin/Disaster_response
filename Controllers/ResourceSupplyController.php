<?php
declare(strict_types=1);

require_once __DIR__ . '/../Private/core/controller.php';
require_once __DIR__ . '/../Services/ResourceSupplyService.php';

/**
 * Resource Supply controller.
 *
 * This controller intentionally receives PDO through its constructor because
 * the repository ZIP currently contains no configured database connection.
 * Once the team database class is ready, pass its PDO instance here.
 */
class ResourceSupplyController extends Controller
{
    private ResourceSupplyService $service;

    public function __construct(PDO $db)
    {
        $repository = new ResourceSupplyRep($db);
        $repository->ensureTable();
        $this->service = new ResourceSupplyService($repository);
    }

    public function index(?string $department = null): array
    {
        return [
            'summary' => $this->service->getSummary(),
            'supplies' => $this->service->listSupplies($department),
        ];
    }

    public function show(int $id): array
    {
        return $this->service->getSupply($id);
    }

    public function store(array $input): array
    {
        $id = $this->service->addSupply($input);
        return ['success' => true, 'id' => $id, 'message' => 'Resource supply created successfully.'];
    }

    public function update(int $id, array $input): array
    {
        $this->service->updateSupply($id, $input);
        return ['success' => true, 'message' => 'Resource supply updated successfully.'];
    }

    public function destroy(int $id): array
    {
        $this->service->removeSupply($id);
        return ['success' => true, 'message' => 'Resource supply deleted successfully.'];
    }

    public function issue(int $id, int $quantity): array
    {
        if ($quantity <= 0) {
            throw new InvalidArgumentException('Issue quantity must be greater than zero.');
        }
        $this->service->adjustAvailableQuantity($id, -$quantity);
        return ['success' => true, 'message' => 'Resource quantity issued successfully.'];
    }

    public function returnStock(int $id, int $quantity): array
    {
        if ($quantity <= 0) {
            throw new InvalidArgumentException('Return quantity must be greater than zero.');
        }
        $this->service->adjustAvailableQuantity($id, $quantity);
        return ['success' => true, 'message' => 'Resource quantity returned successfully.'];
    }
}
