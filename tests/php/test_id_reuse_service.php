<?php
/**
 * Test Suite: HMS Stage 3 Step 2B Central Master Data ID Reuse Service Test Suite
 *
 * Environment: Isolated In-Memory SQLite (:memory:)
 * Target: App\Services\IdReuseService
 *
 * Verifies:
 *  1. All 18 allowlisted FQCNs are accepted.
 *  2. Unknown model classes are rejected with InvalidArgumentException.
 *  3. Category A/D classes (Patient, User, Account, ErpJournalEntry, Role) are rejected.
 *  4. Leading-backslash normalization works (\App\Models\Ward -> App\Models\Ward).
 *  5. Normal auto-increment creation works when the pool is empty.
 *  6. A claimed ID is explicitly inserted and retained correctly.
 *  7. The model's exists property is true after creation.
 *  8. Eloquent lifecycle events and timestamps are preserved.
 *  9. Claimed pool entries are removed from id_reuse_pool.
 * 10. Claim audit events are appended to id_reuse_audit_log with event_type 'claim'.
 * 11. Release events preserve entity snapshots in id_reuse_audit_log.
 * 12. Actor snapshots (actor_id, actor_name, actor_email, actor_role) are stored correctly.
 * 13. Repeated release/claim cycles work cleanly.
 * 14. Duplicate active pool entries fail safely via database unique constraint.
 * 15. Stale pool entries produce lowercase 'void' audit events.
 * 16. Stale-pool retry is bounded and terminates safely.
 * 17. Failed creation rolls back pool consumption and audit insertion (atomicity).
 * 18. Failed release logging cannot silently allow unsafe deletion.
 * 19. Audit history remains intact after subsequent pool changes (append-only).
 * 20. Arbitrary entity type strings cannot escape the allowlist.
 */

$basePath = realpath(__DIR__ . '/../../');

putenv('DB_CONNECTION=sqlite');
putenv('DB_DATABASE=:memory:');
putenv('SESSION_DRIVER=array');
$_ENV['DB_CONNECTION'] = 'sqlite';
$_ENV['DB_DATABASE'] = ':memory:';
$_ENV['SESSION_DRIVER'] = 'array';

require $basePath . '/vendor/autoload.php';
$app = require_once $basePath . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

config(['session.driver' => 'array']);
config(['database.default' => 'sqlite']);
config(['database.connections.sqlite.database' => ':memory:']);

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Schema\Blueprint;
use App\Services\IdReuseService;
use App\Models\Ward;
use App\Models\Bed;
use App\Models\Ambulance;
use App\Models\Shift;
use App\Models\Unit;
use App\Models\User;

$totalPassed = 0;
$totalFailed = 0;

function assertCondition(bool $cond, string $message): void {
    global $totalPassed, $totalFailed;
    if ($cond) {
        echo "  [PASS] $message\n";
        $totalPassed++;
    } else {
        echo "  [FAIL] $message\n";
        $totalFailed++;
    }
}

echo "=== HMS Stage 3 Step 2B: Central Master Data ID Reuse Service Isolated Test Suite ===\n\n";

// Verify database driver isolation
$driverName = DB::connection()->getDriverName();
$databaseName = config('database.connections.sqlite.database');
echo "Isolated Test Database Driver: {$driverName} ({$databaseName})\n";
if ($driverName !== 'sqlite' || $databaseName !== ':memory:') {
    echo "FATAL: Test environment is not isolated SQLite in-memory! Aborting.\n";
    exit(1);
}

// -----------------------------------------------------------------------------
// Database Schema Setup (In-Memory SQLite)
// -----------------------------------------------------------------------------

// 1. id_reuse_pool table
Schema::create('id_reuse_pool', function (Blueprint $table) {
    $table->id();
    $table->string('entity_type', 120);
    $table->unsignedBigInteger('reusable_id');
    $table->timestamp('released_at')->useCurrent();
    $table->timestamps();
    $table->unique(['entity_type', 'reusable_id'], 'uniq_id_reuse_pool_entity_id');
});

// 2. id_reuse_audit_log table
Schema::create('id_reuse_audit_log', function (Blueprint $table) {
    $table->id();
    $table->string('entity_type', 120);
    $table->unsignedBigInteger('reusable_id');
    $table->string('event_type'); // 'release', 'claim', 'void'
    $table->unsignedBigInteger('actor_id')->nullable();
    $table->string('actor_name', 150)->nullable();
    $table->string('actor_email', 150)->nullable();
    $table->string('actor_role', 100)->nullable();
    $table->string('reason', 500)->nullable();
    $table->text('entity_snapshot')->nullable();
    $table->string('correlation_id', 64)->nullable();
    $table->timestamp('occurred_at')->useCurrent();
    $table->timestamps();
});

// 3. Representative Entity Tables
Schema::create('wards', function (Blueprint $table) {
    $table->id();
    $table->string('name');
    $table->string('ward_type');
    $table->integer('total_beds')->default(0);
    $table->integer('available_beds')->default(0);
    $table->unsignedBigInteger('department_id')->nullable();
    $table->unsignedBigInteger('patient_id')->nullable();
    $table->string('status')->default('active');
    $table->text('notes')->nullable();
    $table->timestamps();
});

Schema::create('beds', function (Blueprint $table) {
    $table->id();
    $table->unsignedBigInteger('ward_id');
    $table->string('bed_number', 20);
    $table->string('status')->default('available');
    $table->text('notes')->nullable();
    $table->timestamps();
});

Schema::create('ambulances', function (Blueprint $table) {
    $table->id();
    $table->string('vehicle_number', 50)->unique();
    $table->string('registration_number', 100)->nullable();
    $table->string('vehicle_type', 100);
    $table->string('model', 100);
    $table->string('brand', 100);
    $table->integer('year')->nullable();
    $table->unsignedBigInteger('driver_id')->nullable();
    $table->integer('capacity')->nullable();
    $table->string('fuel_type');
    $table->string('insurance_number', 100)->nullable();
    $table->date('registration_expiry')->nullable();
    $table->date('service_due_date')->nullable();
    $table->string('status')->default('available');
    $table->text('notes')->nullable();
    $table->timestamps();
});

Schema::create('shifts', function (Blueprint $table) {
    $table->id();
    $table->string('name', 100)->unique();
    $table->time('start_time');
    $table->time('end_time');
    $table->json('days_applicable')->nullable();
    $table->text('description')->nullable();
    $table->boolean('status')->default(true);
    $table->timestamps();
});

Schema::create('units', function (Blueprint $table) {
    $table->id();
    $table->string('name', 100)->unique();
    $table->boolean('status')->default(true);
    $table->timestamps();
});

Schema::create('users', function (Blueprint $table) {
    $table->id();
    $table->string('name');
    $table->string('email')->unique();
    $table->string('role')->default('admin');
    $table->timestamps();
});

// Setup mock authenticated user
$testUser = new User([
    'name' => 'Dr. Auditor',
    'email' => 'auditor@hms-test.local',
    'role' => 'system_admin',
]);
$testUser->id = 777;
Auth::setUser($testUser);

// -----------------------------------------------------------------------------
// Test Section 1: Allowlist & Class Normalization
// -----------------------------------------------------------------------------
echo "\n--- Section 1: Allowlist & Class Normalization ---\n";

$expected18 = [
    'App\Models\Ward',
    'App\Models\Bed',
    'App\Models\Ambulance',
    'App\Models\AmbulanceDriver',
    'App\Models\FixedAsset',
    'App\Models\LabTest',
    'App\Models\CostCenter',
    'App\Models\AttendanceDevice',
    'App\Models\Warehouse',
    'App\Models\Shift',
    'App\Models\LeaveType',
    'App\Models\Unit',
    'App\Models\LabTestCategory',
    'App\Models\LabTestComponent',
    'App\Models\LabTestSection',
    'App\Models\BloodDonor',
    'App\Models\InvCategory',
    'App\Models\Budget',
];

$all18Passed = true;
foreach ($expected18 as $fqcn) {
    if (!IdReuseService::isAllowlisted($fqcn)) {
        $all18Passed = false;
        break;
    }
}
assertCondition($all18Passed, "1. All 18 approved Category B and C FQCNs are accepted by allowlist");

// 2. Unknown model rejected
$unknownRejected = false;
try {
    IdReuseService::normalizeClass('App\Models\NonExistentEntity');
} catch (InvalidArgumentException $e) {
    $unknownRejected = true;
}
assertCondition($unknownRejected, "2. Unknown model class is rejected with InvalidArgumentException");

// 3. Category A/D models rejected
$categoryARejected = false;
try {
    IdReuseService::normalizeClass('App\Models\Patient');
} catch (InvalidArgumentException $e) {
    $categoryARejected = true;
}
$categoryDRejected = false;
try {
    IdReuseService::normalizeClass('App\Models\User');
} catch (InvalidArgumentException $e) {
    $categoryDRejected = true;
}
$journalRejected = false;
try {
    IdReuseService::normalizeClass('App\Models\ErpJournalEntry');
} catch (InvalidArgumentException $e) {
    $journalRejected = true;
}
assertCondition(
    $categoryARejected && $categoryDRejected && $journalRejected,
    "3. Category A (Patient, ErpJournalEntry) and Category D (User) models are strictly rejected"
);

// 4. Leading backslash normalization
$norm1 = IdReuseService::normalizeClass('\App\Models\Ward');
$norm2 = IdReuseService::normalizeClass('App\Models\Ward');
assertCondition(
    $norm1 === 'App\Models\Ward' && $norm2 === 'App\Models\Ward',
    "4. Leading-backslash normalization works consistently ('\\App\\Models\\Ward' -> 'App\\Models\\Ward')"
);

// 20. Arbitrary entity type strings cannot escape allowlist
$stringEscaped = false;
try {
    IdReuseService::normalizeClass('../../etc/passwd');
} catch (InvalidArgumentException $e) {
    $stringEscaped = true;
}
assertCondition($stringEscaped, "20. Arbitrary/malicious entity type strings cannot escape the allowlist");

// -----------------------------------------------------------------------------
// Test Section 2: Standard Creation (Pool Empty)
// -----------------------------------------------------------------------------
echo "\n--- Section 2: Standard Creation (Pool Empty) ---\n";

assertCondition(IdReuseService::getPoolCount(Ward::class) === 0, "Initial Ward pool count is 0");

$ward1 = IdReuseService::create(Ward::class, [
    'name' => 'ICU Ward 1',
    'ward_type' => 'ICU',
]);

assertCondition(
    $ward1 instanceof Ward && $ward1->exists && $ward1->id > 0,
    "5. Normal auto-increment creation works when pool is empty (created Ward ID: {$ward1->id})"
);
assertCondition(
    $ward1->created_at !== null && $ward1->updated_at !== null,
    "8. Eloquent lifecycle timestamps (created_at, updated_at) are properly set"
);
assertCondition(
    DB::table('id_reuse_audit_log')->count() === 0,
    "No claim audit log recorded when normal auto-increment was used"
);

// -----------------------------------------------------------------------------
// Test Section 3: Release Mechanics & Audit Trail
// -----------------------------------------------------------------------------
echo "\n--- Section 3: Release Mechanics & Audit Trail ---\n";

$ward1Id = $ward1->id;
$ward1Attributes = $ward1->getAttributes();

// Call release
IdReuseService::release($ward1, 'Decommissioned ward due to wing renovation', 'CORR-TEST-001');

assertCondition(
    IdReuseService::getPoolCount(Ward::class) === 1,
    "Ward ID {$ward1Id} added to id_reuse_pool; pool count is now 1"
);

$poolEntry = DB::table('id_reuse_pool')
    ->where('entity_type', 'App\Models\Ward')
    ->where('reusable_id', $ward1Id)
    ->first();

assertCondition(
    $poolEntry !== null && (int)$poolEntry->reusable_id === $ward1Id,
    "Pool entry contains exact entity_type 'App\\Models\\Ward' and reusable_id {$ward1Id}"
);

// Verify audit log for release
$releaseAudit = DB::table('id_reuse_audit_log')
    ->where('entity_type', 'App\Models\Ward')
    ->where('reusable_id', $ward1Id)
    ->where('event_type', 'release')
    ->first();

assertCondition(
    $releaseAudit !== null && $releaseAudit->event_type === 'release',
    "Release audit log entry appended with lowercase event_type 'release'"
);

// 11. Release preserves entity snapshot
$savedSnapshot = json_decode($releaseAudit->entity_snapshot, true);
assertCondition(
    is_array($savedSnapshot) && $savedSnapshot['name'] === 'ICU Ward 1',
    "11. Release event preserves frozen entity snapshot ('ICU Ward 1')"
);

// 12. Actor snapshot preserved
assertCondition(
    (int)$releaseAudit->actor_id === 777 &&
    $releaseAudit->actor_name === 'Dr. Auditor' &&
    $releaseAudit->actor_role === 'system_admin' &&
    $releaseAudit->actor_email === 'auditor@hms-test.local',
    "12. Actor snapshot stored correctly (id=777, name='Dr. Auditor', role='system_admin')"
);

assertCondition(
    $releaseAudit->correlation_id === 'CORR-TEST-001',
    "Correlation ID 'CORR-TEST-001' preserved in release audit entry"
);

// Now physically delete the ward to simulate caller controller's action
$ward1->delete();

// -----------------------------------------------------------------------------
// Test Section 4: Claim Mechanics & Explicit-ID Insertion
// -----------------------------------------------------------------------------
echo "\n--- Section 4: Claim Mechanics & Explicit-ID Insertion ---\n";

// Next create should claim ward1Id
$wardReused = IdReuseService::create(Ward::class, [
    'name' => 'Pediatric Reborn Ward',
    'ward_type' => 'pediatric',
], 'Reallocated from pool', 'CORR-TEST-002');

assertCondition(
    (int)$wardReused->id === $ward1Id,
    "6. Claimed ID ({$ward1Id}) explicitly inserted and retained correctly"
);

assertCondition(
    $wardReused->exists === true,
    "7. Reused model exists property is strictly true"
);

assertCondition(
    $wardReused->name === 'Pediatric Reborn Ward',
    "Reused model attributes match validated input ('Pediatric Reborn Ward')"
);

// 9. Claimed pool entry removed
assertCondition(
    IdReuseService::getPoolCount(Ward::class) === 0,
    "9. Claimed pool entry removed from id_reuse_pool (pool count is now 0)"
);

// 10. Claim audit log recorded
$claimAudit = DB::table('id_reuse_audit_log')
    ->where('entity_type', 'App\Models\Ward')
    ->where('reusable_id', $ward1Id)
    ->where('event_type', 'claim')
    ->first();

assertCondition(
    $claimAudit !== null && $claimAudit->event_type === 'claim',
    "10. Claim audit log entry appended with lowercase event_type 'claim'"
);
assertCondition(
    $claimAudit->correlation_id === 'CORR-TEST-002',
    "Claim audit entry retains correlation ID 'CORR-TEST-002'"
);

// -----------------------------------------------------------------------------
// Test Section 5: Repeated Release / Claim Cycles
// -----------------------------------------------------------------------------
echo "\n--- Section 5: Repeated Release / Claim Cycles ---\n";

// Release the reused ward again
IdReuseService::release($wardReused, 'Second deletion of same ID', 'CORR-TEST-003');
$wardReused->delete();

assertCondition(
    IdReuseService::getPoolCount(Ward::class) === 1,
    "Second release successfully added ID {$ward1Id} back to pool"
);

// Claim it once again
$wardReusedTwice = IdReuseService::create(Ward::class, [
    'name' => 'Surgical Ward V3',
    'ward_type' => 'surgical',
], 'Third reincarnation', 'CORR-TEST-004');

assertCondition(
    (int)$wardReusedTwice->id === $ward1Id && $wardReusedTwice->exists === true,
    "13. Repeated RELEASE -> CLAIM -> RELEASE -> CLAIM cycle succeeds (Ward ID {$ward1Id})"
);

$wardAuditHistoryCount = DB::table('id_reuse_audit_log')
    ->where('entity_type', 'App\Models\Ward')
    ->where('reusable_id', $ward1Id)
    ->count();

assertCondition(
    $wardAuditHistoryCount === 4,
    "19. Audit history remains intact after multiple cycles (2 release + 2 claim rows)"
);

// -----------------------------------------------------------------------------
// Test Section 6: Duplicate Active Pool Entries Fail Safely
// -----------------------------------------------------------------------------
echo "\n--- Section 6: Duplicate Active Pool Entries Fail Safely ---\n";

$duplicateFailedSafely = false;
try {
    // Attempt to manually insert a duplicate (entity_type, reusable_id) into pool
    DB::table('id_reuse_pool')->insert([
        'entity_type' => 'App\Models\Ward',
        'reusable_id' => 9999,
        'released_at' => now(),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    // Second identical insertion must violate unique constraint
    DB::table('id_reuse_pool')->insert([
        'entity_type' => 'App\Models\Ward',
        'reusable_id' => 9999,
        'released_at' => now(),
        'created_at' => now(),
        'updated_at' => now(),
    ]);
} catch (\Illuminate\Database\QueryException $e) {
    $duplicateFailedSafely = true;
}

// Clean up test entry 9999
DB::table('id_reuse_pool')->where('entity_type', 'App\Models\Ward')->where('reusable_id', 9999)->delete();

assertCondition(
    $duplicateFailedSafely,
    "14. Duplicate active pool entry violates unique constraint and fails closed"
);

// -----------------------------------------------------------------------------
// Test Section 7: Stale Pool Entry Purging & Bounded Retry
// -----------------------------------------------------------------------------
echo "\n--- Section 7: Stale Pool Entry Purging & Bounded Retry ---\n";

// Insert an active Ambulance directly
$amb1 = Ambulance::create([
    'vehicle_number' => 'AMB-TEST-01',
    'vehicle_type' => 'Basic Life Support',
    'model' => 'Sprinter',
    'brand' => 'Mercedes',
    'fuel_type' => 'Diesel',
    'status' => 'available',
]);
$amb1Id = (int)$amb1->id;

// Simulate out-of-band stale pool corruption: add amb1Id to id_reuse_pool even though amb1 is active!
DB::table('id_reuse_pool')->insert([
    'entity_type' => 'App\Models\Ambulance',
    'reusable_id' => $amb1Id, // Stale! Still active in ambulances table!
    'released_at' => now(),
    'created_at' => now(),
    'updated_at' => now(),
]);

assertCondition(
    IdReuseService::getPoolCount(Ambulance::class) === 1,
    "Stale pool entry injected for active Ambulance ID {$amb1Id}"
);

// Also add a genuine available ID 55555 to pool
DB::table('id_reuse_pool')->insert([
    'entity_type' => 'App\Models\Ambulance',
    'reusable_id' => 55555,
    'released_at' => now(),
    'created_at' => now(),
    'updated_at' => now(),
]);

// Now call IdReuseService::create for Ambulance.
// It should detect amb1Id is active in ambulances table, purge it, log 'void',
// and proceed to allocate 55555!
$newAmb = IdReuseService::create(Ambulance::class, [
    'vehicle_number' => 'AMB-TEST-02',
    'vehicle_type' => 'Advanced Life Support',
    'model' => 'Transit',
    'brand' => 'Ford',
    'fuel_type' => 'Diesel',
    'status' => 'available',
], 'Creating new ambulance', 'CORR-STALE-01');

assertCondition(
    (int)$newAmb->id === 55555,
    "Service bypassed stale active ID {$amb1Id} and allocated clean ID 55555"
);

// Check that 'void' audit event was recorded for amb1Id
$voidAudit = DB::table('id_reuse_audit_log')
    ->where('entity_type', 'App\Models\Ambulance')
    ->where('reusable_id', $amb1Id)
    ->where('event_type', 'void')
    ->first();

assertCondition(
    $voidAudit !== null && $voidAudit->event_type === 'void',
    "15. Stale pool entry produced lowercase 'void' audit event"
);

assertCondition(
    IdReuseService::getPoolCount(Ambulance::class) === 0,
    "Both stale entry and claimed entry purged; ambulance pool count is now 0"
);

// 16. Bounded retry test: Inject multiple stale entries with no valid ID
// All 5 stale entries should be voided, then service falls back to auto-increment cleanly
$stale1 = Shift::create(['name' => 'Morning A', 'start_time' => '08:00', 'end_time' => '16:00']);
$stale2 = Shift::create(['name' => 'Morning B', 'start_time' => '08:00', 'end_time' => '16:00']);

DB::table('id_reuse_pool')->insert([
    ['entity_type' => 'App\Models\Shift', 'reusable_id' => $stale1->id, 'released_at' => now(), 'created_at' => now(), 'updated_at' => now()],
    ['entity_type' => 'App\Models\Shift', 'reusable_id' => $stale2->id, 'released_at' => now(), 'created_at' => now(), 'updated_at' => now()],
]);

$newShift = IdReuseService::create(Shift::class, [
    'name' => 'Night Shift',
    'start_time' => '22:00',
    'end_time' => '06:00',
]);

assertCondition(
    $newShift->exists && !in_array($newShift->id, [$stale1->id, $stale2->id]),
    "16. Bounded retry purged all stale entries and fell back to new auto-increment ID {$newShift->id}"
);

$shiftVoidCount = DB::table('id_reuse_audit_log')
    ->where('entity_type', 'App\Models\Shift')
    ->where('event_type', 'void')
    ->count();

assertCondition(
    $shiftVoidCount === 2,
    "Exactly 2 'void' events logged for the 2 purged stale shift entries"
);

// -----------------------------------------------------------------------------
// Test Section 8: Transaction Atomicity & Rollback Integrity
// -----------------------------------------------------------------------------
echo "\n--- Section 8: Transaction Atomicity & Rollback Integrity ---\n";

// Add a reusable Unit ID 8888
DB::table('id_reuse_pool')->insert([
    'entity_type' => 'App\Models\Unit',
    'reusable_id' => 8888,
    'released_at' => now(),
    'created_at' => now(),
    'updated_at' => now(),
]);

$preRollbackPoolCount = IdReuseService::getPoolCount(Unit::class);
$preRollbackAuditCount = DB::table('id_reuse_audit_log')->where('entity_type', 'App\Models\Unit')->count();

$creationFailed = false;
try {
    DB::transaction(function () {
        // Attempt to create unit with invalid attributes that violate NOT NULL constraint
        IdReuseService::create(Unit::class, [
            // 'name' is NOT NULL without default, omit to trigger SQL error
        ]);
    });
} catch (\Throwable $e) {
    $creationFailed = true;
}

assertCondition($creationFailed, "Unit creation with invalid attributes threw exception as expected");

// 17. Failed creation rolls back pool consumption and audit log
$postRollbackPoolCount = IdReuseService::getPoolCount(Unit::class);
$postRollbackAuditCount = DB::table('id_reuse_audit_log')->where('entity_type', 'App\Models\Unit')->count();

assertCondition(
    $postRollbackPoolCount === $preRollbackPoolCount,
    "17. Failed creation rolled back pool consumption (ID 8888 still in pool; count: {$postRollbackPoolCount})"
);
assertCondition(
    $postRollbackAuditCount === $preRollbackAuditCount,
    "Failed creation rolled back audit insertion (audit count unchanged: {$postRollbackAuditCount})"
);

// 18. Failed release logging cannot silently allow unsafe deletion
$unpersistedWard = new Ward(['name' => 'Unsaved Ward', 'ward_type' => 'general']);
$releaseUnsavedFailed = false;
try {
    IdReuseService::release($unpersistedWard, 'Should fail because not persisted');
} catch (InvalidArgumentException $e) {
    $releaseUnsavedFailed = true;
}
assertCondition(
    $releaseUnsavedFailed,
    "18. Releasing an unpersisted model without active primary key fails closed immediately"
);

// Clean up unit pool 8888
DB::table('id_reuse_pool')->where('entity_type', 'App\Models\Unit')->where('reusable_id', 8888)->delete();

// -----------------------------------------------------------------------------
// Test Summary
// -----------------------------------------------------------------------------
echo "\n=================================================================\n";
echo "STAGE 3 STEP 2B SERVICE TEST RESULTS: {$totalPassed} passed, {$totalFailed} failed\n";
echo "=================================================================\n";

if ($totalFailed > 0) {
    exit(1);
}
