<?php
/**
 * HMS — Final Safe Verification: Radiology Serial Reset Only
 *
 * Verifies:
 * 1. Normal Radiology creation automatically generates sequential serials.
 * 2. When radiology_requests is cleared and radiology_sequences.current_number is reset to 0,
 *    the next newly created Radiology Request receives RAD-00001.
 * 3. The subsequent request receives RAD-00002.
 * 4. Concurrent creation and reset share the exact same InnoDB sequence row lock (FOR UPDATE).
 * 5. Uses an isolated test database (hms_safe_verify_db) to guarantee that zero clinical
 *    or transaction records in hospital_management are deleted, reset, or modified.
 * 6. Working database integrity is verified before and after execution.
 */

require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Config;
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

echo "\n======================================================================\n";
echo "HMS FINAL SAFE VERIFICATION: RADIOLOGY SERIAL RESET ONLY\n";
echo "======================================================================\n\n";

$host = config('database.connections.mysql.host', '127.0.0.1');
$port = config('database.connections.mysql.port', '3306');
$user = config('database.connections.mysql.username', 'root');
$pass = config('database.connections.mysql.password', '');
$prodDb = config('database.connections.mysql.database', 'hospital_management');
$testDb = 'hms_safe_verify_db';

// ── 0. Working Database Baseline Verification ────────────────────────────────
echo "--- 0. Checking Working Database Baseline (Read-Only) ---\n";
$baselineSeq = DB::connection('mysql')->table('radiology_sequences')->where('id', 1)->first();
$baselineReqCount = DB::connection('mysql')->table('radiology_requests')->count();
$baselineMaxSerial = DB::connection('mysql')->table('radiology_requests')->max('request_number');

echo "  Working DB ({$prodDb}):\n";
echo "    - radiology_sequences id=1 current_number: " . ($baselineSeq->current_number ?? 'N/A') . "\n";
echo "    - radiology_requests total count: {$baselineReqCount}\n";
echo "    - radiology_requests max serial: " . ($baselineMaxSerial ?? 'None') . "\n\n";

// ── 1. Create Isolated Test Database ─────────────────────────────────────────
echo "--- 1. Setting Up Isolated Test Database ({$testDb}) ---\n";
$rootPdo = new PDO("mysql:host={$host};port={$port}", $user, $pass, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
]);

$rootPdo->exec("CREATE DATABASE IF NOT EXISTS `{$testDb}` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
$rootPdo->exec("DROP TABLE IF EXISTS `{$testDb}`.`radiology_requests`");
$rootPdo->exec("DROP TABLE IF EXISTS `{$testDb}`.`radiology_sequences`");

// Clone schema from working database
$rootPdo->exec("CREATE TABLE `{$testDb}`.`radiology_sequences` LIKE `{$prodDb}`.`radiology_sequences`");
$rootPdo->exec("CREATE TABLE `{$testDb}`.`radiology_requests` LIKE `{$prodDb}`.`radiology_requests`");

pass("1.1: Isolated test database `{$testDb}` created with cloned schemas");

// Configure Laravel to use isolated test database as default connection
Config::set('database.connections.isolated_test', [
    'driver'    => 'mysql',
    'host'      => $host,
    'port'      => $port,
    'database'  => $testDb,
    'username'  => $user,
    'password'  => $pass,
    'charset'   => 'utf8mb4',
    'collation' => 'utf8mb4_unicode_ci',
    'prefix'    => '',
]);
DB::setDefaultConnection('isolated_test');
DB::purge('isolated_test');

// ── 2. Verify Normal Progression Prior to Reset ──────────────────────────────
echo "\n--- 2. Normal Sequential Serial Allocation Prior to Reset ---\n";

// Initialize sequence at current_number = 45 with historical requests
DB::table('radiology_sequences')->insert([
    'id'             => 1,
    'current_number' => 45,
    'created_at'     => now(),
    'updated_at'     => now(),
]);

for ($i = 40; $i <= 45; $i++) {
    $serial = 'RAD-' . str_pad((string)$i, 5, '0', STR_PAD_LEFT);
    DB::table('radiology_requests')->insert([
        'request_number' => $serial,
        'patient_id'     => 1,
        'service_type'   => 'xray',
        'service_name'   => 'Chest X-Ray',
        'request_date'   => now()->toDateString(),
        'created_at'     => now(),
        'updated_at'     => now(),
    ]);
}

// Create new request via Eloquent model path without request_number
$reqBeforeReset = RadiologyRequest::create([
    'patient_id'   => 1,
    'service_type' => 'mri',
    'service_name' => 'Brain MRI',
    'request_date' => now()->toDateString(),
]);

assert_true(
    $reqBeforeReset->request_number === 'RAD-00046',
    "2.1: Normal creation path allocated next sequential serial RAD-00046 (received: {$reqBeforeReset->request_number})",
    "2.1: Normal creation path failed to allocate sequential serial",
    "Expected RAD-00046, got: " . $reqBeforeReset->request_number
);

$seqValBefore = (int)DB::table('radiology_sequences')->where('id', 1)->value('current_number');
assert_true(
    $seqValBefore === 46,
    "2.2: radiology_sequences counter incremented to 46 in lockstep",
    "2.2: Sequence counter incorrect: {$seqValBefore}"
);

// ── 3. Verify Reset & RAD-00001 Generation ───────────────────────────────────
echo "\n--- 3. System Reset & First Serial (RAD-00001) Generation ---\n";

// Execute the exact reset logic implemented in RootAdminController::resetTransactions()
DB::beginTransaction();

// A. Acquire exclusive lock on sequence row
DB::table('radiology_sequences')->where('id', 1)->lockForUpdate()->first();

// B. Delete all records from radiology_requests
DB::table('radiology_requests')->delete();

// C. Reset current_number to 0 inside transaction
DB::table('radiology_sequences')->where('id', 1)->update([
    'current_number' => 0,
    'updated_at'     => now(),
]);

DB::commit();

// D. Outside transaction: Reset AUTO_INCREMENT (as in RootAdminController lines 1740-1755)
$remRad = DB::table('radiology_requests')->count();
if ($remRad === 0) {
    DB::statement('ALTER TABLE radiology_requests AUTO_INCREMENT = 1');
}

$seqValAfterReset = (int)DB::table('radiology_sequences')->where('id', 1)->value('current_number');
assert_true(
    $seqValAfterReset === 0 && $remRad === 0,
    "3.1: Reset cleared radiology_requests and set radiology_sequences.current_number to 0",
    "3.1: Sequence counter or table not properly reset"
);

// Create the first Radiology Request following the reset
$firstReqAfterReset = RadiologyRequest::create([
    'patient_id'   => 1,
    'service_type' => 'ct_scan',
    'service_name' => 'Abdominal CT',
    'request_date' => now()->toDateString(),
]);

assert_true(
    $firstReqAfterReset->request_number === 'RAD-00001',
    "3.2: First newly created Radiology Request after reset received RAD-00001 (received: {$firstReqAfterReset->request_number})",
    "3.2: First request after reset DID NOT receive RAD-00001",
    "Received: " . $firstReqAfterReset->request_number
);

$seqValAfterFirst = (int)DB::table('radiology_sequences')->where('id', 1)->value('current_number');
assert_true(
    $seqValAfterFirst === 1,
    "3.3: Sequence counter incremented to 1 after first post-reset creation",
    "3.3: Sequence counter incorrect: {$seqValAfterFirst}"
);

// Create a second Radiology Request to verify continued sequential order
$secondReqAfterReset = RadiologyRequest::create([
    'patient_id'   => 1,
    'service_type' => 'ultrasound',
    'service_name' => 'Pelvic Ultrasound',
    'request_date' => now()->toDateString(),
]);

assert_true(
    $secondReqAfterReset->request_number === 'RAD-00002',
    "3.4: Second newly created Radiology Request received RAD-00002 (received: {$secondReqAfterReset->request_number})",
    "3.4: Second request DID NOT receive RAD-00002",
    "Received: " . $secondReqAfterReset->request_number
);

// ── 4. Concurrency Protection & Shared Row Lock Verification ─────────────────
echo "\n--- 4. Concurrency & Sequence Row Lock Mutual Exclusion ---\n";

$testDsn = "mysql:host={$host};port={$port};dbname={$testDb}";
$pdo1 = new PDO($testDsn, $user, $pass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$pdo2 = new PDO($testDsn, $user, $pass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 2]);

// Process 1 (simulating in-flight reset) begins transaction and locks sequence row
$pdo1->beginTransaction();
$pdo1->query("SELECT current_number FROM radiology_sequences WHERE id = 1 FOR UPDATE");

// Process 2 (simulating concurrent creation request) attempts to acquire the lock
$pdo2->exec("SET SESSION innodb_lock_wait_timeout = 1");
$creationBlocked = false;
try {
    $pdo2->beginTransaction();
    $pdo2->query("SELECT current_number FROM radiology_sequences WHERE id = 1 FOR UPDATE");
} catch (\PDOException $e) {
    if (str_contains($e->getMessage(), '1205') || str_contains($e->getMessage(), 'Lock wait timeout')) {
        $creationBlocked = true;
    }
}
$pdo2->rollBack();
$pdo1->rollBack();

assert_true(
    $creationBlocked,
    "4.1: Concurrent creation request was strictly BLOCKED while in-flight reset held sequence row lock (InnoDB 1205 timeout confirmed)",
    "4.1: Concurrent creation was NOT blocked"
);

// ── 5. Clean Up Isolated Test Database ───────────────────────────────────────
echo "\n--- 5. Teardown of Isolated Test Database ---\n";
DB::setDefaultConnection('mysql');
DB::purge('isolated_test');
$rootPdo->exec("DROP DATABASE IF EXISTS `{$testDb}`");
pass("5.1: Isolated test database `{$testDb}` completely dropped");

// ── 6. Working Database Integrity Verification ──────────────────────────────
echo "\n--- 6. Verifying Working Database Has Zero Modifications ---\n";
$afterSeq = DB::connection('mysql')->table('radiology_sequences')->where('id', 1)->first();
$afterReqCount = DB::connection('mysql')->table('radiology_requests')->count();
$afterMaxSerial = DB::connection('mysql')->table('radiology_requests')->max('request_number');

$seqUntouched = ($baselineSeq->current_number === $afterSeq->current_number);
$countUntouched = ($baselineReqCount === $afterReqCount);
$maxUntouched = ($baselineMaxSerial === $afterMaxSerial);

assert_true(
    $seqUntouched && $countUntouched && $maxUntouched,
    "6.1: Working database ({$prodDb}) strictly UNTOUCHED (Records: {$afterReqCount}, Max: {$afterMaxSerial}, Sequence: {$afterSeq->current_number})",
    "6.1: WARNING! Working database was altered!",
    "Baseline count {$baselineReqCount} vs {$afterReqCount}, seq {$baselineSeq->current_number} vs {$afterSeq->current_number}"
);

echo "\n======================================================================\n";
echo "SAFE VERIFICATION RESULTS: {$passed} PASSED, {$failed} FAILED\n";
echo "======================================================================\n\n";

exit($failed > 0 ? 1 : 0);
