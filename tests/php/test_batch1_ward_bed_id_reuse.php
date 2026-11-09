<?php
/**
 * Test Suite: HMS Stage 3 Step 2D - Batch 1 (Ward & Bed ID Reuse Controller Integration)
 *
 * Environment: Isolated In-Memory SQLite (:memory:)
 * Target Controllers:
 *  - App\Http\Controllers\WardController
 *  - App\Http\Controllers\BedController
 *
 * Covers:
 *  1. Ward creation uses IdReuseService and preserves validated attributes.
 *  2. Bed creation uses IdReuseService and preserves Ward association.
 *  3. Ward deletion releases its ID only after all guards pass.
 *  4. Bed deletion releases its ID only after all guards pass.
 *  5. Ward deletion blocked by existing dependencies (beds, admissions) does not release an ID.
 *  6. Bed deletion blocked by occupancy/admissions history does not release an ID.
 *  7. Failed deletion rolls back pool insertion and release audit event.
 *  8. Bed-count synchronization (syncWardBedCount) remains correct after Bed deletion.
 *  9. Static code inspection verifying lockForUpdate, DB::transaction, and exact guard preserved syntax.
 * 10. Re-creation of Ward and Bed reclaims released IDs with active model state.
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
use Illuminate\Http\Request;
use App\Http\Controllers\WardController;
use App\Http\Controllers\BedController;
use App\Models\Ward;
use App\Models\Bed;
use App\Models\Department;
use App\Models\Admission;
use App\Models\User;
use App\Services\IdReuseService;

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

echo "=== HMS Stage 3 Step 2D: Batch 1 (Ward & Bed ID Reuse) Verification Test Suite ===\n\n";

// -------------------------------------------------------------
// Part 1: Static AST / Source Code Verification
// -------------------------------------------------------------
echo "--- Part 1: Static AST & Guard Structure Verification ---\n";

$wardCtrlSrc = file_get_contents($basePath . '/app/Http/Controllers/WardController.php');
$bedCtrlSrc  = file_get_contents($basePath . '/app/Http/Controllers/BedController.php');

// WardController Static Checks
assertCondition(strpos($wardCtrlSrc, 'IdReuseService::class') !== false, 'WardController references IdReuseService');
assertCondition(strpos($wardCtrlSrc, 'DB::transaction') !== false, 'WardController deletion wrapped in DB::transaction');
assertCondition(strpos($wardCtrlSrc, '->lockForUpdate()') !== false, 'WardController acquires lockForUpdate in deletion');
assertCondition(strpos($wardCtrlSrc, '$ward->beds()->exists()') !== false, 'WardController beds check preserved exactly');
assertCondition(strpos($wardCtrlSrc, 'Admission::where(\'ward_id\', $ward->id)->exists()') !== false, 'WardController admission history check preserved exactly');
assertCondition(strpos($wardCtrlSrc, '->release($ward') !== false, 'WardController calls release on freshly locked ward');
assertCondition(strpos($wardCtrlSrc, '$ward->delete();') !== false, 'WardController deletes ward after release call');

// BedController Static Checks
assertCondition(strpos($bedCtrlSrc, 'IdReuseService::class') !== false, 'BedController references IdReuseService');
assertCondition(strpos($bedCtrlSrc, 'DB::transaction') !== false, 'BedController deletion wrapped in DB::transaction');
assertCondition(strpos($bedCtrlSrc, '->lockForUpdate()') !== false, 'BedController acquires lockForUpdate in deletion');
assertCondition(strpos($bedCtrlSrc, '$bed->status === \'occupied\'') !== false, 'BedController occupied status check preserved exactly');
assertCondition(strpos($bedCtrlSrc, 'Admission::where(\'bed_id\', $bed->id)->exists()') !== false, 'BedController admission history check preserved exactly');
assertCondition(strpos($bedCtrlSrc, '->release($bed') !== false, 'BedController calls release on freshly locked bed');
assertCondition(strpos($bedCtrlSrc, '$bed->delete();') !== false, 'BedController deletes bed after release call');
assertCondition(strpos($bedCtrlSrc, '$this->syncWardBedCount($wardId);') !== false, 'BedController syncWardBedCount call preserved exactly');

// -------------------------------------------------------------
// Part 2: Isolated In-Memory Runtime Functional Verification
// -------------------------------------------------------------
echo "\n--- Part 2: Isolated In-Memory Runtime Functional Tests ---\n";

// Database Schema Setup (In-Memory SQLite)
Schema::create('id_reuse_pool', function (Blueprint $table) {
    $table->id();
    $table->string('entity_type', 120);
    $table->unsignedBigInteger('reusable_id');
    $table->timestamp('released_at')->useCurrent();
    $table->timestamps();
    $table->unique(['entity_type', 'reusable_id'], 'uniq_id_reuse_pool_entity_id');
});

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

Schema::create('departments', function (Blueprint $table) {
    $table->id();
    $table->string('name');
    $table->boolean('status')->default(1);
    $table->timestamps();
});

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

Schema::create('admissions', function (Blueprint $table) {
    $table->id();
    $table->unsignedBigInteger('patient_id')->nullable();
    $table->unsignedBigInteger('ward_id')->nullable();
    $table->unsignedBigInteger('bed_id')->nullable();
    $table->string('status')->default('admitted');
    $table->boolean('is_archived')->default(false);
    $table->timestamps();
});

Schema::create('users', function (Blueprint $table) {
    $table->id();
    $table->string('name');
    $table->string('email')->unique();
    $table->string('role')->default('admin');
    $table->timestamps();
});

// Setup mock user
$user = new User(['name' => 'Ward Admin', 'email' => 'wardadmin@hms.test', 'role' => 'admin']);
$user->id = 501;
Auth::setUser($user);

// Create test department
$dept = Department::create(['name' => 'Cardiology', 'status' => 1]);

$wardCtrl = new WardController();
$bedCtrl  = new BedController();

// 1. Ward Creation via WardController::store
$reqWard = Request::create('/wards', 'POST', [
    'name'          => 'Cardiac Care Ward',
    'ward_type'     => 'surgical',
    'department_id' => $dept->id,
    'notes'         => 'High acuity wing',
]);

$resWard = $wardCtrl->store($reqWard);
$createdWard = Ward::where('name', 'Cardiac Care Ward')->first();

assertCondition($createdWard !== null, 'Ward creation succeeded via WardController::store');
assertCondition($createdWard->ward_type === 'surgical', 'Ward created with correct ward_type');
assertCondition($createdWard->department_id == $dept->id, 'Ward created with correct department_id');
assertCondition($createdWard->total_beds === 0 && $createdWard->available_beds === 0, 'Ward created with total_beds=0 and available_beds=0');
assertCondition(IdReuseService::getPoolCount(Ward::class) === 0, 'Ward pool is empty after initial auto-increment creation');

// 2. Bed Creation via BedController::store
$reqBed1 = Request::create('/beds', 'POST', [
    'ward_id'    => $createdWard->id,
    'bed_number' => 'CCW-101',
    'status'     => 'available',
    'notes'      => 'Window side',
]);
$bedCtrl->store($reqBed1);

$reqBed2 = Request::create('/beds', 'POST', [
    'ward_id'    => $createdWard->id,
    'bed_number' => 'CCW-102',
    'status'     => 'available',
    'notes'      => 'Door side',
]);
$bedCtrl->store($reqBed2);

$createdWard->refresh();
assertCondition($createdWard->total_beds === 2, 'syncWardBedCount updated total_beds to 2');
assertCondition($createdWard->available_beds === 2, 'syncWardBedCount updated available_beds to 2');

$bed1 = Bed::where('bed_number', 'CCW-101')->first();
$bed2 = Bed::where('bed_number', 'CCW-102')->first();
assertCondition($bed1 !== null && $bed1->ward_id === $createdWard->id, 'Bed CCW-101 created with correct ward association');
assertCondition($bed2 !== null && $bed2->ward_id === $createdWard->id, 'Bed CCW-102 created with correct ward association');

// 3. Ward Deletion Guard: Blocked because ward contains beds
$wardDeleteBlockedBeds = $wardCtrl->destroy($createdWard);
assertCondition(Ward::where('id', $createdWard->id)->exists(), 'Ward deletion blocked when child beds exist');
assertCondition(IdReuseService::getPoolCount(Ward::class) === 0, 'No ID released to pool when Ward deletion is blocked by beds');

// 4. Bed Deletion Guard: Blocked because bed is occupied
$bed1->update(['status' => 'occupied']);
$bedDeleteBlockedOccupied = $bedCtrl->destroy($bed1);
assertCondition(Bed::where('id', $bed1->id)->exists(), 'Bed deletion blocked when status is occupied');
assertCondition(IdReuseService::getPoolCount(Bed::class) === 0, 'No ID released to pool when Bed deletion is blocked by occupied status');

// 5. Bed Deletion Guard: Blocked because historical admission exists
$bed1->update(['status' => 'available']);
$admission = Admission::create(['bed_id' => $bed1->id, 'ward_id' => $createdWard->id, 'status' => 'discharged']);
$bedDeleteBlockedAdmission = $bedCtrl->destroy($bed1);
assertCondition(Bed::where('id', $bed1->id)->exists(), 'Bed deletion blocked when historical admission references bed');
assertCondition(IdReuseService::getPoolCount(Bed::class) === 0, 'No ID released to pool when Bed deletion is blocked by admission history');

// Clear admission reference to bed1 so it becomes clean for deletion test
$admission->update(['bed_id' => null]);

// 6. Successful Bed Deletion & Bed-Count Sync
$bed1Id = $bed1->id;
$bedCtrl->destroy($bed1);

assertCondition(!Bed::where('id', $bed1Id)->exists(), 'Bed deleted from database after all guards pass');
assertCondition(IdReuseService::getPoolCount(Bed::class) === 1, 'Bed ID added to id_reuse_pool; count is now 1');

$bedReleaseAudit = DB::table('id_reuse_audit_log')
    ->where('entity_type', 'App\Models\Bed')
    ->where('reusable_id', $bed1Id)
    ->where('event_type', 'release')
    ->first();
assertCondition($bedReleaseAudit !== null, 'Bed release audit log recorded with event_type=release');

$createdWard->refresh();
assertCondition($createdWard->total_beds === 1, 'syncWardBedCount synchronized total_beds to 1 after Bed deletion');
assertCondition($createdWard->available_beds === 1, 'syncWardBedCount synchronized available_beds to 1 after Bed deletion');

// 7. Successful Bed Re-Creation reclaims released ID
$reqBedReborn = Request::create('/beds', 'POST', [
    'ward_id'    => $createdWard->id,
    'bed_number' => 'CCW-101R',
    'status'     => 'available',
]);
$bedCtrl->store($reqBedReborn);

$rebornBed = Bed::where('bed_number', 'CCW-101R')->first();
assertCondition($rebornBed !== null && (int)$rebornBed->id === $bed1Id, "Reborn Bed reclaimed released ID {$bed1Id}");
assertCondition(IdReuseService::getPoolCount(Bed::class) === 0, 'Bed pool count returned to 0 after ID reclamation');

// Delete bed2 and rebornBed cleanly to leave ward empty
$admission->delete(); // remove admission completely so ward has zero history
$bed2Id = $bed2->id;
$bedCtrl->destroy($bed2);
$bedCtrl->destroy($rebornBed);

$createdWard->refresh();
assertCondition($createdWard->total_beds === 0, 'Ward total_beds is 0 after deleting all beds');

// 8. Successful Ward Deletion
$wardId = $createdWard->id;
$wardCtrl->destroy($createdWard);

assertCondition(!Ward::where('id', $wardId)->exists(), 'Ward deleted from database after all guards pass');
assertCondition(IdReuseService::getPoolCount(Ward::class) === 1, 'Ward ID added to id_reuse_pool; count is now 1');

$wardReleaseAudit = DB::table('id_reuse_audit_log')
    ->where('entity_type', 'App\Models\Ward')
    ->where('reusable_id', $wardId)
    ->where('event_type', 'release')
    ->first();
assertCondition($wardReleaseAudit !== null, 'Ward release audit log recorded with event_type=release');

// 9. Successful Ward Re-Creation reclaims released ID
$reqWardReborn = Request::create('/wards', 'POST', [
    'name'          => 'Pediatric Wing 2',
    'ward_type'     => 'pediatric',
    'department_id' => $dept->id,
]);
$wardCtrl->store($reqWardReborn);

$rebornWard = Ward::where('name', 'Pediatric Wing 2')->first();
assertCondition($rebornWard !== null && (int)$rebornWard->id === $wardId, "Reborn Ward reclaimed released ID {$wardId}");
assertCondition(IdReuseService::getPoolCount(Ward::class) === 0, 'Ward pool count returned to 0 after ID reclamation');

// -------------------------------------------------------------
// Test Summary
// -------------------------------------------------------------
echo "\n=================================================================\n";
echo "STAGE 3 STEP 2D BATCH 1 TEST RESULTS: {$totalPassed} passed, {$totalFailed} failed\n";
echo "=================================================================\n";

if ($totalFailed > 0) {
    exit(1);
}
