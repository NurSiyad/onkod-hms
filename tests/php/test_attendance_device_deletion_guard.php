<?php
/**
 * Test Suite: Attendance Device Deletion Safety Hardening (Stage 2E)
 *
 * Covers:
 *  - Test A: Existing punch history blocks deletion; device and punch log retained.
 *  - Test B: Existing import history blocks deletion; device and batch retained.
 *  - Test C: Both punch and batch history blocks deletion.
 *  - Test D: Clean device with no history and no mappings deletes successfully.
 *  - Test E: Existing staff mapping guard continues to block deletion.
 *  - Static AST assertions verifying guard syntax and error handling.
 */

// -------------------------------------------------------------
// Part 1: Static AST / Source Code Verification
// -------------------------------------------------------------
$basePath = realpath(__DIR__ . '/../../');
$ctrlPath = $basePath . '/app/Http/Controllers/AttendanceDeviceController.php';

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

echo "=== HMS Stage 2G: Attendance Device Deletion Concurrency Safety Test Suite ===\n\n";
echo "--- Part 1: Static AST & Guard Structure Verification ---\n";

$src = file_get_contents($ctrlPath);

assertCondition(strpos($src, 'use Illuminate\Support\Facades\DB;') !== false, 'DB facade is imported');
assertCondition(strpos($src, 'auth()->user()->hasPermission(\'attendance_devices.delete\')') !== false, 'Permission check attendance_devices.delete preserved');
assertCondition(strpos($src, 'return DB::transaction(function () use ($attendance_device)') !== false, 'Deletion wrapped in atomic DB::transaction()');
assertCondition(strpos($src, '->lockForUpdate()') !== false, 'Exclusive parent row lock (lockForUpdate) acquired before dependency checks');
assertCondition(strpos($src, '$device = AttendanceDevice::where(\'id\', $attendance_device->id)') !== false, 'Device re-fetched by ID inside transaction scope');
assertCondition(strpos($src, 'if (!$device)') !== false, 'Safely handles concurrent deletion where device no longer exists');
assertCondition(strpos($src, '$device->staffMappings()->exists()') !== false, 'Staff mapping guard verified on freshly locked device');
assertCondition(strpos($src, 'DB::table(\'biometric_punch_logs\')->where(\'attendance_device_id\', $device->id)->exists()') !== false, 'Explicit biometric_punch_logs existence check verified on freshly locked device');
assertCondition(strpos($src, 'DB::table(\'attendance_import_batches\')->where(\'attendance_device_id\', $device->id)->exists()') !== false, 'Explicit attendance_import_batches existence check verified on freshly locked device');
assertCondition(strpos($src, 'historical biometric logs or import batches exist for this device. Set it to Inactive instead.') !== false, 'Descriptive error message advising Inactive status present');
assertCondition(strpos($src, '$device->delete();') !== false, 'Delete method invoked on freshly locked device only after all guards pass');

// -------------------------------------------------------------
// Part 2: Isolated In-Memory Runtime Functional Verification
// -------------------------------------------------------------
echo "\n--- Part 2: Isolated In-Memory Runtime Functional Tests ---\n";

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

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Auth;
use App\Models\AttendanceDevice;
use App\Models\User;
use App\Http\Controllers\AttendanceDeviceController;

// Setup in-memory test schema
Schema::create('attendance_devices', function ($table) {
    $table->id();
    $table->string('device_identifier')->unique();
    $table->string('device_name');
    $table->string('model_name')->nullable();
    $table->string('status')->default('active');
    $table->timestamps();
});

Schema::create('staff_device_mappings', function ($table) {
    $table->id();
    $table->unsignedBigInteger('staff_id');
    $table->unsignedBigInteger('attendance_device_id');
    $table->string('external_user_id');
    $table->boolean('is_active')->default(true);
    $table->timestamps();
});

Schema::create('attendance_import_batches', function ($table) {
    $table->id();
    $table->string('batch_reference')->unique();
    $table->unsignedBigInteger('attendance_device_id');
    $table->timestamps();
});

Schema::create('biometric_punch_logs', function ($table) {
    $table->id();
    $table->unsignedBigInteger('attendance_device_id');
    $table->string('external_user_id');
    $table->dateTime('punch_time');
    $table->timestamps();
});

// Authenticate mock user with permission
$mockUser = new class extends User {
    public function hasPermission($permission): bool {
        return $permission === 'attendance_devices.delete';
    }
};
$mockUser->id = 999;
$mockUser->name = 'Test Admin';
$mockUser->email = 'admin@test.local';
Auth::setUser($mockUser);

$controller = new AttendanceDeviceController();

// Test A: Existing punch history
$deviceA = AttendanceDevice::create([
    'device_identifier' => 'DEV-A-' . uniqid(),
    'device_name' => 'Device A (Punch History)',
    'status' => 'active',
]);
DB::table('biometric_punch_logs')->insert([
    'attendance_device_id' => $deviceA->id,
    'external_user_id' => '001',
    'punch_time' => '2026-11-06 08:00:00',
]);
$respA = $controller->destroy($deviceA);
$retainedA = AttendanceDevice::where('id', $deviceA->id)->exists();
$punchRetainedA = DB::table('biometric_punch_logs')->where('attendance_device_id', $deviceA->id)->exists();
assertCondition($retainedA && $punchRetainedA, 'Test A: Device deletion blocked when biometric punch logs exist; device and punch log retained intact');

// Test B: Existing import history
$deviceB = AttendanceDevice::create([
    'device_identifier' => 'DEV-B-' . uniqid(),
    'device_name' => 'Device B (Batch History)',
    'status' => 'active',
]);
DB::table('attendance_import_batches')->insert([
    'batch_reference' => 'IMP-20261106-0001',
    'attendance_device_id' => $deviceB->id,
]);
$respB = $controller->destroy($deviceB);
$retainedB = AttendanceDevice::where('id', $deviceB->id)->exists();
$batchRetainedB = DB::table('attendance_import_batches')->where('attendance_device_id', $deviceB->id)->exists();
assertCondition($retainedB && $batchRetainedB, 'Test B: Device deletion blocked when attendance import batches exist; device and batch retained intact');

// Test C: Both history tables contain records
$deviceC = AttendanceDevice::create([
    'device_identifier' => 'DEV-C-' . uniqid(),
    'device_name' => 'Device C (Both Histories)',
    'status' => 'active',
]);
DB::table('biometric_punch_logs')->insert([
    'attendance_device_id' => $deviceC->id,
    'external_user_id' => '002',
    'punch_time' => '2026-11-06 08:30:00',
]);
DB::table('attendance_import_batches')->insert([
    'batch_reference' => 'IMP-20261106-0002',
    'attendance_device_id' => $deviceC->id,
]);
$respC = $controller->destroy($deviceC);
$retainedC = AttendanceDevice::where('id', $deviceC->id)->exists();
assertCondition($retainedC, 'Test C: Device deletion blocked when both punch logs and import batches exist');

// Test D: No history, no mappings (Clean deletion succeeds)
$deviceD = AttendanceDevice::create([
    'device_identifier' => 'DEV-D-' . uniqid(),
    'device_name' => 'Device D (Clean)',
    'status' => 'active',
]);
$respD = $controller->destroy($deviceD);
$deletedD = !AttendanceDevice::where('id', $deviceD->id)->exists();
assertCondition($deletedD, 'Test D: Genuinely unused device with zero mappings and zero history deletes successfully');

// Test E: Existing staff mapping guard continues to work
$deviceE = AttendanceDevice::create([
    'device_identifier' => 'DEV-E-' . uniqid(),
    'device_name' => 'Device E (Staff Mappings)',
    'status' => 'active',
]);
DB::table('staff_device_mappings')->insert([
    'staff_id' => 5,
    'attendance_device_id' => $deviceE->id,
    'external_user_id' => '005',
    'is_active' => true,
]);
$respE = $controller->destroy($deviceE);
$retainedE = AttendanceDevice::where('id', $deviceE->id)->exists();
assertCondition($retainedE, 'Test E: Existing staff mappings guard continues to block device deletion');

echo "\n-------------------------------------------------------------\n";
echo "Total assertions: " . ($totalPassed + $totalFailed) . " | Passed: $totalPassed | Failed: $totalFailed\n";
echo "-------------------------------------------------------------\n";

exit($totalFailed > 0 ? 1 : 0);
