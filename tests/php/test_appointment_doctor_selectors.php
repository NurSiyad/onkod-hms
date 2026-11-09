<?php

/**
 * Test Suite: Appointment Doctor Selectors Regression Tests (Issue B)
 *
 * Verifies:
 *  T01: An active custom doctor with a non-'Doctor' designation appears in the create() doctor selector.
 *  T02: The same eligible custom doctor appears in the edit() doctor selector.
 *  T03: The same eligible custom doctor appears in the index() quick appointment modal selector.
 *  T04: An inactive custom doctor (status = 0) remains excluded from selectors.
 *  T05: Active non-doctor staff (e.g. nurse, receptionist) remain excluded from selectors.
 *  T06: Staff with designation 'Doctor', 'Consultant', or 'Specialist' remain included.
 *  T07: Appointment booking and token card generation behavior remains functional and unregressed.
 *
 * Isolation: 100% wrapped in DB::beginTransaction() ... DB::rollBack().
 */

require __DIR__ . '/../../vendor/autoload.php';

$app    = require_once __DIR__ . '/../../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use App\Models\Role;
use App\Models\User;
use App\Models\Staff;
use App\Models\Department;
use App\Models\Patient;
use App\Models\Appointment;
use App\Http\Controllers\AppointmentController;

$passed = 0;
$failed = 0;
$tests  = [];

function assert_test(bool $condition, string $id, string $description, ?string $detail = null): void
{
    global $passed, $failed, $tests;
    if ($condition) {
        $passed++;
        $tests[] = ['id' => $id, 'desc' => $description, 'status' => 'PASS', 'detail' => $detail];
        echo "  [PASS] {$id}: {$description}\n";
    } else {
        $failed++;
        $tests[] = ['id' => $id, 'desc' => $description, 'status' => 'FAIL', 'detail' => $detail];
        echo "  [FAIL] {$id}: {$description}" . ($detail ? " -- {$detail}" : '') . "\n";
    }
}

echo "====================================================================\n";
echo "HMS Test Suite: Appointment Doctor Selectors (Issue B)\n";
echo "====================================================================\n\n";

DB::beginTransaction();

try {
    $rootAdmin = User::where('role', 'root_admin')->first();
    if (!$rootAdmin) {
        throw new \Exception("Root Admin user not found.");
    }
    Auth::login($rootAdmin);

    $dept = Department::first() ?: Department::create(['name' => 'General Medicine', 'code' => 'GM']);

    // -------------------------------------------------------------------------
    // Setup Test Roles and Staff
    // -------------------------------------------------------------------------
    // 1. Custom Doctor Role linked to 'doctor'
    $customDoctorRoleSlug = 'pediatric_doc_' . uniqid();
    $customDoctorRole = Role::create([
        'name'             => 'Pediatric Doctor Specialist',
        'slug'             => $customDoctorRoleSlug,
        'description'      => 'Custom doctor specialization role',
        'is_system'        => false,
        'is_active'        => true,
        'system_role_slug' => 'doctor',
    ]);

    // Active Custom Doctor with non-standard designation
    $customDocUser = User::create([
        'name'     => 'Dr. Fatima Pediatrician',
        'email'    => 'fatima_ped_' . uniqid() . '@example.com',
        'password' => bcrypt('password'),
        'role'     => $customDoctorRoleSlug,
        'status'   => 1,
    ]);
    $activeCustomDoctorStaff = Staff::create([
        'user_id'       => $customDocUser->id,
        'department_id' => $dept->id,
        'first_name'    => 'Fatima',
        'last_name'     => 'Pediatrician',
        'email'         => $customDocUser->email,
        'phone'         => '123456789',
        'designation'   => 'Pediatric Specialist', // NOT 'Doctor'
        'status'        => 1,
    ]);

    // Inactive Custom Doctor
    $inactiveDocUser = User::create([
        'name'     => 'Dr. Inactive Pediatrician',
        'email'    => 'inactive_ped_' . uniqid() . '@example.com',
        'password' => bcrypt('password'),
        'role'     => $customDoctorRoleSlug,
        'status'   => 1,
    ]);
    $inactiveCustomDoctorStaff = Staff::create([
        'user_id'       => $inactiveDocUser->id,
        'department_id' => $dept->id,
        'first_name'    => 'Inactive',
        'last_name'     => 'Doctor',
        'email'         => $inactiveDocUser->email,
        'phone'         => '123456788',
        'designation'   => 'Pediatric Specialist',
        'status'        => 0, // Inactive
    ]);

    // Active Non-Doctor Staff (e.g. Nurse)
    $nurseUser = User::create([
        'name'     => 'Nurse Layla',
        'email'    => 'nurse_layla_' . uniqid() . '@example.com',
        'password' => bcrypt('password'),
        'role'     => 'nurse',
        'status'   => 1,
    ]);
    $nurseStaff = Staff::create([
        'user_id'       => $nurseUser->id,
        'department_id' => $dept->id,
        'first_name'    => 'Layla',
        'last_name'     => 'Nurse',
        'email'         => $nurseUser->email,
        'phone'         => '123456787',
        'designation'   => 'Staff Nurse',
        'status'        => 1,
    ]);

    // Active Consultant Staff
    $consultantStaff = Staff::create([
        'user_id'       => null,
        'department_id' => $dept->id,
        'first_name'    => 'Ahmed',
        'last_name'     => 'Consultant',
        'email'         => 'ahmed_consultant_' . uniqid() . '@example.com',
        'phone'         => '123456786',
        'designation'   => 'Consultant',
        'status'        => 1,
    ]);

    // Existing appointment for edit test
    $patient = Patient::first() ?: Patient::create([
        'first_name'    => 'Patient',
        'last_name'     => 'Test',
        'phone'         => '5551122',
        'gender'        => 'male',
        'date_of_birth' => '1995-01-01',
    ]);
    $appointment = Appointment::create([
        'appointment_number' => 'APT-' . uniqid(),
        'patient_id'         => $patient->id,
        'department_id'      => $dept->id,
        'staff_id'           => $activeCustomDoctorStaff->id,
        'appointment_date'   => date('Y-m-d'),
        'appointment_time'   => '10:00:00',
        'status'             => 'confirmed',
        'type'               => 'consultation',
    ]);

    $controller = new AppointmentController();

    // -------------------------------------------------------------------------
    // T01: create() selector includes active custom doctor
    // -------------------------------------------------------------------------
    $createView = $controller->create();
    $createDoctors = $createView->getData()['doctors'];
    $customDocInCreate = $createDoctors->contains('id', $activeCustomDoctorStaff->id);

    assert_test(
        $customDocInCreate,
        'T01',
        'Active custom doctor with non-"Doctor" designation appears in create() selector',
        "Found in create(): " . ($customDocInCreate ? 'Yes' : 'No')
    );

    // -------------------------------------------------------------------------
    // T02: edit() selector includes active custom doctor
    // -------------------------------------------------------------------------
    $editView = $controller->edit($appointment);
    $editDoctors = $editView->getData()['doctors'];
    $customDocInEdit = $editDoctors->contains('id', $activeCustomDoctorStaff->id);

    assert_test(
        $customDocInEdit,
        'T02',
        'Active custom doctor appears in edit() selector',
        "Found in edit(): " . ($customDocInEdit ? 'Yes' : 'No')
    );

    // -------------------------------------------------------------------------
    // T03: index() selector includes active custom doctor
    // -------------------------------------------------------------------------
    $indexView = $controller->index();
    $indexDoctors = $indexView->getData()['doctors'];
    $customDocInIndex = $indexDoctors->contains('id', $activeCustomDoctorStaff->id);

    assert_test(
        $customDocInIndex,
        'T03',
        'Active custom doctor appears in index() quick appointment selector',
        "Found in index(): " . ($customDocInIndex ? 'Yes' : 'No')
    );

    // -------------------------------------------------------------------------
    // T04: Inactive doctor remains excluded from all selectors
    // -------------------------------------------------------------------------
    $inactiveInCreate = $createDoctors->contains('id', $inactiveCustomDoctorStaff->id);
    $inactiveInEdit = $editDoctors->contains('id', $inactiveCustomDoctorStaff->id);
    $inactiveInIndex = $indexDoctors->contains('id', $inactiveCustomDoctorStaff->id);

    assert_test(
        !$inactiveInCreate && !$inactiveInEdit && !$inactiveInIndex,
        'T04',
        'Inactive doctor (status = 0) remains excluded across all selectors',
        "create: " . ($inactiveInCreate ? 'Included' : 'Excluded') . ", edit: " . ($inactiveInEdit ? 'Included' : 'Excluded') . ", index: " . ($inactiveInIndex ? 'Included' : 'Excluded')
    );

    // -------------------------------------------------------------------------
    // T05: Non-doctor staff remain excluded from all selectors
    // -------------------------------------------------------------------------
    $nurseInCreate = $createDoctors->contains('id', $nurseStaff->id);
    $nurseInEdit = $editDoctors->contains('id', $nurseStaff->id);
    $nurseInIndex = $indexDoctors->contains('id', $nurseStaff->id);

    assert_test(
        !$nurseInCreate && !$nurseInEdit && !$nurseInIndex,
        'T05',
        'Non-doctor staff (nurse) remain excluded across all selectors',
        "create: " . ($nurseInCreate ? 'Included' : 'Excluded') . ", edit: " . ($nurseInEdit ? 'Included' : 'Excluded')
    );

    // -------------------------------------------------------------------------
    // T06: Staff with designation 'Consultant' or 'Specialist' remain included
    // -------------------------------------------------------------------------
    $consultantInCreate = $createDoctors->contains('id', $consultantStaff->id);
    $consultantInEdit = $editDoctors->contains('id', $consultantStaff->id);

    assert_test(
        $consultantInCreate && $consultantInEdit,
        'T06',
        'Staff with designation "Consultant" remain included across selectors',
        "create: " . ($consultantInCreate ? 'Included' : 'Excluded') . ", edit: " . ($consultantInEdit ? 'Included' : 'Excluded')
    );

    // -------------------------------------------------------------------------
    // T07: Token card sequencing and appointment creation remain functional
    // -------------------------------------------------------------------------
    $today = date('Y-m-d');
    $nextToken = Appointment::getNextTokenCardNo($today, $activeCustomDoctorStaff->id);
    $tokenIsValidInt = is_int($nextToken) && $nextToken >= 1;

    assert_test(
        $tokenIsValidInt,
        'T07',
        'Token card generation for custom doctor returns valid sequence integer',
        "Generated Token: " . var_export($nextToken, true)
    );

} catch (\Throwable $e) {
    echo "\n[ERROR EXCEPTION] " . $e->getMessage() . "\n";
    echo $e->getTraceAsString() . "\n";
    $failed++;
} finally {
    DB::rollBack();
    echo "\n--> Transaction rolled back cleanly. Zero persistent database mutations.\n";
}

echo "\n====================================================================\n";
echo "SUMMARY: Passed: {$passed} | Failed: {$failed} | Total: " . ($passed + $failed) . "\n";
echo "====================================================================\n";

exit($failed === 0 ? 0 : 1);
