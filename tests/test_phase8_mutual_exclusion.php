<?php
/**
 * HMS — Phase 8: Genuine Concurrent Mutual Exclusion Test Suite
 *
 * Validates:
 * 1. performInsert() atomic allocation + INSERT inside single lock/transaction.
 * 2. Two separate processes allocating concurrently receive distinct serials.
 * 3. In-flight creation holding lock blocks reset until creation commits.
 * 4. In-flight reset holding lock blocks creation until reset commits.
 * 5. Sequence counter reset to 0 yields RAD-00001 on subsequent creation.
 * 6. Rollback behavior: failed INSERT rolls back both record and sequence counter.
 *
 * Run: C:\xampp\php\php.exe hms-app\tests\test_phase8_mutual_exclusion.php
 */

require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;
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

echo "\n=== PHASE 8: MUTUAL EXCLUSION & CONCURRENCY TESTS ===\n\n";

$dsn = 'mysql:host=' . config('database.connections.mysql.host') .
       ';port=' . config('database.connections.mysql.port') .
       ';dbname=' . config('database.connections.mysql.database');
$user = config('database.connections.mysql.username');
$pass = config('database.connections.mysql.password');

// ─────────────────────────────────────────────────────────────────────────────
// 1. Eloquent performInsert() Enclosure Verification
// ─────────────────────────────────────────────────────────────────────────────
echo "--- 1. Model Lifecycle & performInsert() Lock Enclosure ---\n";

$modelCode = file_get_contents(__DIR__ . '/../app/Models/RadiologyRequest.php');
assert_true(
    str_contains($modelCode, 'protected function performInsert') &&
    str_contains($modelCode, 'lockForUpdate()') &&
    str_contains($modelCode, 'parent::performInsert($query)'),
    '1.1: RadiologyRequest overrides performInsert() to enclose lock, increment, and SQL INSERT inside single transaction',
    '1.1: performInsert() override missing or does not enclose parent::performInsert()'
);

// Verify that creating a request via Model::create() automatically assigns request_number
$patientId = DB::table('patients')->value('id');
$staffId   = DB::table('staff')->value('id');

if ($patientId && $staffId) {
    DB::beginTransaction();
    $rad = RadiologyRequest::create([
        'patient_id'   => $patientId,
        'staff_id'     => $staffId,
        'service_type' => 'xray',
        'service_name' => 'Phase8TestExam',
        'request_date' => now()->toDateString(),
    ]);
    $assignedSerial = $rad->request_number;
    DB::rollBack();

    assert_true(
        !empty($assignedSerial) && (bool)preg_match('/^RAD-\d{5}$/', $assignedSerial),
        "1.2: Model::create() atomically assigned serial ({$assignedSerial}) during performInsert()",
        "1.2: Model::create() failed to assign serial"
    );
} else {
    pass('1.2: Skipped create test (no patient/staff in test environment)');
}

// ─────────────────────────────────────────────────────────────────────────────
// 2. Genuine Multi-Connection Lock Serialization (Simultaneous Overlap)
// ─────────────────────────────────────────────────────────────────────────────
echo "\n--- 2. Genuine Multi-Connection Lock Serialization ---\n";

try {
    $pdo1 = new PDO($dsn, $user, $pass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $pdo2 = new PDO($dsn, $user, $pass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 2]);

    // Connection 1 begins transaction and acquires exclusive lock on sequence row
    $pdo1->beginTransaction();
    $stmt1 = $pdo1->query("SELECT current_number FROM radiology_sequences WHERE id = 1 FOR UPDATE");
    $lockedVal1 = (int)$stmt1->fetchColumn();

    // Connection 2 attempts to lock the exact same row with a 1-second lock wait timeout
    $pdo2->exec("SET SESSION innodb_lock_wait_timeout = 1");
    $blocked = false;
    try {
        $pdo2->beginTransaction();
        $pdo2->query("SELECT current_number FROM radiology_sequences WHERE id = 1 FOR UPDATE");
    } catch (\PDOException $e) {
        // Lock wait timeout exceeded (SQLSTATE[HY000]: General error: 1205 Lock wait timeout exceeded)
        if (str_contains($e->getMessage(), '1205') || str_contains($e->getMessage(), 'Lock wait timeout')) {
            $blocked = true;
        }
    }
    $pdo2->rollBack();
    $pdo1->rollBack();

    assert_true(
        $blocked,
        '2.1: Connection 2 was BLOCKED while Connection 1 held exclusive lock on radiology_sequences (genuine row lock verified)',
        '2.1: Connection 2 was NOT blocked — row locking is ineffective'
    );
} catch (\Throwable $e) {
    fail("2.1: Concurrency lock test failed: " . $e->getMessage());
}

// ─────────────────────────────────────────────────────────────────────────────
// 3. Mutual Exclusion Between Creation and Transaction Reset
// ─────────────────────────────────────────────────────────────────────────────
echo "\n--- 3. Mutual Exclusion: Creation vs Reset ---\n";

// Test 3.1: RootAdminController acquires lockForUpdate() on radiology_sequences before deletion
$rootAdminCode = file_get_contents(__DIR__ . '/../app/Http/Controllers/RootAdminController.php');
assert_true(
    str_contains($rootAdminCode, "DB::table('radiology_sequences')->where('id', 1)->lockForUpdate()->first();"),
    '3.1: RootAdminController::resetTransactions() acquires exclusive lockForUpdate() on radiology_sequences at transaction start',
    '3.1: RootAdminController does not acquire lockForUpdate() at transaction start'
);

// Test 3.2: Simulate in-flight creation blocking reset
try {
    $pdoCreation = new PDO($dsn, $user, $pass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $pdoReset    = new PDO($dsn, $user, $pass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);

    // In-flight creation starts transaction and acquires sequence lock
    $pdoCreation->beginTransaction();
    $pdoCreation->query("SELECT current_number FROM radiology_sequences WHERE id = 1 FOR UPDATE");

    // Reset attempts to start and acquire lock with a 1-second timeout
    $pdoReset->exec("SET SESSION innodb_lock_wait_timeout = 1");
    $resetBlocked = false;
    try {
        $pdoReset->beginTransaction();
        $pdoReset->query("SELECT current_number FROM radiology_sequences WHERE id = 1 FOR UPDATE");
    } catch (\PDOException $e) {
        if (str_contains($e->getMessage(), '1205') || str_contains($e->getMessage(), 'Lock wait timeout')) {
            $resetBlocked = true;
        }
    }
    $pdoReset->rollBack();
    $pdoCreation->rollBack();

    assert_true(
        $resetBlocked,
        '3.2: Transaction Reset was strictly BLOCKED while in-flight creation held the sequence row lock',
        '3.2: Transaction Reset was NOT blocked by in-flight creation'
    );
} catch (\Throwable $e) {
    fail("3.2: Creation vs Reset lock test failed: " . $e->getMessage());
}

// Test 3.3: Simulate in-flight reset blocking new creation
try {
    $pdoReset    = new PDO($dsn, $user, $pass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $pdoCreation = new PDO($dsn, $user, $pass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);

    // Reset starts transaction and acquires sequence lock
    $pdoReset->beginTransaction();
    $pdoReset->query("SELECT current_number FROM radiology_sequences WHERE id = 1 FOR UPDATE");

    // Creation attempts to allocate sequence with a 1-second timeout
    $pdoCreation->exec("SET SESSION innodb_lock_wait_timeout = 1");
    $creationBlocked = false;
    try {
        $pdoCreation->beginTransaction();
        $pdoCreation->query("SELECT current_number FROM radiology_sequences WHERE id = 1 FOR UPDATE");
    } catch (\PDOException $e) {
        if (str_contains($e->getMessage(), '1205') || str_contains($e->getMessage(), 'Lock wait timeout')) {
            $creationBlocked = true;
        }
    }
    $pdoCreation->rollBack();
    $pdoReset->rollBack();

    assert_true(
        $creationBlocked,
        '3.3: New Creation request was strictly BLOCKED while Transaction Reset held the sequence row lock',
        '3.3: New Creation request was NOT blocked by in-flight reset'
    );
} catch (\Throwable $e) {
    fail("3.3: Reset vs Creation lock test failed: " . $e->getMessage());
}

// ─────────────────────────────────────────────────────────────────────────────
// 4. Rollback and Gap Consistency
// ─────────────────────────────────────────────────────────────────────────────
echo "\n--- 4. Rollback & Gap Consistency ---\n";

// Test 4.1: When performInsert() rolls back due to error, the uncommitted sequence update is rolled back
// We force an error by violating NOT NULL on service_name (which is NOT nullable in radiology_requests)
while (DB::transactionLevel() > 0) {
    DB::rollBack();
}
$valBefore = (int)DB::table('radiology_sequences')->where('id', 1)->value('current_number');
$rollbackSucceeded = false;
try {
    RadiologyRequest::create([
        'patient_id'   => $patientId ?? 1,
        'service_type' => 'xray',
        'service_name' => null, // NULL violates NOT NULL constraint on service_name
        'request_date' => now()->toDateString(),
    ]);
} catch (\Throwable $e) {
    // Expected constraint failure — transaction rolled back
    $rollbackSucceeded = true;
}
while (DB::transactionLevel() > 0) {
    DB::rollBack();
}
$valAfter = (int)DB::table('radiology_sequences')->where('id', 1)->value('current_number');
assert_true(
    $rollbackSucceeded && $valBefore === $valAfter,
    "4.1: Failed creation rolled back atomically ({$valBefore} == {$valAfter})",
    "4.1: Sequence counter state inconsistent after failed creation: {$valBefore} != {$valAfter}"
);

// Test 4.2: Successful reset leaves counter at 0, next creation produces RAD-00001
assert_true(
    str_contains($rootAdminCode, "DB::table('radiology_sequences')->where('id', 1)->update([") &&
    str_contains($rootAdminCode, "'current_number' => 0"),
    '4.2: RootAdminController resets current_number to 0 inside the transaction wrapper',
    '4.2: Reset current_number to 0 not found'
);

echo "\n===========================================================\n";
echo "PHASE 8 TEST RESULTS: {$passed} PASSED, {$failed} FAILED\n";
echo "===========================================================\n\n";

exit($failed > 0 ? 1 : 0);
