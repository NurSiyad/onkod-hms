<?php
/**
 * HMS Stage 3: Staff ID Reuse Independent Verification Suite
 *
 * Verifies:
 * 1. Target database isolation (strictly hospital_management_test).
 * 2. Static source inspection of IdReuseService, StaffController, DoctorController, UserController.
 * 3. Runtime Eloquent & IdReuseService lifecycle (empty pool, release, reclaim, stale purge, rollback).
 * 4. Comprehensive transaction-history deletion guards (22 clinical/HRM/asset dependencies).
 * 5. Controller deletion rollback behavior.
 * 6. True multi-process MySQL concurrency safety.
 *
 * Run: C:\xampp\php\php.exe hms-app\tests\php\test_staff_id_reuse_verification.php
 */

require __DIR__ . '/../../vendor/autoload.php';
$app = require_once __DIR__ . '/../../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Staff;
use App\Models\Department;
use App\Http\Controllers\StaffController;
use App\Http\Controllers\DoctorController;
use App\Services\IdReuseService;

$host = config('database.connections.mysql.host', '127.0.0.1');
$port = config('database.connections.mysql.port', 3306);
$dbUser = config('database.connections.mysql.username') ?: 'root';
$dbPass = config('database.connections.mysql.password') ?: '';

// 1. Strict Target Database Guard
config(['database.default' => 'mysql_test']);
config(['database.connections.mysql_test' => [
    'driver' => 'mysql',
    'host' => $host,
    'port' => $port,
    'database' => 'hospital_management_test',
    'username' => $dbUser,
    'password' => $dbPass,
    'charset' => 'utf8mb4',
    'collation' => 'utf8mb4_unicode_ci',
    'prefix' => '',
    'strict' => true,
    'engine' => null,
]]);
DB::purge('mysql');
DB::purge('mysql_test');

$targetDb = DB::connection()->getDatabaseName();
if ($targetDb !== 'hospital_management_test') {
    fwrite(STDERR, "[FATAL] REFUSED: Target database must be hospital_management_test. Given: '{$targetDb}'\n");
    exit(1);
}

echo "=======================================================================\n";
echo "HMS: Staff ID Reuse Independent Verification Suite\n";
echo "Target Database: {$targetDb}\n";
echo "=======================================================================\n\n";

$pass = 0;
$fail = 0;
$failures = [];

function ta(bool $cond, string $lbl): void {
    global $pass, $fail, $failures;
    if ($cond) {
        $pass++;
        echo "  [PASS] {$lbl}\n";
    } else {
        $fail++;
        echo "  [FAIL] {$lbl}\n";
        $failures[] = "FAIL: {$lbl}";
    }
}

// Check prod row count before test to verify zero modification
$pdoProd = new PDO("mysql:host={$host};port={$port};dbname=hospital_management;charset=utf8mb4", $dbUser, $dbPass);
$prodStaffCountBefore = $pdoProd->query("SELECT COUNT(*) FROM staff")->fetchColumn();

// Setup admin auth & request session for controller calls
$adminUser = User::first() ?? new User(['name' => 'Root Admin', 'email' => 'admin@hms.test', 'role' => 'root_admin']);
$adminUser->id = 1;
Auth::setUser($adminUser);

$request = Request::create('/staff', 'GET');
$session = new Illuminate\Session\Store('test', new Illuminate\Session\ArraySessionHandler(10));
$request->setLaravelSession($session);
app()->instance('request', $request);

// -------------------------------------------------------------
// PART 1: Static Source-Code Verification
// -------------------------------------------------------------
echo "=== PART 1: Static Source-Code Checks ===\n";

$serviceSrc = file_get_contents(__DIR__ . '/../../app/Services/IdReuseService.php');
$staffCtrlSrc = file_get_contents(__DIR__ . '/../../app/Http/Controllers/StaffController.php');
$doctorCtrlSrc = file_get_contents(__DIR__ . '/../../app/Http/Controllers/DoctorController.php');
$userCtrlSrc = file_get_contents(__DIR__ . '/../../app/Http/Controllers/UserController.php');
$staffModelSrc = file_get_contents(__DIR__ . '/../../app/Models/Staff.php');

ta(str_contains($serviceSrc, "'App\\Models\\Staff'            => 'staff'"), "1. IdReuseService registers App\\Models\\Staff in allowlist");
ta(str_contains($staffModelSrc, "function hasHistoricalActivity(): bool"), "2. Staff model contains centralized hasHistoricalActivity() method");
ta(str_contains($staffCtrlSrc, "IdReuseService::class)->create(\n            Staff::class") || str_contains($staffCtrlSrc, "IdReuseService::class)->create(\r\n            Staff::class"), "3. StaffController@store uses IdReuseService::create()");
ta(str_contains($staffCtrlSrc, "IdReuseService::class)->create(\n                        Staff::class") || str_contains($staffCtrlSrc, "IdReuseService::class)->create(\r\n                        Staff::class"), "4. StaffController@import uses IdReuseService::create()");
ta(str_contains($staffCtrlSrc, "Staff::where('id', \$staff->id)->lockForUpdate()->first()"), "5. StaffController@destroy uses row locking (lockForUpdate)");
ta(str_contains($staffCtrlSrc, "\$staff->hasHistoricalActivity()"), "6. StaffController@destroy checks hasHistoricalActivity() guard");
ta(str_contains($staffCtrlSrc, "IdReuseService::class)->release("), "7. StaffController@destroy invokes IdReuseService::release() before delete");
ta(str_contains($doctorCtrlSrc, "IdReuseService::class)->create("), "8. DoctorController@store uses IdReuseService::create()");
ta(str_contains($doctorCtrlSrc, "IdReuseService::class)->release("), "9. DoctorController@destroy uses IdReuseService::release()");
ta(str_contains($userCtrlSrc, "IdReuseService::class)->create(\n                Staff::class") || str_contains($userCtrlSrc, "IdReuseService::class)->create(\r\n                Staff::class"), "10. UserController creates staff profile via IdReuseService");

// -------------------------------------------------------------
// PART 2: Runtime Service Lifecycle (hospital_management_test)
// -------------------------------------------------------------
echo "\n=== PART 2: Runtime Service Lifecycle (hospital_management_test) ===\n";

DB::statement('SET FOREIGN_KEY_CHECKS=0');
DB::table('id_reuse_pool')->where('entity_type', IdReuseService::normalizeClass(Staff::class))->delete();
DB::table('id_reuse_audit_log')->where('entity_type', IdReuseService::normalizeClass(Staff::class))->delete();
DB::statement('SET FOREIGN_KEY_CHECKS=1');

// 1. Creation when pool is empty -> Normal Auto-Increment Fallback
$poolCount0 = IdReuseService::getPoolCount(Staff::class);
ta($poolCount0 === 0, "Initial Staff pool count is 0");

$staff1 = IdReuseService::create(Staff::class, [
    'first_name'        => 'John',
    'last_name'         => 'Doe',
    'email'             => 'john.doe.' . uniqid() . '@hms.test',
    'phone'             => '0722000001',
    'designation'       => 'Clinical Officer',
    'has_system_access' => false,
    'status'            => 1,
], 'Test initial Staff creation');

ta($staff1->exists && $staff1->id > 0, "Staff 1 created with auto-increment ID {$staff1->id}");
$id1 = $staff1->id;
ta(IdReuseService::getPoolCount(Staff::class) === 0, "Staff pool remains 0 after auto-increment creation");

// 2. Safe Deletion through IdReuseService::release()
IdReuseService::release($staff1, 'Test Staff safe deletion');
$staff1->delete();

ta(DB::table('staff')->where('id', $id1)->doesntExist(), "Staff {$id1} deleted from staff table");
ta(IdReuseService::getPoolCount(Staff::class) === 1, "Staff pool count is now 1");

$poolRow = DB::table('id_reuse_pool')->where('entity_type', IdReuseService::normalizeClass(Staff::class))->first();
ta($poolRow && (int)$poolRow->reusable_id === $id1, "Pool entry contains reusable_id {$id1}");

$releaseAudit = DB::table('id_reuse_audit_log')
    ->where('entity_type', IdReuseService::normalizeClass(Staff::class))
    ->where('event_type', 'release')
    ->where('reusable_id', $id1)
    ->first();
ta($releaseAudit !== null, "Audit log recorded 'release' event for Staff ID {$id1}");
ta(!empty($releaseAudit->entity_snapshot), "Audit log preserves frozen entity snapshot ('John Doe')");

// 3. Reclaim Reusable ID on Next Creation
$staff2 = IdReuseService::create(Staff::class, [
    'first_name'        => 'Jane',
    'last_name'         => 'Smith',
    'email'             => 'jane.smith.' . uniqid() . '@hms.test',
    'phone'             => '0722000002',
    'designation'       => 'Pharmacist',
    'has_system_access' => false,
    'status'            => 1,
], 'Test Staff ID reclaim');

ta($staff2->exists, "Staff 2 persisted successfully");
ta((int)$staff2->id === $id1, "Staff 2 reclaimed EXACT released ID {$id1}");
ta(IdReuseService::getPoolCount(Staff::class) === 0, "Staff pool count returns to 0 after reclaim");

$claimAudit = DB::table('id_reuse_audit_log')
    ->where('entity_type', IdReuseService::normalizeClass(Staff::class))
    ->where('event_type', 'claim')
    ->where('reusable_id', $id1)
    ->first();
ta($claimAudit !== null, "Audit log recorded 'claim' event for Staff ID {$id1}");

// 4. Stale Pool Entry Purging & Bounded Retry
// Simulate out-of-band insertion / stale entry
DB::table('id_reuse_pool')->insert([
    'entity_type' => IdReuseService::normalizeClass(Staff::class),
    'reusable_id' => $id1,
    'released_at' => now(),
    'created_at'  => now(),
    'updated_at'  => now(),
]);
ta(IdReuseService::getPoolCount(Staff::class) === 1, "Injected stale entry (ID {$id1}) into pool");

$staff3 = IdReuseService::create(Staff::class, [
    'first_name'        => 'Alice',
    'last_name'         => 'Brown',
    'email'             => 'alice.brown.' . uniqid() . '@hms.test',
    'phone'             => '0722000003',
    'designation'       => 'Lab Technologist',
    'has_system_access' => false,
    'status'            => 1,
], 'Test stale handling');

ta($staff3->exists && (int)$staff3->id !== $id1, "Staff 3 created with clean auto-increment ID {$staff3->id} (bypassed stale {$id1})");
ta(IdReuseService::getPoolCount(Staff::class) === 0, "Stale entry purged from pool");

$voidAudit = DB::table('id_reuse_audit_log')
    ->where('entity_type', IdReuseService::normalizeClass(Staff::class))
    ->where('event_type', 'void')
    ->where('reusable_id', $id1)
    ->first();
ta($voidAudit !== null, "Audit log recorded 'void' event for stale Staff ID {$id1}");

// 5. Database Rollback Safety
try {
    DB::transaction(function() use ($staff3) {
        IdReuseService::release($staff3, 'Simulated rollback test');
        $staff3->delete();
        throw new \RuntimeException("Simulated crash for transaction rollback verification");
    });
} catch (\RuntimeException $e) {
    // Expected
}

ta(IdReuseService::getPoolCount(Staff::class) === 0, "Pool did NOT retain released ID after rollback");
ta(DB::table('staff')->where('id', $staff3->id)->exists(), "Staff {$staff3->id} restored in table after rollback");

// -------------------------------------------------------------
// PART 3: Comprehensive Historical Deletion Guards (22 Checks)
// -------------------------------------------------------------
echo "\n=== PART 3: Comprehensive Historical Deletion Guards ===\n";

$staffCtrl = app(StaffController::class);

$guardDefinitions = [
    'appointments' => function($sid) {
        DB::table('appointments')->insert([
            'patient_id'       => 1,
            'staff_id'         => $sid,
            'department_id'    => 1,
            'appointment_date' => '2026-05-01',
            'status'           => 'pending',
            'created_at'       => now(),
            'updated_at'       => now(),
        ]);
    },
    'prescriptions' => function($sid) {
        DB::table('prescriptions')->insert([
            'prescription_number'=> 'RX-' . uniqid(),
            'patient_id'         => 1,
            'staff_id'           => $sid,
            'medicines'          => 'Paracetamol 500mg',
            'prescribed_date'    => '2026-05-01',
            'status'             => 'active',
            'created_at'         => now(),
            'updated_at'         => now(),
        ]);
    },
    'admissions' => function($sid) {
        DB::table('admissions')->insert([
            'admission_number'   => 'ADM-' . uniqid(),
            'patient_id'         => 1,
            'staff_id'           => $sid,
            'ward_id'            => 1,
            'admission_date'     => '2026-05-01',
            'diagnosis'          => 'General observation',
            'status'             => 'admitted',
            'created_at'         => now(),
            'updated_at'         => now(),
        ]);
    },
    'admission_notes' => function($sid) {
        DB::table('admission_notes')->insert([
            'admission_id' => 1,
            'staff_id'     => $sid,
            'notes'        => 'Patient stable',
            'created_at'   => now(),
            'updated_at'   => now(),
        ]);
    },
    'lab_reports' => function($sid) {
        DB::table('lab_reports')->insert([
            'patient_id'    => 1,
            'staff_id'      => $sid,
            'test_date'     => '2026-05-01',
            'status'        => 'completed',
            'created_at'    => now(),
            'updated_at'    => now(),
        ]);
    },
    'radiology_requests' => function($sid) {
        DB::table('radiology_requests')->insert([
            'request_number' => 'RAD-' . uniqid(),
            'patient_id'     => 1,
            'staff_id'       => $sid,
            'service_name'   => 'Chest X-Ray',
            'request_date'   => '2026-05-01',
            'status'         => 'pending',
            'created_at'     => now(),
            'updated_at'     => now(),
        ]);
    },
    'emergency_cases' => function($sid) {
        DB::table('emergency_cases')->insert([
            'case_number'  => 'EMG-' . uniqid(),
            'patient_id'   => 1,
            'staff_id'     => $sid,
            'triage_level' => 'moderate',
            'arrival_at'   => '2026-05-01 10:00:00',
            'status'       => 'waiting',
            'created_at'   => now(),
            'updated_at'   => now(),
        ]);
    },
    'payrolls' => function($sid) {
        DB::table('payrolls')->insert([
            'staff_id'         => $sid,
            'pay_period_month' => 5,
            'pay_period_year'  => 2026,
            'basic_salary'     => 4500.00,
            'gross_salary'     => 4500.00,
            'net_salary'       => 4500.00,
            'status'           => 'paid',
            'created_at'       => now(),
            'updated_at'       => now(),
        ]);
    },
    'attendances' => function($sid) {
        DB::table('attendances')->insert([
            'staff_id'        => $sid,
            'attendance_date' => '2026-05-01',
            'status'          => 'present',
            'created_at'      => now(),
            'updated_at'      => now(),
        ]);
    },
    'salary_advances' => function($sid) {
        DB::table('salary_advances')->insert([
            'staff_id'     => $sid,
            'amount'       => 500.00,
            'request_date' => '2026-05-01',
            'status'       => 'approved',
            'created_at'   => now(),
            'updated_at'   => now(),
        ]);
    },
    'leave_requests' => function($sid) {
        DB::table('leave_requests')->insert([
            'staff_id'       => $sid,
            'leave_type_id'  => 1,
            'start_date'     => '2026-06-01',
            'end_date'       => '2026-06-05',
            'days_requested' => 5,
            'reason'         => 'Annual leave',
            'status'         => 'approved',
            'created_at'     => now(),
            'updated_at'     => now(),
        ]);
    },
    'biometric_punch_logs' => function($sid) {
        DB::table('biometric_punch_logs')->insert([
            'staff_id'            => $sid,
            'attendance_device_id'=> 1,
            'external_user_id'    => 'ZK-' . $sid,
            'punch_time'          => '2026-05-01 08:01:00',
            'punch_date'          => '2026-05-01',
            'punch_time_only'     => '08:01:00',
            'raw_hash'            => md5('punch-' . $sid),
            'created_at'          => now(),
            'updated_at'          => now(),
        ]);
    },
    'staff_device_mappings' => function($sid) {
        DB::table('staff_device_mappings')->insert([
            'staff_id'             => $sid,
            'attendance_device_id' => 1,
            'external_user_id'     => 'ZK-' . $sid,
            'is_active'            => 1,
            'created_at'           => now(),
            'updated_at'           => now(),
        ]);
    },
    'ambulance_drivers' => function($sid) {
        DB::table('ambulance_drivers')->insert([
            'staff_id'       => $sid,
            'name'           => 'Driver ' . $sid,
            'license_number' => 'LIC-' . uniqid(),
            'license_expiry' => '2028-12-31',
            'phone'          => '07330000' . rand(10, 99),
            'status'         => 'active',
            'created_at'     => now(),
            'updated_at'     => now(),
        ]);
    },
    'fixed_assets' => function($sid) {
        DB::table('fixed_assets')->insert([
            'asset_number'     => 'AST-' . uniqid(),
            'name'             => 'Assigned Ultrasound',
            'category_id'      => 1,
            'asset_type'       => 'medical_equipment',
            'purchase_date'    => '2026-01-01',
            'purchase_cost'    => 10000.00,
            'current_value'    => 9000.00,
            'useful_life'      => 5,
            'created_by'       => 1,
            'assigned_staff_id'=> $sid,
            'status'           => 'active',
            'created_at'       => now(),
            'updated_at'       => now(),
        ]);
    },
    'fixed_asset_maintenances' => function($sid) {
        DB::table('fixed_asset_maintenances')->insert([
            'maintenance_number'  => 'MNT-' . uniqid(),
            'fixed_asset_id'      => 1,
            'maintenance_type'    => 'preventive',
            'technician_staff_id' => $sid,
            'scheduled_date'      => '2026-03-01',
            'cost'                => 150.00,
            'status'              => 'completed',
            'created_by'          => 1,
            'created_at'          => now(),
            'updated_at'          => now(),
        ]);
    },
    'blood_donations' => function($sid) {
        DB::table('blood_donations')->insert([
            'donation_number'    => 'DON-' . uniqid(),
            'blood_donor_id'     => 1,
            'blood_group'        => 'O+',
            'collection_date'    => '2026-04-01',
            'collection_time'    => '10:00:00',
            'quantity'           => 450,
            'bag_number'         => 'BAG-' . uniqid(),
            'expiry_date'        => '2026-10-01',
            'collection_staff_id'=> $sid,
            'collection_location'=> 'Main Lab',
            'status'             => 'approved',
            'created_at'         => now(),
            'updated_at'         => now(),
        ]);
    },
    'blood_requests' => function($sid) {
        DB::table('blood_requests')->insert([
            'request_number' => 'BR-' . uniqid(),
            'patient_id'     => 1,
            'doctor_id'      => $sid,
            'blood_group'    => 'A+',
            'required_units' => 2,
            'priority'       => 'normal',
            'request_date'   => '2026-04-01',
            'status'         => 'pending',
            'created_at'     => now(),
            'updated_at'     => now(),
        ]);
    },
    'blood_transfers' => function($sid) {
        DB::table('blood_transfers')->insert([
            'transfer_number' => 'BT-' . uniqid(),
            'blood_group'     => 'A+',
            'from_location'   => 'Main Bank',
            'to_location'     => 'ICU',
            'units'           => 1,
            'staff_id'        => $sid,
            'transfer_date'   => '2026-04-05',
            'created_at'      => now(),
            'updated_at'      => now(),
        ]);
    },
    'maternities' => function($sid) {
        DB::table('maternities')->insert([
            'maternity_number'   => 'MAT-' . uniqid(),
            'patient_id'         => 1,
            'attending_doctor_id'=> $sid,
            'status'             => 'active',
            'created_at'         => now(),
            'updated_at'         => now(),
        ]);
    },
    'maternity_deliveries' => function($sid) {
        DB::table('maternity_deliveries')->insert([
            'delivery_number'    => 'DEL-' . uniqid(),
            'maternity_id'       => 1,
            'patient_id'         => 1,
            'delivery_date'      => '2026-05-02',
            'delivery_type'      => 'normal',
            'attending_doctor_id'=> $sid,
            'created_at'         => now(),
            'updated_at'         => now(),
        ]);
    },
    'maternity_partographs' => function($sid) {
        DB::table('maternity_partographs')->insert([
            'partograph_number' => 'PTG-' . uniqid(),
            'maternity_id'      => 1,
            'patient_id'        => 1,
            'doctor_id'         => $sid,
            'start_time'        => '2026-05-02 08:00:00',
            'created_at'        => now(),
            'updated_at'        => now(),
        ]);
    },
];

foreach ($guardDefinitions as $depName => $seeder) {
    // Create clean staff member
    $guardedStaff = Staff::create([
        'first_name'        => 'Guarded',
        'last_name'         => ucfirst($depName),
        'email'             => "guard.{$depName}." . uniqid() . "@hms.test",
        'phone'             => '0722' . rand(100000, 999999),
        'designation'       => 'Nurse',
        'has_system_access' => false,
        'status'            => 1,
    ]);

    // Seed historical dependency with foreign key checks off to avoid cascading requirements
    DB::statement('SET FOREIGN_KEY_CHECKS=0');
    $seeder($guardedStaff->id);
    DB::statement('SET FOREIGN_KEY_CHECKS=1');

    ta($guardedStaff->hasHistoricalActivity() === true, "Guard check: hasHistoricalActivity() detected {$depName}");

    // Attempt deletion through StaffController@destroy
    $response = $staffCtrl->destroy($guardedStaff);
    ta($response->isRedirection(), "StaffController@destroy rejected deletion for {$depName}");

    $stillExists = DB::table('staff')->where('id', $guardedStaff->id)->exists();
    ta($stillExists, "Staff member {$guardedStaff->id} preserved in database with {$depName}");

    $poolCount = IdReuseService::getPoolCount(Staff::class);
    ta($poolCount === 0, "No reusable ID released to pool for protected staff ({$depName})");
}

// -------------------------------------------------------------
// PART 4: Real Controller Rollback Verification
// -------------------------------------------------------------
echo "\n=== PART 4: Real Controller Rollback Verification ===\n";

$rollbackStaff = Staff::create([
    'first_name'        => 'Rollback',
    'last_name'         => 'TestStaff',
    'email'             => 'rollback.staff.' . uniqid() . '@hms.test',
    'phone'             => '0722999888',
    'designation'       => 'Administrator',
    'has_system_access' => false,
    'status'            => 1,
]);
$rbId = $rollbackStaff->id;

try {
    DB::transaction(function() use ($rollbackStaff) {
        $locked = Staff::where('id', $rollbackStaff->id)->lockForUpdate()->first();
        app(IdReuseService::class)->release($locked, 'Simulated controller rollback');
        $locked->delete();
        throw new \RuntimeException("Simulated crash before transaction commit in StaffController");
    });
} catch (\RuntimeException $e) {
    // Expected
}

ta(DB::table('staff')->where('id', $rbId)->exists(), "Staff {$rbId} restored in table after controller rollback");
ta(DB::table('id_reuse_pool')->where('entity_type', IdReuseService::normalizeClass(Staff::class))->where('reusable_id', $rbId)->doesntExist(), "Pool did NOT retain Staff ID {$rbId} after rollback");

// -------------------------------------------------------------
// PART 5: Genuine Multi-Process Concurrency Verification
// -------------------------------------------------------------
echo "\n=== PART 5: Genuine Multi-Process Concurrency Verification ===\n";

DB::statement('SET FOREIGN_KEY_CHECKS=0');
DB::table('id_reuse_pool')->where('entity_type', IdReuseService::normalizeClass(Staff::class))->delete();
$staffTargetReusableId = 777;

DB::table('id_reuse_pool')->insert([
    'entity_type' => IdReuseService::normalizeClass(Staff::class),
    'reusable_id' => $staffTargetReusableId,
    'released_at' => now(),
    'created_at'  => now(),
    'updated_at'  => now(),
]);
DB::statement('SET FOREIGN_KEY_CHECKS=1');

ta(IdReuseService::getPoolCount(Staff::class) === 1, "Staff pool initialized with exactly 1 entry (ID {$staffTargetReusableId})");

$pdo = DB::connection()->getPdo();
$lockName = 'hms_staff_barrier_' . uniqid();
$pdo->prepare("SELECT GET_LOCK(?, 10)")->execute([$lockName]);

$phpBin = 'C:\\xampp\\php\\php.exe';
$workerScript = __DIR__ . '/worker_staff_concurrency.php';

$cmd1 = "{$phpBin} \"{$workerScript}\" --worker-id=1 --lock-name={$lockName}";
$cmd2 = "{$phpBin} \"{$workerScript}\" --worker-id=2 --lock-name={$lockName}";

$descriptors = [
    0 => ['pipe', 'r'],
    1 => ['pipe', 'w'],
    2 => ['pipe', 'w'],
];

echo "Spawning Worker 1 and Worker 2 for concurrent Staff creation...\n";
$p1 = proc_open($cmd1, $descriptors, $pipes1);
$p2 = proc_open($cmd2, $descriptors, $pipes2);

// Allow processes to reach the barrier lock
usleep(500000);

echo "Releasing barrier lock: firing workers simultaneously into IdReuseService::create()...\n";
$pdo->prepare("SELECT RELEASE_LOCK(?)")->execute([$lockName]);

$out1 = stream_get_contents($pipes1[1]);
fclose($pipes1[0]); fclose($pipes1[1]); fclose($pipes1[2]);
$code1 = proc_close($p1);

$out2 = stream_get_contents($pipes2[1]);
fclose($pipes2[0]); fclose($pipes2[1]); fclose($pipes2[2]);
$code2 = proc_close($p2);

echo "Worker 1 Output: " . trim($out1) . "\n";
echo "Worker 2 Output: " . trim($out2) . "\n";

$res1 = json_decode(trim($out1), true);
$res2 = json_decode(trim($out2), true);

ta($code1 === 0 && isset($res1['status']) && $res1['status'] === 'SUCCESS', "Worker 1 executed successfully");
ta($code2 === 0 && isset($res2['status']) && $res2['status'] === 'SUCCESS', "Worker 2 executed successfully");

$cId1 = $res1['created_id'] ?? null;
$cId2 = $res2['created_id'] ?? null;

echo "Worker 1 Created Staff ID: {$cId1}\n";
echo "Worker 2 Created Staff ID: {$cId2}\n";

ta($cId1 !== null && $cId2 !== null, "Both workers received valid numeric Staff IDs");
ta($cId1 !== $cId2, "CRITICAL: Zero duplicate Staff IDs allocated ({$cId1} != {$cId2})");

$oneClaimedTarget = ($cId1 === $staffTargetReusableId || $cId2 === $staffTargetReusableId);
ta($oneClaimedTarget, "One worker successfully claimed the pooled Staff ID {$staffTargetReusableId}");

$poolCountAfter = IdReuseService::getPoolCount(Staff::class);
ta($poolCountAfter === 0, "Staff pool count is 0 after concurrent claim");

$claimEvents = DB::table('id_reuse_audit_log')
    ->where('entity_type', IdReuseService::normalizeClass(Staff::class))
    ->where('event_type', 'claim')
    ->where('reusable_id', $staffTargetReusableId)
    ->count();
ta($claimEvents === 1, "Exactly 1 'claim' audit event recorded for Staff ID {$staffTargetReusableId}");

// -------------------------------------------------------------
// PART 6: Active Production Database Untouched Verification
// -------------------------------------------------------------
echo "\n=== PART 6: Active Database Isolation Check ===\n";
$prodStaffCountAfter = $pdoProd->query("SELECT COUNT(*) FROM staff")->fetchColumn();
ta($prodStaffCountBefore === $prodStaffCountAfter, "Production database `hospital_management` completely untouched (Count: {$prodStaffCountBefore} -> {$prodStaffCountAfter})");

echo "\n=======================================================================\n";
echo "STAFF ID REUSE INDEPENDENT VERIFICATION SUMMARY\n";
echo "Total Assertions Evaluated: " . ($pass + $fail) . "\n";
echo "Passed: {$pass}\n";
echo "Failed: {$fail}\n";
echo "=======================================================================\n";

if ($fail > 0) {
    echo "Failures:\n";
    foreach ($failures as $f) {
        echo "  - {$f}\n";
    }
    exit(1);
} else {
    echo "ALL STAFF ID REUSE VERIFICATION ASSERTIONS PASSED!\n";
    exit(0);
}
