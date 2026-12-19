<?php
declare(strict_types=1);

/**
 * Tests for the allocation algorithm. Plain PHP, no framework.
 *
 * Run from the project root:   php Tests/AllocationAlgoTest.php
 *
 * Part 1 (pure logic) needs no database.
 * Part 2 (database) uses a SEPARATE database called disaster_response_test,
 * which it creates and wipes itself. It never touches your real data.
 * It reads the server, user and password from the project's .env
 * (servername, username, password) and ignores the dbname setting.
 * If MySQL is not reachable, Part 2 is skipped and Part 1 still runs.
 */

require_once __DIR__ . '/../Models/ResourceSupply.php';
require_once __DIR__ . '/../Repository/ResourceSupplyRep.php';
require_once __DIR__ . '/../Repository/AllocationRep.php';
require_once __DIR__ . '/../Services/AllocationAlgo.php';

const TEST_DB = 'disaster_response_test';

$passed = 0;
$failed = 0;

function check(string $name, bool $condition): void
{
    global $passed, $failed;
    if ($condition) {
        $passed++;
        echo "  PASS  $name\n";
    } else {
        $failed++;
        echo "  FAIL  $name\n";
    }
}

function expectThrows(string $name, string $class, callable $fn): void
{
    try {
        $fn();
        check($name . ' (nothing thrown)', false);
    } catch (Throwable $e) {
        check($name, $e instanceof $class);
    }
}

function supply(int $id, string $dept, string $resource, int $available): array
{
    return [
        'id' => $id,
        'department' => $dept,
        'resource_name' => $resource,
        'available_quantity' => $available,
        'unit' => 'unit',
    ];
}

function req(array ...$items): array
{
    return AllocationAlgo::normalizeRequirements($items);
}

/* ===================== PART 1: pure planning logic ===================== */
echo "\nPart 1 - planning logic (no database)\n";

$stock = [
    supply(1, 'Hospital', 'Medical kits', 15),
    supply(2, 'Rescue', 'Medical kits', 10),
    supply(3, 'Hospital', 'Ambulances', 2),
    supply(4, 'Rescue', 'Ambulances', 1),
    supply(5, 'Fire', 'Rescue equipment', 12),
];

// Worked example from the design notes
$plan = AllocationAlgo::planAllocation(req(
    ['resource_name' => 'Medical kits', 'quantity' => 20],
    ['resource_name' => 'Ambulances', 'quantity' => 3],
    ['resource_name' => 'Rescue equipment', 'quantity' => 10]
), $stock);

$pairs = array_map(static fn(array $l): string => $l['supplier_department'] . ':' . $l['resource_name'] . ':' . $l['quantity'], $plan['lines']);
check('multi-department split is correct', $pairs === [
    'Hospital:Medical kits:15',
    'Rescue:Medical kits:5',
    'Hospital:Ambulances:2',
    'Rescue:Ambulances:1',
    'Fire:Rescue equipment:10',
]);
check('no shortage when stock is sufficient', $plan['shortages'] === []);

// Shortage: 30 needed, 25 exist
$plan = AllocationAlgo::planAllocation(req(['resource_name' => 'Medical kits', 'quantity' => 30]), $stock);
check('shortage allocates everything that exists', array_sum(array_column($plan['lines'], 'quantity')) === 25);
check('shortage is reported as 5', $plan['shortages'][0]['shortage'] === 5 && $plan['shortages'][0]['allocated'] === 25);

// Never more than available
$plan = AllocationAlgo::planAllocation(req(['resource_name' => 'Ambulances', 'quantity' => 100]), $stock);
check('never allocates more than available', array_sum(array_column($plan['lines'], 'quantity')) === 3);

// Preferred department goes first
$plan = AllocationAlgo::planAllocation(req(['resource_name' => 'Medical kits', 'quantity' => 12]), $stock, 'rescue');
check('preferred department is used first', $plan['lines'][0]['supplier_department'] === 'Rescue' && $plan['lines'][0]['quantity'] === 10);

// Largest stock first, ties broken by lowest id
$tie = [supply(9, 'B', 'Boats', 5), supply(4, 'A', 'Boats', 5)];
$plan = AllocationAlgo::planAllocation(req(['resource_name' => 'Boats', 'quantity' => 3]), $tie);
check('tie goes to the lowest supply id', $plan['lines'][0]['resource_supply_id'] === 4);

// Zero-stock rows are skipped
$plan = AllocationAlgo::planAllocation(
    req(['resource_name' => 'Boats', 'quantity' => 2]),
    [supply(1, 'A', 'Boats', 0), supply(2, 'B', 'Boats', 4)]
);
check('empty stock rows are skipped', count($plan['lines']) === 1 && $plan['lines'][0]['resource_supply_id'] === 2);

// Resource with no stock at all
$plan = AllocationAlgo::planAllocation(req(['resource_name' => 'Helicopters', 'quantity' => 2]), $stock);
check('unknown resource gives full shortage', $plan['lines'] === [] && $plan['shortages'][0]['shortage'] === 2);

// Duplicate requirements are merged, case-insensitively
$merged = AllocationAlgo::normalizeRequirements([
    ['resource_name' => 'Medical kits', 'quantity' => 5],
    ['resource_name' => ' MEDICAL KITS ', 'quantity' => 7],
]);
check('duplicate requirements are merged', count($merged) === 1 && array_values($merged)[0]['quantity'] === 12);

// Validation
expectThrows('quantity 0 is rejected', InvalidArgumentException::class, fn() => req(['resource_name' => 'X', 'quantity' => 0]));
expectThrows('negative quantity is rejected', InvalidArgumentException::class, fn() => req(['resource_name' => 'X', 'quantity' => -3]));
expectThrows('non-numeric quantity is rejected', InvalidArgumentException::class, fn() => req(['resource_name' => 'X', 'quantity' => 'abc']));
expectThrows('empty name is rejected', InvalidArgumentException::class, fn() => req(['resource_name' => '  ', 'quantity' => 1]));
expectThrows('empty list is rejected', InvalidArgumentException::class, fn() => AllocationAlgo::normalizeRequirements([]));

/* ===================== PART 2: database scenarios ====================== */
echo "\nPart 2 - database scenarios (test database " . TEST_DB . ")\n";

class FailingAllocationRep extends AllocationRep
{
    private int $calls = 0;

    public function insert(array $record): int
    {
        if (++$this->calls >= 2) {
            throw new RuntimeException('simulated failure');
        }
        return parent::insert($record);
    }
}

try {
    $env = is_file(__DIR__ . '/../.env')
        ? (parse_ini_file(__DIR__ . '/../.env', false, INI_SCANNER_RAW) ?: [])
        : [];
    $host = $env['servername'] ?? 'localhost';
    $user = $env['username'] ?? 'root';
    $pass = $env['password'] ?? '';
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false, // same as the team's database class
    ];

    $server = new PDO("mysql:host={$host};charset=utf8mb4", $user, $pass, $options);
    $server->exec('CREATE DATABASE IF NOT EXISTS `' . TEST_DB . '` CHARACTER SET utf8mb4');
    $pdo = new PDO("mysql:host={$host};dbname=" . TEST_DB . ';charset=utf8mb4', $user, $pass, $options);
} catch (Throwable $e) {
    echo '  SKIPPED  database not reachable: ' . $e->getMessage() . "\n";
    $pdo = null;
}

if ($pdo !== null) {
    $pdo->exec('DROP TABLE IF EXISTS allocations');
    $pdo->exec('DROP TABLE IF EXISTS resource_supplies');
    $pdo->exec('DROP TABLE IF EXISTS incidents');
    // Minimal stand-in for the team's incidents table (same key type as Incident5.sql).
    $pdo->exec('CREATE TABLE incidents (id INT AUTO_INCREMENT PRIMARY KEY) ENGINE=InnoDB');
    $pdo->exec('INSERT INTO incidents (id) VALUES (101),(102),(103),(104),(105),(106),(107),(108)');
    $pdo->exec(file_get_contents(__DIR__ . '/../Database/Migrations/ResourceSupply.sql'));
    $pdo->exec(file_get_contents(__DIR__ . '/../Database/Migrations/Allocation6.sql'));

    $supplyRep = new ResourceSupplyRep($pdo);
    $allocRep = new AllocationRep($pdo);
    $algo = new AllocationAlgo($pdo, $supplyRep, $allocRep);

    $reset = function () use ($pdo, $supplyRep): void {
        $pdo->exec('DELETE FROM allocations');
        $pdo->exec('DELETE FROM resource_supplies');
        $supplyRep->create(new ResourceSupply('Hospital', 'Medical kits', 15, 15, 'kit'));
        $supplyRep->create(new ResourceSupply('Rescue', 'Medical kits', 10, 10, 'kit'));
        $supplyRep->create(new ResourceSupply('Hospital', 'Ambulances', 2, 2, 'vehicle'));
    };

    $available = function (string $dept, string $resource) use ($pdo): int {
        $stmt = $pdo->prepare('SELECT available_quantity FROM resource_supplies WHERE department = ? AND resource_name = ?');
        $stmt->execute([$dept, $resource]);
        return (int)$stmt->fetchColumn();
    };
    $countAllocations = fn(): int => (int)$pdo->query('SELECT COUNT(*) FROM allocations')->fetchColumn();

    // 1. Normal allocation across two departments
    $reset();
    $r = $algo->allocate(101, [['resource_name' => 'Medical kits', 'quantity' => 20]]);
    check('allocation succeeds and is fully satisfied', $r['success'] && $r['fully_satisfied']);
    check('stock reduced: Hospital 15 -> 0', $available('Hospital', 'Medical kits') === 0);
    check('stock reduced: Rescue 10 -> 5', $available('Rescue', 'Medical kits') === 5);
    check('one record per supplying department', $countAllocations() === 2);

    // 2. Allocation history for an incident
    $history = $allocRep->findByIncident(101);
    $suppliers = array_column($history, 'supplier_department');
    sort($suppliers);
    check('history lists both suppliers for the incident', $suppliers === ['Hospital', 'Rescue']);

    // 3. Partial fulfilment
    $reset();
    $r = $algo->allocate(102, [['resource_name' => 'Medical kits', 'quantity' => 30]]);
    check('partial allocation succeeds with shortage 5', $r['success'] && !$r['fully_satisfied'] && $r['shortages'][0]['shortage'] === 5);
    check('stock never negative after partial allocation', $available('Hospital', 'Medical kits') === 0 && $available('Rescue', 'Medical kits') === 0);

    // 4. All-or-nothing leaves everything unchanged
    $reset();
    $r = $algo->allocate(103, [['resource_name' => 'Medical kits', 'quantity' => 30]], ['allow_partial' => false]);
    check('all-or-nothing refuses when stock is short', $r['success'] === false);
    check('all-or-nothing changes no stock', $available('Hospital', 'Medical kits') === 15 && $available('Rescue', 'Medical kits') === 10);
    check('all-or-nothing writes no records', $countAllocations() === 0);

    // 5. Rollback when something fails half-way
    $reset();
    $failing = new AllocationAlgo($pdo, $supplyRep, new FailingAllocationRep($pdo));
    expectThrows('failure during allocation is reported', RuntimeException::class, fn() => $failing->allocate(104, [['resource_name' => 'Medical kits', 'quantity' => 20]]));
    check('rollback restored Hospital stock', $available('Hospital', 'Medical kits') === 15);
    check('rollback restored Rescue stock', $available('Rescue', 'Medical kits') === 10);
    check('rollback left no allocation records', $countAllocations() === 0);

    // 6. Returning resources
    $reset();
    $r = $algo->allocate(105, [['resource_name' => 'Medical kits', 'quantity' => 20]]);
    $hospitalAllocation = null;
    foreach ($r['allocations'] as $line) {
        if ($line['supplier_department'] === 'Hospital') {
            $hospitalAllocation = $line['allocation_id'];
        }
    }
    $ret = $algo->releaseAllocation($hospitalAllocation, 5);
    check('partial return sets status partially_returned', $ret['status'] === 'partially_returned' && $ret['outstanding'] === 10);
    check('partial return adds stock back', $available('Hospital', 'Medical kits') === 5);
    $ret = $algo->releaseAllocation($hospitalAllocation);
    check('full return sets status returned', $ret['status'] === 'returned');
    check('full return restores original stock', $available('Hospital', 'Medical kits') === 15);
    expectThrows('returning more than outstanding is rejected', InvalidArgumentException::class, fn() => $algo->releaseAllocation($hospitalAllocation, 1));
    expectThrows('returning an unknown allocation is rejected', DomainException::class, fn() => $algo->releaseAllocation(999999));

    // 7. Invalid input and missing incident
    $reset();
    expectThrows('invalid quantity is rejected before touching stock', InvalidArgumentException::class, fn() => $algo->allocate(106, [['resource_name' => 'Medical kits', 'quantity' => 0]]));
    $strict = new AllocationAlgo($pdo, $supplyRep, $allocRep, fn(int $id): bool => false);
    expectThrows('nonexistent incident is rejected', DomainException::class, fn() => $strict->allocate(107, [['resource_name' => 'Medical kits', 'quantity' => 1]]));
    check('rejected requests changed nothing', $available('Hospital', 'Medical kits') === 15 && $countAllocations() === 0);

    // 8. Several resources in one request
    $reset();
    $r = $algo->allocate(108, [
        ['resource_name' => 'Medical kits', 'quantity' => 20],
        ['resource_name' => 'Ambulances', 'quantity' => 2],
    ]);
    check('multi-resource request creates three records', $r['success'] && count($r['allocations']) === 3 && $countAllocations() === 3);
}

echo "\nResult: $passed passed, $failed failed\n";
exit($failed === 0 ? 0 : 1);
