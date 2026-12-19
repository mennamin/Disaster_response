<?php
declare(strict_types=1);

require_once __DIR__ . '/../Repository/ResourceSupplyRep.php';
require_once __DIR__ . '/../Repository/AllocationRep.php';

/**
 * AllocationAlgo - resource allocation algorithm for the Disaster Response System.
 *
 * Author of this file: [your name]. This is new work.
 * It depends on (and does not replace) the Resource Supply module written by
 * Philopateer (ResourceSupplyRep). Stock is only ever changed through that
 * module, so there is a single source of truth for quantities.
 *
 * PROBLEM
 *   An incident needs several resources, e.g. 20 medical kits and 3 ambulances.
 *   Different departments hold different amounts of each resource. Decide which
 *   department supplies how much, record it, and reduce the stock safely.
 *
 * ALGORITHM (per resource requirement)
 *   1. Collect every supply row for that resource that has available stock.
 *   2. Order the candidates:
 *        a) the incident's own responsible department first (optional), then
 *        b) the largest available quantity first, so the fewest departments are
 *           involved, then
 *        c) the lowest supply id, so the result is deterministic.
 *   3. Walk the ordered list and take min(still needed, available) from each.
 *   4. Anything still missing at the end is reported as a shortage.
 *   Partial fulfilment is allowed by default: what exists is allocated and the
 *   shortage is reported. With allow_partial = false nothing is allocated unless
 *   every requirement can be met in full.
 *
 * CONSISTENCY
 *   allocate() runs inside one database transaction:
 *     lock the candidate supply rows (SELECT ... FOR UPDATE)
 *     -> compute the plan from the locked values
 *     -> reduce stock -> insert allocation records -> COMMIT.
 *   Any failure triggers ROLLBACK, so records and stock change together or not
 *   at all, and two simultaneous requests cannot take the same units.
 *
 * The incident's responsible department (incidents.department_id) and the
 * supplying department of each allocation are different things. Each
 * allocation record stores its own supplier.
 *
 * Contract expected from AllocationRep (next file):
 *   lockSuppliesByResource(array $normalizedNames): array
 *   insert(array $record): int
 *   lockById(int $id): ?array
 *   recordReturn(int $id, int $returnedQuantity, string $status): void
 */
class AllocationAlgo
{
    public const STATUS_ACTIVE = 'active';
    public const STATUS_PARTIALLY_RETURNED = 'partially_returned';
    public const STATUS_RETURNED = 'returned';

    private PDO $db;
    private ResourceSupplyRep $supplyRep;
    private AllocationRep $allocationRep;

    /** @var callable|null  fn(int $incidentId): bool - plug in the real incidents lookup */
    private $incidentExists;

    public function __construct(
        PDO $db,
        ResourceSupplyRep $supplyRep,
        AllocationRep $allocationRep,
        ?callable $incidentExists = null
    ) {
        $this->db = $db;
        $this->supplyRep = $supplyRep;
        $this->allocationRep = $allocationRep;
        $this->incidentExists = $incidentExists;
    }

    /* ------------------------------------------------------------------ */
    /* Pure planning step (no database access, easy to unit test)          */
    /* ------------------------------------------------------------------ */

    /**
     * @param array $requirements Output of normalizeRequirements()
     * @param array $supplies     Rows with id, department, resource_name, available_quantity, unit
     * @return array{lines: array, shortages: array}
     */
    public static function planAllocation(
        array $requirements,
        array $supplies,
        ?string $preferredDepartment = null
    ): array {
        $preferred = ($preferredDepartment !== null && trim($preferredDepartment) !== '')
            ? self::normalizeName($preferredDepartment)
            : null;

        $byResource = [];
        foreach ($supplies as $supply) {
            $byResource[self::normalizeName((string)$supply['resource_name'])][] = $supply;
        }

        $lines = [];
        $shortages = [];

        foreach ($requirements as $key => $requirement) {
            $candidates = $byResource[$key] ?? [];

            usort($candidates, static function (array $a, array $b) use ($preferred): int {
                $aPreferred = ($preferred !== null && self::normalizeName((string)$a['department']) === $preferred) ? 1 : 0;
                $bPreferred = ($preferred !== null && self::normalizeName((string)$b['department']) === $preferred) ? 1 : 0;
                if ($aPreferred !== $bPreferred) {
                    return $bPreferred <=> $aPreferred;
                }
                $byStock = (int)$b['available_quantity'] <=> (int)$a['available_quantity'];
                if ($byStock !== 0) {
                    return $byStock;
                }
                return (int)$a['id'] <=> (int)$b['id'];
            });

            $remaining = (int)$requirement['quantity'];

            foreach ($candidates as $candidate) {
                if ($remaining <= 0) {
                    break;
                }
                $available = (int)$candidate['available_quantity'];
                if ($available <= 0) {
                    continue;
                }
                $take = min($remaining, $available);
                $lines[] = [
                    'resource_supply_id' => (int)$candidate['id'],
                    'supplier_department' => (string)$candidate['department'],
                    'resource_name' => (string)$candidate['resource_name'],
                    'unit' => (string)($candidate['unit'] ?? 'unit'),
                    'quantity' => $take,
                ];
                $remaining -= $take;
            }

            if ($remaining > 0) {
                $shortages[] = [
                    'resource_name' => $requirement['resource_name'],
                    'required' => (int)$requirement['quantity'],
                    'allocated' => (int)$requirement['quantity'] - $remaining,
                    'shortage' => $remaining,
                ];
            }
        }

        return ['lines' => $lines, 'shortages' => $shortages];
    }

    /* ------------------------------------------------------------------ */
    /* Allocation                                                          */
    /* ------------------------------------------------------------------ */

    /**
     * @param int   $incidentId
     * @param array $requirements list of ['resource_name' => string, 'quantity' => int]
     * @param array $options      allow_partial (bool, default true),
     *                            preferred_department (string, optional)
     * @return array{incident_id:int, success:bool, fully_satisfied:bool, allocations:array, shortages:array, message:string}
     */
    public function allocate(int $incidentId, array $requirements, array $options = []): array
    {
        if ($incidentId <= 0) {
            throw new InvalidArgumentException('A valid incident id is required.');
        }

        $required = self::normalizeRequirements($requirements);

        if ($this->incidentExists !== null && !($this->incidentExists)($incidentId)) {
            throw new DomainException('Incident not found.');
        }

        $allowPartial = (bool)($options['allow_partial'] ?? true);
        $preferred = isset($options['preferred_department']) ? (string)$options['preferred_department'] : null;

        $startedHere = !$this->db->inTransaction();
        if ($startedHere) {
            $this->db->beginTransaction();
        }

        try {
            $supplies = $this->allocationRep->lockSuppliesByResource(array_keys($required));
            $plan = self::planAllocation($required, $supplies, $preferred);

            $shortages = $plan['shortages'];
            $canAllocate = $plan['lines'] !== [] && ($allowPartial || $shortages === []);

            if (!$canAllocate) {
                if ($startedHere) {
                    $this->db->rollBack();
                }
                return [
                    'incident_id' => $incidentId,
                    'success' => false,
                    'fully_satisfied' => false,
                    'allocations' => [],
                    'shortages' => $shortages,
                    'message' => $plan['lines'] === []
                        ? 'No stock is available for the requested resources.'
                        : 'Not enough stock to satisfy every requirement; nothing was allocated.',
                ];
            }

            $saved = [];
            foreach ($plan['lines'] as $line) {
                // Stock is changed only through the Resource Supply module.
                if (!$this->supplyRep->adjustAvailable($line['resource_supply_id'], -$line['quantity'])) {
                    throw new RuntimeException(
                        'Stock changed while allocating "' . $line['resource_name'] . '"; please retry.'
                    );
                }

                $line['allocation_id'] = $this->allocationRep->insert([
                    'incident_id' => $incidentId,
                    'resource_supply_id' => $line['resource_supply_id'],
                    'supplier_department' => $line['supplier_department'],
                    'resource_name' => $line['resource_name'],
                    'quantity' => $line['quantity'],
                    'status' => self::STATUS_ACTIVE,
                ]);
                $saved[] = $line;
            }

            if ($startedHere) {
                $this->db->commit();
            }

            return [
                'incident_id' => $incidentId,
                'success' => true,
                'fully_satisfied' => $shortages === [],
                'allocations' => $saved,
                'shortages' => $shortages,
                'message' => $shortages === []
                    ? 'All requested resources were allocated.'
                    : 'Resources were partially allocated; see shortages.',
            ];
        } catch (Throwable $e) {
            if ($startedHere && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /* ------------------------------------------------------------------ */
    /* Returning allocated resources                                       */
    /* ------------------------------------------------------------------ */

    /**
     * Return units of an allocation to the supplying department's stock.
     * If $quantity is null, everything still outstanding is returned.
     */
    public function releaseAllocation(int $allocationId, ?int $quantity = null): array
    {
        $startedHere = !$this->db->inTransaction();
        if ($startedHere) {
            $this->db->beginTransaction();
        }

        try {
            $row = $this->allocationRep->lockById($allocationId);
            if ($row === null) {
                throw new DomainException('Allocation not found.');
            }

            $allocated = (int)$row['quantity'];
            $returned = (int)$row['returned_quantity'];
            $outstanding = $allocated - $returned;

            $toReturn = $quantity ?? $outstanding;
            if ($toReturn <= 0 || $toReturn > $outstanding) {
                throw new InvalidArgumentException(
                    'Return quantity must be between 1 and ' . $outstanding . '.'
                );
            }

            if (!$this->supplyRep->adjustAvailable((int)$row['resource_supply_id'], $toReturn)) {
                throw new RuntimeException('The stock record could not accept the returned quantity.');
            }

            $newReturned = $returned + $toReturn;
            $status = $newReturned >= $allocated
                ? self::STATUS_RETURNED
                : self::STATUS_PARTIALLY_RETURNED;

            $this->allocationRep->recordReturn($allocationId, $newReturned, $status);

            if ($startedHere) {
                $this->db->commit();
            }

            return [
                'allocation_id' => $allocationId,
                'returned_now' => $toReturn,
                'returned_total' => $newReturned,
                'outstanding' => $allocated - $newReturned,
                'status' => $status,
            ];
        } catch (Throwable $e) {
            if ($startedHere && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /* ------------------------------------------------------------------ */
    /* Helpers                                                             */
    /* ------------------------------------------------------------------ */

    /**
     * Validate the requirement list and merge duplicates of the same resource.
     * @return array<string, array{resource_name:string, quantity:int}>
     */
    public static function normalizeRequirements(array $requirements): array
    {
        $result = [];

        foreach ($requirements as $item) {
            $name = trim((string)($item['resource_name'] ?? ''));
            $quantity = filter_var($item['quantity'] ?? null, FILTER_VALIDATE_INT);

            if ($name === '') {
                throw new InvalidArgumentException('Each requirement needs a resource name.');
            }
            if ($quantity === false || $quantity <= 0) {
                throw new InvalidArgumentException('Quantity for "' . $name . '" must be a positive whole number.');
            }

            $key = self::normalizeName($name);
            if (isset($result[$key])) {
                $result[$key]['quantity'] += $quantity;
            } else {
                $result[$key] = ['resource_name' => $name, 'quantity' => $quantity];
            }
        }

        if ($result === []) {
            throw new InvalidArgumentException('At least one resource requirement is required.');
        }

        return $result;
    }

    public static function normalizeName(string $name): string
    {
        $name = trim($name);
        return function_exists('mb_strtolower') ? mb_strtolower($name) : strtolower($name);
    }
}
