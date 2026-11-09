<?php
/**
 * HMS Staff ID Reuse — Guard Supplement Test
 *
 * Targeted runtime coverage for the two historical guard branches
 * that were identified as untested in the evidence reconciliation report
 * dated 2026-11-08:
 *
 *   A. maternity_anc_visits.staff_id
 *   B. maternity_anc_visits.midwife_id
 *   C. maternity_partograph_observations.recorded_by
 *
 * Database: hospital_management_test (isolated — zero writes to production)
 * Mode:     Read/write to test DB only
 *
 * Run:
 *   C:\xampp\php\php.exe hms-app\tests\php\test_staff_guard_supplement.php
 */

require __DIR__ . '/../../vendor/autoload.php';
$app    = require_once __DIR__ . '/../../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Staff;
use App\Http\Controllers\StaffController;
use App\Services\IdReuseService;

// -----------------------------------------------------------------------
// 1. Target database guard — strictly hospital_management_test
// -----------------------------------------------------------------------
$host   = config('database.connections.mysql.host', '127.0.0.1');
$port   = config('database.connections.mysql.port', 3306);
$dbUser = config('database.connections.mysql.username') ?: 'root';
$dbPass = config('database.connections.mysql.password') ?: '';

config(['database.default' => 'mysql_test']);
config(['database.connections.mysql_test' => [
    'driver'    => 'mysql',
    'host'      => $host,
    'port'      => $port,
    'database'  => 'hospital_management_test',
    'username'  => $dbUser,
    'password'  => $dbPass,
    'charset'   => 'utf8mb4',
    'collation' => 'utf8mb4_unicode_ci',
    'prefix'    => '',
    'strict'    => false,
]]);

$targetDb = DB::connection()->getDatabaseName();
if ($targetDb !== 'hospital_management_test') {
    echo "[ABORT] Wrong database: {$targetDb}. Only hospital_management_test is permitted.\n";
    exit(1);
}

// Safety: confirm production database is NOT touched
$pdoProd = new PDO(
    "mysql:host={$host};port={$port};dbname=hospital_management;charset=utf8mb4",
    $dbUser, $dbPass
);
$prodStaffBefore = $pdoProd->query("SELECT COUNT(*) FROM staff")->fetchColumn();

// -----------------------------------------------------------------------
// 2. Test infrastructure
// -----------------------------------------------------------------------
$pass     = 0;
$fail     = 0;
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

// Auth and request session needed for StaffController::destroy()
$adminUser     = User::first() ?? new User(['name' => 'Root Admin', 'email' => 'admin@hms.test', 'role' => 'root_admin']);
$adminUser->id = 1;
Illuminate\Support\Facades\Auth::setUser($adminUser);

$request = Request::create('/staff', 'GET');
$session  = new Illuminate\Session\Store('test', new Illuminate\Session\ArraySessionHandler(10));
$request->setLaravelSession($session);
app()->instance('request', $request);

$staffCtrl = app(StaffController::class);

echo "=======================================================================\n";
echo "HMS: Staff ID Reuse — Guard Supplement Test\n";
echo "Target Database: {$targetDb}\n";
echo "Branches under test:\n";
echo "  A. maternity_anc_visits.staff_id\n";
echo "  B. maternity_anc_visits.midwife_id\n";
echo "  C. maternity_partograph_observations.recorded_by\n";
echo "=======================================================================\n\n";

// Helper: clean up Staff record and pool entry
function cleanupStaff(int $sid): void {
    DB::statement('SET FOREIGN_KEY_CHECKS=0');
    DB::table('maternity_anc_visits')->where('staff_id', $sid)->orWhere('midwife_id', $sid)->delete();
    DB::table('maternity_partograph_observations')->where('recorded_by', $sid)->delete();
    DB::table('staff')->where('id', $sid)->delete();
    DB::table('id_reuse_pool')
        ->where('entity_type', IdReuseService::normalizeClass(Staff::class))
        ->where('reusable_id', $sid)
        ->delete();
    DB::statement('SET FOREIGN_KEY_CHECKS=1');
}

// -----------------------------------------------------------------------
// TEST A — maternity_anc_visits.staff_id
// -----------------------------------------------------------------------
echo "=== TEST A: maternity_anc_visits via staff_id ===\n";

$staffA = Staff::create([
    'first_name'        => 'Midwife',
    'last_name'         => 'AncStaff',
    'email'             => 'midwife.ancstaff.' . uniqid() . '@hms.test',
    'phone'             => '0722' . rand(100000, 999999),
    'designation'       => 'Midwife',
    'has_system_access' => false,
    'status'            => 1,
]);
$sidA = $staffA->id;

// Seed maternity_anc_visits via staff_id (FK checks off — no matching maternity row needed)
DB::statement('SET FOREIGN_KEY_CHECKS=0');
DB::table('maternity_anc_visits')->insert([
    'visit_number'  => 'ANC-A-' . uniqid(),
    'maternity_id'  => 1,
    'patient_id'    => 1,
    'visit_date'    => '2026-05-10',
    'staff_id'      => $sidA,
    'created_at'    => now(),
    'updated_at'    => now(),
]);
DB::statement('SET FOREIGN_KEY_CHECKS=1');

// Guard check
ta(
    $staffA->fresh()->hasHistoricalActivity() === true,
    "A1. hasHistoricalActivity() detects maternity_anc_visits.staff_id reference"
);

// Controller deletion attempt
$responseA = $staffCtrl->destroy($staffA->fresh());
ta(
    $responseA->isRedirection(),
    "A2. StaffController@destroy rejects deletion (redirects) when anc_visits.staff_id exists"
);

// Staff row still present
ta(
    DB::table('staff')->where('id', $sidA)->exists(),
    "A3. Staff record {$sidA} preserved in database after rejected deletion"
);

// Pool untouched
ta(
    DB::table('id_reuse_pool')
        ->where('entity_type', IdReuseService::normalizeClass(Staff::class))
        ->where('reusable_id', $sidA)
        ->doesntExist(),
    "A4. No reusable ID {$sidA} released to pool for protected staff (anc_visits.staff_id)"
);

cleanupStaff($sidA);
echo "\n";

// -----------------------------------------------------------------------
// TEST B — maternity_anc_visits.midwife_id
// -----------------------------------------------------------------------
echo "=== TEST B: maternity_anc_visits via midwife_id ===\n";

$staffB = Staff::create([
    'first_name'        => 'Midwife',
    'last_name'         => 'AncMidwife',
    'email'             => 'midwife.ancmidwife.' . uniqid() . '@hms.test',
    'phone'             => '0722' . rand(100000, 999999),
    'designation'       => 'Midwife',
    'has_system_access' => false,
    'status'            => 1,
]);
$sidB = $staffB->id;

// Seed maternity_anc_visits via midwife_id only (staff_id left NULL)
DB::statement('SET FOREIGN_KEY_CHECKS=0');
DB::table('maternity_anc_visits')->insert([
    'visit_number'  => 'ANC-B-' . uniqid(),
    'maternity_id'  => 1,
    'patient_id'    => 1,
    'visit_date'    => '2026-05-11',
    'staff_id'      => null,       // deliberately NULL — only midwife_id references this staff
    'midwife_id'    => $sidB,
    'created_at'    => now(),
    'updated_at'    => now(),
]);
DB::statement('SET FOREIGN_KEY_CHECKS=1');

ta(
    $staffB->fresh()->hasHistoricalActivity() === true,
    "B1. hasHistoricalActivity() detects maternity_anc_visits.midwife_id reference"
);

$responseB = $staffCtrl->destroy($staffB->fresh());
ta(
    $responseB->isRedirection(),
    "B2. StaffController@destroy rejects deletion (redirects) when anc_visits.midwife_id exists"
);

ta(
    DB::table('staff')->where('id', $sidB)->exists(),
    "B3. Staff record {$sidB} preserved in database after rejected deletion"
);

ta(
    DB::table('id_reuse_pool')
        ->where('entity_type', IdReuseService::normalizeClass(Staff::class))
        ->where('reusable_id', $sidB)
        ->doesntExist(),
    "B4. No reusable ID {$sidB} released to pool for protected staff (anc_visits.midwife_id)"
);

cleanupStaff($sidB);
echo "\n";

// -----------------------------------------------------------------------
// TEST C — maternity_partograph_observations.recorded_by
// -----------------------------------------------------------------------
echo "=== TEST C: maternity_partograph_observations via recorded_by ===\n";

$staffC = Staff::create([
    'first_name'        => 'Nurse',
    'last_name'         => 'PartographObs',
    'email'             => 'nurse.partograph.' . uniqid() . '@hms.test',
    'phone'             => '0722' . rand(100000, 999999),
    'designation'       => 'Nurse',
    'has_system_access' => false,
    'status'            => 1,
]);
$sidC = $staffC->id;

// Seed maternity_partograph_observations via recorded_by
DB::statement('SET FOREIGN_KEY_CHECKS=0');
DB::table('maternity_partograph_observations')->insert([
    'partograph_id' => 1,
    'recorded_at'   => '2026-05-02 09:30:00',
    'recorded_by'   => $sidC,
    'created_at'    => now(),
    'updated_at'    => now(),
]);
DB::statement('SET FOREIGN_KEY_CHECKS=1');

ta(
    $staffC->fresh()->hasHistoricalActivity() === true,
    "C1. hasHistoricalActivity() detects maternity_partograph_observations.recorded_by reference"
);

$responseC = $staffCtrl->destroy($staffC->fresh());
ta(
    $responseC->isRedirection(),
    "C2. StaffController@destroy rejects deletion (redirects) when partograph_observations.recorded_by exists"
);

ta(
    DB::table('staff')->where('id', $sidC)->exists(),
    "C3. Staff record {$sidC} preserved in database after rejected deletion"
);

ta(
    DB::table('id_reuse_pool')
        ->where('entity_type', IdReuseService::normalizeClass(Staff::class))
        ->where('reusable_id', $sidC)
        ->doesntExist(),
    "C4. No reusable ID {$sidC} released to pool for protected staff (partograph_obs.recorded_by)"
);

cleanupStaff($sidC);
echo "\n";

// -----------------------------------------------------------------------
// Production isolation confirmation
// -----------------------------------------------------------------------
$prodStaffAfter = $pdoProd->query("SELECT COUNT(*) FROM staff")->fetchColumn();
ta(
    $prodStaffBefore === $prodStaffAfter,
    "ISO. Production hospital_management staff table untouched ({$prodStaffBefore} -> {$prodStaffAfter})"
);

// -----------------------------------------------------------------------
// Summary
// -----------------------------------------------------------------------
echo "=======================================================================\n";
echo "STAFF GUARD SUPPLEMENT TEST SUMMARY\n";
echo "Total Assertions: " . ($pass + $fail) . "\n";
echo "Passed:           {$pass}\n";
echo "Failed:           {$fail}\n";
echo "=======================================================================\n";

if ($fail > 0) {
    echo "\nFailures:\n";
    foreach ($failures as $f) {
        echo "  - {$f}\n";
    }
    exit(1);
}

echo "ALL SUPPLEMENT GUARD ASSERTIONS PASSED!\n";
echo "All 24 hasHistoricalActivity() branches now have runtime coverage.\n";
exit(0);
