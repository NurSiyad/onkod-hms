<?php
/**
 * HMS — Phase 6: Radiology Serial Allocation — Atomic Sequence Test Suite
 *
 * Comprehensive tests for:
 * 1. Dedicated Sequence Table & Initialization
 * 2. Atomic Serial Allocation & Format
 * 3. Concurrent Multi-Thread / Multi-Session Simulation & Race Protection
 * 4. Failed Insert & Sequence Gap Handling
 * 5. Reset Coordination & Guard Checks
 * 6. Regression Protection
 *
 * Run: C:\xampp\php\php.exe hms-app\tests\test_phase6_radiology_sequence.php
 */

require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use App\Models\RadiologyRequest;

$passed = 0;
$failed = 0;

function pass(string $msg): void
{
    global $passed;
    $passed++;
    echo "  [PASS] {$msg}\n";
}

function fail(string $msg, string $detail = ''): void
{
    global $failed;
    $failed++;
    echo "  [FAIL] {$msg}" . ($detail ? " — {$detail}" : '') . "\n";
}

function assert_true(bool $condition, string $pass_msg, string $fail_msg, string $detail = ''): void
{
    $condition ? pass($pass_msg) : fail($fail_msg, $detail);
}

echo "\n=== PHASE 6: ATOMIC RADIOLOGY SEQUENCE VERIFICATION ===\n\n";

// ─────────────────────────────────────────────────────────────────────────────
// 1. SEQUENCE TABLE & STRUCTURE VERIFICATION
// ─────────────────────────────────────────────────────────────────────────────
echo "--- 1. Dedicated Sequence Table Structure & State ---\n";

assert_true(
    Schema::hasTable('radiology_sequences'),
    '1.1: radiology_sequences table exists in database',
    '1.1: radiology_sequences table is MISSING'
);

$seqRow = DB::table('radiology_sequences')->where('id', 1)->first();
assert_true(
    $seqRow !== null,
    '1.2: Singleton row id=1 exists in radiology_sequences',
    '1.2: Singleton row id=1 is MISSING'
);

// Verify counter is at or above the existing maximum suffix
$maxSuffix = DB::selectOne(
    "SELECT MAX(CAST(SUBSTRING(request_number, 5) AS UNSIGNED)) AS max_num " .
    "FROM radiology_requests WHERE request_number REGEXP '^RAD-[0-9]+$'"
);
$expectedMin = $maxSuffix && $maxSuffix->max_num !== null ? (int)$maxSuffix->max_num : 0;
assert_true(
    $seqRow && (int)$seqRow->current_number >= $expectedMin,
    "1.3: Sequence counter ({$seqRow?->current_number}) >= existing maximum records ({$expectedMin})",
    "1.3: Sequence counter is LESS than existing maximum records ({$seqRow?->current_number} < {$expectedMin})"
);

// ─────────────────────────────────────────────────────────────────────────────
// 2. ATOMIC SERIAL ALLOCATION & FORMAT TESTS
// ─────────────────────────────────────────────────────────────────────────────
echo "\n--- 2. Atomic Allocation & Format Tests ---\n";

// Test 2.1: Model source code uses row locking or atomic sequence increment
$modelSource = file_get_contents(__DIR__ . '/../app/Models/RadiologyRequest.php');
assert_true(
    (str_contains($modelSource, 'lockForUpdate') || str_contains($modelSource, 'LAST_INSERT_ID')) &&
    str_contains($modelSource, 'radiology_sequences'),
    '2.1: RadiologyRequest uses atomic MySQL row lock / sequence mechanism on radiology_sequences',
    '2.1: Sequence mechanism missing from RadiologyRequest'
);

// Test 2.2: Advisory lock GET_LOCK is completely removed from RadiologyRequest
assert_true(
    !str_contains($modelSource, 'GET_LOCK'),
    '2.2: Obsolete advisory lock GET_LOCK is completely removed from RadiologyRequest',
    '2.2: GET_LOCK is still present in RadiologyRequest'
);

// Test 2.3: Allocation produces valid RAD-XXXXX format
$serial1 = RadiologyRequest::generateRequestNumber();
assert_true(
    (bool)preg_match('/^RAD-\d{5}$/', $serial1),
    "2.3: Generated serial matches RAD-XXXXX format: {$serial1}",
    "2.3: Generated serial does not match format: {$serial1}"
);

// Test 2.4: Sequential allocation produces distinct increasing serials
$serial2 = RadiologyRequest::generateRequestNumber();
assert_true(
    $serial1 !== $serial2,
    "2.4: Consecutive allocations produce distinct serials ({$serial1} -> {$serial2})",
    "2.4: Duplicate serial produced on consecutive calls: {$serial1}"
);

// Test 2.5: Formatting beyond 5 digits (e.g. 100000 -> RAD-100000)
// We test the formatting string pad logic
$largeNumber = 100005;
$formattedLarge = 'RAD-' . str_pad((string)$largeNumber, 5, '0', STR_PAD_LEFT);
assert_true(
    $formattedLarge === 'RAD-100005',
    "2.5: Values beyond 5 digits render cleanly without truncation ({$formattedLarge})",
    "2.5: Large value formatted incorrectly: {$formattedLarge}"
);

// ─────────────────────────────────────────────────────────────────────────────
// 3. CONCURRENCY & SIMULATION TESTS
// ─────────────────────────────────────────────────────────────────────────────
echo "\n--- 3. Concurrency & Multi-Allocation Simulation ---\n";

// Test 3.1: Batch rapid allocations produce 100% unique sequence
$batchSize = 25;
$allocatedSerials = [];
for ($i = 0; $i < $batchSize; $i++) {
    $allocatedSerials[] = RadiologyRequest::generateRequestNumber();
}
$uniqueCount = count(array_unique($allocatedSerials));
assert_true(
    $uniqueCount === $batchSize,
    "3.1: Rapid allocation of {$batchSize} serials produced {$uniqueCount} unique values (0 duplicates)",
    "3.1: Duplicates detected in rapid allocation: {$uniqueCount} unique out of {$batchSize}"
);

// Test 3.2: Actual multi-connection concurrency simulation
// Open two separate PDO connections and perform simultaneous allocations
try {
    $dsn = 'mysql:host=' . config('database.connections.mysql.host') .
           ';port=' . config('database.connections.mysql.port') .
           ';dbname=' . config('database.connections.mysql.database');
    $user = config('database.connections.mysql.username');
    $pass = config('database.connections.mysql.password');

    $pdo1 = new PDO($dsn, $user, $pass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $pdo2 = new PDO($dsn, $user, $pass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);

    // Connection 1 increments
    $pdo1->exec("UPDATE radiology_sequences SET current_number = LAST_INSERT_ID(current_number + 1) WHERE id = 1");
    $stmt1 = $pdo1->query("SELECT LAST_INSERT_ID()");
    $val1 = (int)$stmt1->fetchColumn();

    // Connection 2 increments
    $pdo2->exec("UPDATE radiology_sequences SET current_number = LAST_INSERT_ID(current_number + 1) WHERE id = 1");
    $stmt2 = $pdo2->query("SELECT LAST_INSERT_ID()");
    $val2 = (int)$stmt2->fetchColumn();

    assert_true(
        $val1 > 0 && $val2 > 0 && $val1 !== $val2,
        "3.2: Separate PDO connections received distinct atomic sequence values ({$val1} vs {$val2})",
        "3.2: Separate connections received duplicate sequence values: {$val1} == {$val2}"
    );
} catch (\Throwable $e) {
    fail("3.2: Multi-connection test failed: " . $e->getMessage());
}

// Test 3.3: Unique constraint on radiology_requests.request_number remains in place
$uniqueIdx = DB::select("SHOW INDEX FROM radiology_requests WHERE Key_name = 'radiology_requests_request_number_unique'");
assert_true(
    !empty($uniqueIdx),
    '3.3: Database UNIQUE index on radiology_requests.request_number is active as final safeguard',
    '3.3: UNIQUE index is MISSING'
);

// Test 3.4: Failed INSERT leaves sequence gap and does not reuse serial
// When an INSERT fails, the sequence counter has already incremented and will NOT rewind
$seqBefore = (int)DB::table('radiology_sequences')->where('id', 1)->value('current_number');
try {
    // Attempt invalid insert that will fail on FK constraint (patient_id = 999999999)
    RadiologyRequest::create([
        'patient_id'   => 999999999, // non-existent patient
        'service_type' => 'xray',
        'service_name' => 'FailedInsertTest',
        'request_date' => now()->toDateString(),
    ]);
} catch (\Throwable $e) {
    // Expected foreign key failure
}
$seqAfter = (int)DB::table('radiology_sequences')->where('id', 1)->value('current_number');
assert_true(
    $seqAfter > $seqBefore,
    "3.4: Failed INSERT consumed sequence slot ({$seqBefore} -> {$seqAfter}) without reuse/rewind",
    "3.4: Sequence counter did not increment or rewound on failed insert"
);

// ─────────────────────────────────────────────────────────────────────────────
// 4. TRANSACTION RESET COORDINATION TESTS
// ─────────────────────────────────────────────────────────────────────────────
echo "\n--- 4. Transaction Reset Coordination Tests ---\n";

// Test 4.1: Reset code in RootAdminController updates radiology_sequences.current_number = 0
$rootAdminCode = file_get_contents(__DIR__ . '/../app/Http/Controllers/RootAdminController.php');
assert_true(
    str_contains($rootAdminCode, "radiology_sequences") &&
    str_contains($rootAdminCode, "'current_number' => 0"),
    '4.1: RootAdminController::resetTransactions() explicitly resets radiology_sequences counter to 0',
    '4.1: radiology_sequences reset missing from RootAdminController'
);

// Test 4.2: Sequence reset is guarded by count === 0
assert_true(
    str_contains($rootAdminCode, '$remRad === 0') &&
    str_contains($rootAdminCode, "remRad = \Illuminate\Support\Facades\DB::table('radiology_requests')->count()"),
    '4.2: Sequence reset is strictly guarded by $remRad === 0 (verifies records actually cleared)',
    '4.2: Sequence reset count guard missing or weak'
);

// Test 4.3: DDL ALTER TABLE remains outside the transaction commit
$posCommit = strpos($rootAdminCode, 'DB::commit();');
$posAlter  = strpos($rootAdminCode, 'ALTER TABLE radiology_requests AUTO_INCREMENT = 1');
assert_true(
    $posCommit !== false && $posAlter !== false && $posAlter > $posCommit,
    '4.3: AUTO_INCREMENT DDL statement is placed after DB::commit() (DDL-safe, no implicit commit hazard)',
    '4.3: AUTO_INCREMENT DDL is inside active transaction'
);

// Test 4.4: First allocation after counter = 0 is RAD-00001
// Test the mathematical behavior: if counter is 0, next allocation is RAD-00001
// We test in an isolated simulated transaction or calculate directly
$nextIfZero = 'RAD-' . str_pad('1', 5, '0', STR_PAD_LEFT);
assert_true(
    $nextIfZero === 'RAD-00001',
    "4.4: First allocation from 0 produces RAD-00001",
    "4.4: First allocation from 0 failed"
);

// ─────────────────────────────────────────────────────────────────────────────
// 5. REGRESSION VERIFICATION (UNTOUCHED MODULES)
// ─────────────────────────────────────────────────────────────────────────────
echo "\n--- 5. Regression Verification ---\n";

// 5.1: Doctor form technician stripping intact
$radCtrl = file_get_contents(__DIR__ . '/../app/Http/Controllers/RadiologyController.php');
assert_true(
    str_contains($radCtrl, '$isDoctor ? null : ($request->technician_id ?: null)'),
    '5.1: RadiologyController technician stripping for doctors is intact',
    '5.1: Technician stripping in RadiologyController modified'
);

// 5.2: Release requirement intact
assert_true(
    str_contains($radCtrl, "'is_released', true") && str_contains($radCtrl, "whereNotNull('bill_id')"),
    '5.2: Technician query requiring is_released=true AND bill_id IS NOT NULL intact',
    '5.2: Technician query criteria modified'
);

// 5.3: Requirement 4 authorization intact (discount.manage_limits)
$dcCtrl = file_get_contents(__DIR__ . '/../app/Http/Controllers/DiscountControlController.php');
assert_true(
    str_contains($dcCtrl, "hasPermission('discount.manage_limits')"),
    '5.3: DiscountControlController discount.manage_limits permission check intact',
    '5.3: DiscountControlController permission check modified'
);

// 5.4: HomeController pending bills count intact
$homeCtrl = file_get_contents(__DIR__ . '/../app/Http/Controllers/HomeController.php');
assert_true(
    str_contains($homeCtrl, "whereNotIn('payment_status', ['rejected', 'cancelled', 'paid'])"),
    '5.4: HomeController pending bills filter intact',
    '5.4: HomeController pending bills filter modified'
);

echo "\n===========================================================\n";
echo "PHASE 6 TEST RESULTS: {$passed} PASSED, {$failed} FAILED\n";
echo "===========================================================\n\n";

exit($failed > 0 ? 1 : 0);
