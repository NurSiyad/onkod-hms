<?php

/**
 * Automated Test Suite: HMS Phase 2 — Billing Appointment Context & Global Lab Price Permission
 *
 * Verifies:
 * - Issue 1: Appointment selector in Generate New Bill, explicit appointment vs patient-only scoping,
 *            appointment ownership validation, Lab Report link forwarding, and Today's Queue compatibility.
 * - Issue 2: Role-based permission lab_reports.view_prices configurability, persistence,
 *            runtime enforcement across Doctor, Receptionist, Nurse, Lab Tech, Cashier, Root Admin,
 *            and Level 1 ungated hierarchy bypass.
 *
 * Run: C:\xampp\php\php.exe tests\test_billing_appointment_context_and_prices.php
 */

require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$request = Illuminate\Http\Request::create('/');
$app->instance('request', $request);

use Illuminate\Support\Facades\DB;
use App\Models\User;
use App\Models\Role;
use App\Models\Permission;
use App\Models\Patient;
use App\Models\Appointment;
use App\Models\LabTest;
use App\Models\LabReport;
use App\Models\RadiologyRequest;
use App\Models\RadiologyServiceType;
use App\Http\Controllers\BillController;
use App\Http\Controllers\QueueController;
use App\Http\Controllers\RootAdminController;
use App\Services\PermissionHierarchyService;
use Illuminate\Http\Request;

$passed = 0;
$failed = 0;

function test_ok(string $label, bool $condition, string $detail = ''): void {
    global $passed, $failed;
    if ($condition) {
        echo "  [PASS] $label\n";
        $passed++;
    } else {
        echo "  [FAIL] $label" . ($detail ? " ($detail)" : '') . "\n";
        $failed++;
    }
}

echo "\n=================================================================\n";
echo " HMS Phase 2 Verification: Billing Context & Global Lab Prices\n";
echo "=================================================================\n\n";

// ─────────────────────────────────────────────────────────────────
// PART 1: ISSUE 1 — BILLING APPOINTMENT CONTEXT VERIFICATION
// ─────────────────────────────────────────────────────────────────
echo "── Part 1: Issue 1 — Billing Appointment Context & Scoping ──\n";

// 1. Blade View Inspection for Appointment Selector
$createBladeContent = file_get_contents(__DIR__ . '/../resources/views/bills/create.blade.php');
$hasApptSelect = str_contains($createBladeContent, 'name="appointment_id"') && str_contains($createBladeContent, 'id="appointment_id"');
$hasApptFilter = str_contains($createBladeContent, 'function filterAppointments(');
$hasDebounceAbort = str_contains($createBladeContent, 'currentAjaxReq.abort()') && str_contains($createBladeContent, 'seq !== requestSeq');

test_ok('1-1. bills/create.blade.php contains Linked Appointment selector (select name="appointment_id")', $hasApptSelect);
test_ok('1-2. bills/create.blade.php contains filterAppointments() patient filtering logic', $hasApptFilter);
test_ok('1-3. bills/create.blade.php implements request sequence check and abort to prevent race conditions', $hasDebounceAbort);

// 2. Lab Reports Bill Links Forward Appointment Context
$labIndexContent = file_get_contents(__DIR__ . '/../resources/views/lab_reports/index.blade.php');
$labShowContent = file_get_contents(__DIR__ . '/../resources/views/lab_reports/show.blade.php');

$labIndexForwardsAppt = str_contains($labIndexContent, "['patient_id' => \$report->patient_id, 'appointment_id' => \$report->appointment_id]");
$labShowForwardsAppt = str_contains($labShowContent, "['patient_id' => \$labReport->patient_id, 'appointment_id' => \$labReport->appointment_id]");

test_ok('1-4. lab_reports/index.blade.php forwards appointment_id in Bill action URL', $labIndexForwardsAppt);
test_ok('1-5. lab_reports/show.blade.php forwards appointment_id in Bill action URL', $labShowForwardsAppt);

// 3. Controller-level Behavioral Tests for Scoping
DB::beginTransaction();
try {
    $ctrl = app(BillController::class);

    // Create 2 test patients
    $patientA = Patient::create([
        'first_name' => 'BillTestA',
        'last_name' => 'User',
        'phone' => '1111111111',
        'gender' => 'Male'
    ]);
    $patientB = Patient::create([
        'first_name' => 'BillTestB',
        'last_name' => 'User',
        'phone' => '2222222222',
        'gender' => 'Female'
    ]);

    $staff = DB::table('staff')->first();
    $staffId = $staff ? $staff->id : 1;
    $dept = DB::table('departments')->first();
    $deptId = $dept ? $dept->id : 1;

    // Create Appointment for Patient A
    $apptA = Appointment::create([
        'patient_id' => $patientA->id,
        'staff_id' => $staffId,
        'department_id' => $deptId,
        'appointment_date' => now()->toDateString(),
        'appointment_time' => '10:00:00',
        'status' => 'confirmed',
        'card_fee' => 25.00
    ]);

    // Create a historical Appointment for Patient A
    $apptAHistorical = Appointment::create([
        'patient_id' => $patientA->id,
        'staff_id' => $staffId,
        'department_id' => $deptId,
        'appointment_date' => now()->subDays(30)->toDateString(),
        'appointment_time' => '09:00:00',
        'status' => 'completed',
        'card_fee' => 30.00
    ]);

    // Create Lab Test
    $test = LabTest::firstOrCreate(['name' => 'CBC Panel'], ['cost' => 45.00, 'status' => true]);

    // 1. Lab Report linked to current Appt A
    $lrApptA = LabReport::create([
        'patient_id' => $patientA->id,
        'appointment_id' => $apptA->id,
        'test_date' => now()->toDateString(),
        'status' => 'pending'
    ]);
    $lrApptA->labTests()->sync([$test->id]);

    // 2. Lab Report linked to historical Appt A
    $lrHistA = LabReport::create([
        'patient_id' => $patientA->id,
        'appointment_id' => $apptAHistorical->id,
        'test_date' => now()->subDays(30)->toDateString(),
        'status' => 'completed'
    ]);
    $lrHistA->labTests()->sync([$test->id]);

    // 3. Unlinked Lab Report for Patient A (walk-in)
    $lrUnlinkedA = LabReport::create([
        'patient_id' => $patientA->id,
        'appointment_id' => null,
        'test_date' => now()->toDateString(),
        'status' => 'pending'
    ]);
    $lrUnlinkedA->labTests()->sync([$test->id]);

    // 4. Radiology Service and Request for Appt A
    $radReqA = RadiologyRequest::create([
        'patient_id' => $patientA->id,
        'appointment_id' => $apptA->id,
        'request_number' => 'RAD-TEST-' . uniqid(),
        'request_date' => now()->toDateString(),
        'service_name' => 'Chest X-Ray',
        'cost' => 80.00,
        'status' => 'completed'
    ]);

    // Case A: Explicit Appointment Selection (Patient A + Appt A)
    // Expected: Current Appt A services (lab, rad, consult) + legitimate unlinked services; strictly EXCLUDE historical Appt
    $reqExplicit = new Request(['patient_id' => $patientA->id, 'appointment_id' => $apptA->id]);
    $respExplicit = $ctrl->getAppointmentServices($reqExplicit)->getData(true);
    test_ok('1-6. Explicit appointment query succeeds', $respExplicit['success'] === true);

    $explicitLabIds = array_column(array_filter($respExplicit['services'], fn($s) => $s['type'] === 'lab'), 'lab_report_id');
    $explicitRadIds = array_column(array_filter($respExplicit['services'], fn($s) => $s['type'] === 'radiology'), 'id');
    $hasConsultation = count(array_filter($respExplicit['services'], fn($s) => $s['type'] === 'consultation')) > 0;

    test_ok('1-7. Explicit appointment query returns appointment-linked lab request', in_array($lrApptA->id, $explicitLabIds, true));
    test_ok('1-8. Explicit appointment query returns appointment-linked radiology request', in_array($radReqA->id, $explicitRadIds, true));
    test_ok('1-9. Explicit appointment query returns consultation fee', $hasConsultation);
    test_ok('1-10. Explicit appointment query includes unlinked patient-level services', in_array($lrUnlinkedA->id, $explicitLabIds, true));
    test_ok('1-11. Explicit appointment query STRICTLY EXCLUDES historical appointment services', !in_array($lrHistA->id, $explicitLabIds, true));

    // Case B: Patient-Only Billing (No appointment selected)
    // Expected: ONLY unlinked services (appointment_id IS NULL), NO appointment services, NO consultation fee
    $reqPatientOnly = new Request(['patient_id' => $patientA->id]);
    $respPatientOnly = $ctrl->getAppointmentServices($reqPatientOnly)->getData(true);
    $patientOnlyLabIds = array_column(array_filter($respPatientOnly['services'], fn($s) => $s['type'] === 'lab'), 'lab_report_id');
    $patientOnlyHasConsult = count(array_filter($respPatientOnly['services'], fn($s) => $s['type'] === 'consultation')) > 0;

    test_ok('1-12. Patient-only billing returns unlinked patient-level service', in_array($lrUnlinkedA->id, $patientOnlyLabIds, true));
    test_ok('1-13. Patient-only billing strictly excludes appointment-linked services', !in_array($lrApptA->id, $patientOnlyLabIds, true) && !in_array($lrHistA->id, $patientOnlyLabIds, true));
    test_ok('1-14. Patient-only billing does not return consultation fee', !$patientOnlyHasConsult);

    // Case C: Mismatched Patient and Appointment (Patient B + Appt A)
    // Expected: HTTP 422
    $reqMismatch = new Request(['patient_id' => $patientB->id, 'appointment_id' => $apptA->id]);
    $respMismatch = $ctrl->getAppointmentServices($reqMismatch);
    test_ok('1-15. Mismatched patient_id and appointment_id returns HTTP 422', $respMismatch->getStatusCode() === 422);

    // Case D: Nonexistent Appointment
    $reqNonexistent = new Request(['patient_id' => $patientA->id, 'appointment_id' => 99999999]);
    $respNonexistent = $ctrl->getAppointmentServices($reqNonexistent);
    test_ok('1-16. Nonexistent appointment_id returns HTTP 422', $respNonexistent->getStatusCode() === 422);

} finally {
    DB::rollBack();
}


// ─────────────────────────────────────────────────────────────────
// PART 2: ISSUE 2 — GLOBAL ROLE LAB PRICE PERMISSION
// ─────────────────────────────────────────────────────────────────
echo "\n── Part 2: Issue 2 — Global Role Lab Price Permission ──\n";

// 1. Hierarchy & Definition
$perm = Permission::where('slug', 'lab_reports.view_prices')->first();
test_ok('2-1. Permission lab_reports.view_prices exists in permissions catalog', $perm !== null);

$ungated = PermissionHierarchyService::ungatedPermissions();
test_ok('2-2. PermissionHierarchyService defines lab_reports.view_prices as ungated capability', in_array('lab_reports.view_prices', $ungated, true));

$requiredMenus = PermissionHierarchyService::getSidebarMenusForPermission('lab_reports.view_prices');
test_ok('2-3. getSidebarMenusForPermission returns empty array for ungated capability (no L1 lock)', empty($requiredMenus));

// 2. Multi-Role Permission Grant & Revoke Behavioral Tests
DB::beginTransaction();
try {
    // Test Doctor
    $docUser = new User(['role' => 'doctor']);
    $doctorRole = Role::firstOrCreate(['slug' => 'doctor'], ['name' => 'Doctor']);
    $doctorRole->permissions()->detach($perm->id);
    test_ok('2-4. Doctor WITHOUT permission cannot view prices', $docUser->canViewLabPrices() === false);

    $doctorRole->permissions()->attach($perm->id);
    test_ok('2-5. Doctor WITH permission CAN view prices', $docUser->canViewLabPrices() === true);
    $doctorRole->permissions()->detach($perm->id);

    // Test Receptionist
    $recUser = new User(['role' => 'receptionist']);
    $recRole = Role::firstOrCreate(['slug' => 'receptionist'], ['name' => 'Receptionist']);
    $recRole->permissions()->detach($perm->id);
    test_ok('2-6. Receptionist WITHOUT permission cannot view prices (no hardcoded bypass)', $recUser->canViewLabPrices() === false);

    $recRole->permissions()->attach($perm->id);
    test_ok('2-7. Receptionist WITH permission CAN view prices', $recUser->canViewLabPrices() === true);

    // Test Nurse (Role without lab_reports sidebar menu)
    $nurseUser = new User(['role' => 'nurse']);
    $nurseRole = Role::firstOrCreate(['slug' => 'nurse'], ['name' => 'Nurse']);
    $nurseRole->permissions()->detach($perm->id);
    test_ok('2-8. Nurse WITHOUT permission cannot view prices', $nurseUser->canViewLabPrices() === false);

    $nurseRole->permissions()->attach($perm->id);
    test_ok('2-9. Nurse WITH permission CAN view prices (works even without lab_reports sidebar menu)', $nurseUser->canViewLabPrices() === true);
    $nurseRole->permissions()->detach($perm->id);

    // Test Lab Technician
    $labTechUser = new User(['role' => 'lab_technician']);
    $labTechRole = Role::firstOrCreate(['slug' => 'lab_technician'], ['name' => 'Lab Technician']);
    $labTechRole->permissions()->detach($perm->id);
    test_ok('2-10. Lab Technician WITHOUT permission cannot view prices', $labTechUser->canViewLabPrices() === false);

    $labTechRole->permissions()->attach($perm->id);
    test_ok('2-11. Lab Technician WITH permission CAN view prices', $labTechUser->canViewLabPrices() === true);

    // Test Cashier
    $cashierUser = new User(['role' => 'cashier']);
    $cashierRole = Role::firstOrCreate(['slug' => 'cashier'], ['name' => 'Cashier']);
    $cashierRole->permissions()->detach($perm->id);
    test_ok('2-12. Cashier WITHOUT permission cannot view prices', $cashierUser->canViewLabPrices() === false);

    $cashierRole->permissions()->attach($perm->id);
    test_ok('2-13. Cashier WITH permission CAN view prices', $cashierUser->canViewLabPrices() === true);
    $cashierRole->permissions()->detach($perm->id);

    // Test Root Admin Bypass
    $rootAdmin = new User(['role' => 'root_admin']);
    test_ok('2-14. Root Admin retains unrestricted price visibility bypass', $rootAdmin->canViewLabPrices() === true);

    // Test Role Configuration Save & Persistence via Controller
    $rootController = new RootAdminController();
    $testRole = Role::create([
        'name' => 'Test Price Config Role',
        'slug' => 'test_price_config_role',
        'is_active' => true,
    ]);

    // Save with permission
    $saveRequest = new Request([
        'name' => 'Test Price Config Role',
        'is_active' => 1,
        'permissions' => [$perm->id],
        'action' => 'save'
    ]);
    $authRoot = User::where('role', 'root_admin')->first();
    auth()->setUser($authRoot);
    $rootController->rolesUpdate($saveRequest, $testRole);

    $roleUser = new User(['role' => $testRole->slug]);
    test_ok('2-15. Permission assignment persists via rolesUpdate and user can view prices', $roleUser->canViewLabPrices() === true);

    // Save without permission (revoke)
    $revokeRequest = new Request([
        'name' => 'Test Price Config Role',
        'is_active' => 1,
        'permissions' => [],
        'action' => 'save'
    ]);
    $rootController->rolesUpdate($revokeRequest, $testRole);
    test_ok('2-16. Revoking permission via rolesUpdate immediately revokes price visibility', $roleUser->canViewLabPrices() === false);

    // API Price Masking in QueueController::getTodayLabTests
    $patientQ = Patient::create(['first_name' => 'QTest', 'phone' => '9999999999', 'gender' => 'Male']);
    $labTestQ = LabTest::firstOrCreate(['name' => 'Q Test Panel'], ['cost' => 120.00, 'status' => true]);
    $reportQ = LabReport::create(['patient_id' => $patientQ->id, 'test_date' => now()->toDateString(), 'status' => 'pending', 'is_released' => true]);
    $reportQ->labTests()->sync([$labTestQ->id]);

    $queueCtrl = new QueueController();
    $dummyReq = new Request();

    // User without permission
    auth()->setUser($docUser);
    $jsonUnauth = json_decode($queueCtrl->getTodayLabTests($patientQ, $dummyReq)->getContent(), true);
    test_ok('2-17. getTodayLabTests masks test cost when user lacks permission', !isset($jsonUnauth['tests'][0]['cost']));

    // User with permission
    auth()->setUser($authRoot);
    $jsonAuth = json_decode($queueCtrl->getTodayLabTests($patientQ, $dummyReq)->getContent(), true);
    test_ok('2-18. getTodayLabTests includes test cost when user has permission', isset($jsonAuth['tests'][0]['cost']) && floatval($jsonAuth['tests'][0]['cost']) === 120.00);

} finally {
    DB::rollBack();
}

// ─────────────────────────────────────────────────────────────────
// SUMMARY
// ─────────────────────────────────────────────────────────────────
$total = $passed + $failed;
echo "\n=================================================================\n";
echo " RESULTS: $passed / $total passed";
if ($failed > 0) {
    echo " — $failed FAILED";
}
echo "\n=================================================================\n\n";

exit($failed > 0 ? 1 : 0);
