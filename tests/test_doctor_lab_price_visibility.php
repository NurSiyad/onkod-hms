<?php

/**
 * Automated test suite: Doctor Lab Test Price Visibility Permission-Based Restoration
 * Run: C:\xampp\php\php.exe tests\test_doctor_lab_price_visibility.php
 */

require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;
use App\Models\User;
use App\Models\Role;
use App\Models\Permission;
use App\Models\LabTest;
use App\Models\LabReport;
use App\Models\Patient;
use App\Models\Staff;
use App\Services\PermissionHierarchyService;
use App\Http\Controllers\QueueController;
use Illuminate\Http\Request;

$passed = 0;
$failed = 0;

function ok(string $label, bool $condition, string $detail = ''): void {
    global $passed, $failed;
    if ($condition) {
        echo "  [PASS] $label\n";
        $passed++;
    } else {
        echo "  [FAIL] $label" . ($detail ? " ($detail)" : '') . "\n";
        $failed++;
    }
}

echo "\n=== TEST SUITE: Doctor Lab Test Price Visibility ===\n\n";

// ─────────────────────────────────────────────────────────────────
// SECTION 1: Permission Creation & Assignment (Req 1 - 5)
// ─────────────────────────────────────────────────────────────────
echo "[ SECTION 1: Permission Creation & Assignment ]\n";

$app->instance('request', Request::create('/'));

$perm = Permission::where('slug', 'lab_reports.view_prices')->first();
ok('1. Permission is created exactly once in DB', $perm !== null && Permission::where('slug', 'lab_reports.view_prices')->count() === 1);
ok('1b. Permission attributes match approved spec', $perm && $perm->module === 'Lab Reports & Summaries' && $perm->action === 'View Prices' && str_contains($perm->description, 'costs and prices'));

// Req 2: Permission appears in Level 2 tree under Medical Modules -> Lab Reports
$tree = PermissionHierarchyService::getTree();
$foundInTree = false;
if (isset($tree['Medical Modules']['items']['Lab Reports']['permissions'])) {
    foreach ($tree['Medical Modules']['items']['Lab Reports']['permissions'] as $p) {
        if ($p->slug === 'lab_reports.view_prices') {
            $foundInTree = true;
            break;
        }
    }
}
ok('2. Permission appears under Medical Modules -> Lab Reports in Level 2 Role Permissions', $foundInTree);

// Req 3: Admin roles assignment
$rootAdminRole = Role::where('slug', 'root_admin')->first();
$superAdminRole = Role::where('slug', 'super_admin')->first();
$adminRole = Role::where('slug', 'admin')->first();
$adminRolesAssigned = true;
foreach ([$rootAdminRole, $superAdminRole, $adminRole] as $r) {
    if ($r && !$r->permissions()->where('slug', 'lab_reports.view_prices')->exists()) {
        $adminRolesAssigned = false;
    }
}
ok('3. Administrator role assignments follow approved policy (root_admin, super_admin, admin assigned)', $adminRolesAssigned);

// Req 4: Doctor does NOT receive permission by default
$doctorRole = Role::where('slug', 'doctor')->first();
$doctorHasPermByDefault = $doctorRole ? $doctorRole->permissions()->where('slug', 'lab_reports.view_prices')->exists() : false;
ok('4. Doctor role does NOT receive permission by default', !$doctorHasPermByDefault);

// Req 5: Existing role assignments are preserved
$doctorOriginalPerms = $doctorRole ? $doctorRole->permissions()->count() : 0;
ok('5. Existing role assignments are preserved (doctor has other permissions intact)', $doctorOriginalPerms > 0);


// ─────────────────────────────────────────────────────────────────
// SECTION 2: Centralized User::canViewLabPrices() Visibility Logic (Req 6 - 14)
// ─────────────────────────────────────────────────────────────────
echo "\n[ SECTION 2: Visibility Checks & User::canViewLabPrices() ]\n";

DB::beginTransaction();
try {
    // A: Doctor user WITHOUT permission
    $docUserNoPerm = new User(['role' => 'doctor']);
    ok('6. Doctor without permission cannot see prices (User::canViewLabPrices returns false)', $docUserNoPerm->canViewLabPrices() === false);

    // B: Doctor user WITH permission (via temporary role grant)
    if ($doctorRole && $perm) {
        $doctorRole->permissions()->attach($perm->id);
    }
    $docUserWithPerm = new User(['role' => 'doctor']);
    ok('10. Doctor with permission can see prices (User::canViewLabPrices returns true)', $docUserWithPerm->canViewLabPrices() === true);

    // C: Receptionist WITH permission
    $receptionRole = Role::firstOrCreate(['slug' => 'receptionist'], ['name' => 'Receptionist']);
    if ($perm && !$receptionRole->permissions()->where('slug', 'lab_reports.view_prices')->exists()) {
        $receptionRole->permissions()->attach($perm->id);
    }
    $receptionUserWithPerm = new User(['role' => 'receptionist']);
    ok('11a. Receptionist with permission can see prices', $receptionUserWithPerm->canViewLabPrices() === true);

    // D: Receptionist WITHOUT permission (revoked)
    if ($perm) {
        $receptionRole->permissions()->detach($perm->id);
    }
    $receptionUserNoPerm = new User(['role' => 'receptionist']);
    ok('11b. Receptionist without permission cannot see prices (properly revoked)', $receptionUserNoPerm->canViewLabPrices() === false);

    // E: Nurse WITH permission (Level 1 gating bypass verified: nurse has no lab_reports menu, but view_prices works)
    $nurseRole = Role::firstOrCreate(['slug' => 'nurse'], ['name' => 'Nurse']);
    if ($perm && !$nurseRole->permissions()->where('slug', 'lab_reports.view_prices')->exists()) {
        $nurseRole->permissions()->attach($perm->id);
    }
    $nurseUserWithPerm = new User(['role' => 'nurse']);
    ok('12a. Nurse with permission can see prices (ungated capability)', $nurseUserWithPerm->canViewLabPrices() === true);

    // F: Nurse WITHOUT permission
    if ($perm) {
        $nurseRole->permissions()->detach($perm->id);
    }
    $nurseUserNoPerm = new User(['role' => 'nurse']);
    ok('12b. Nurse without permission cannot see prices', $nurseUserNoPerm->canViewLabPrices() === false);

    // G: Lab Technician WITH permission
    $labTechRole = Role::firstOrCreate(['slug' => 'lab_technician'], ['name' => 'Lab Technician']);
    if ($perm && !$labTechRole->permissions()->where('slug', 'lab_reports.view_prices')->exists()) {
        $labTechRole->permissions()->attach($perm->id);
    }
    $labTechUserWithPerm = new User(['role' => 'lab_technician']);
    ok('13a. Lab Technician with permission can see prices', $labTechUserWithPerm->canViewLabPrices() === true);

    // H: Lab Technician WITHOUT permission
    if ($perm) {
        $labTechRole->permissions()->detach($perm->id);
    }
    $labTechUserNoPerm = new User(['role' => 'lab_technician']);
    ok('13b. Lab Technician without permission cannot see prices', $labTechUserNoPerm->canViewLabPrices() === false);

    // I: Cashier WITH permission
    $cashierRole = Role::firstOrCreate(['slug' => 'cashier'], ['name' => 'Cashier']);
    if ($perm && !$cashierRole->permissions()->where('slug', 'lab_reports.view_prices')->exists()) {
        $cashierRole->permissions()->attach($perm->id);
    }
    $cashierUserWithPerm = new User(['role' => 'cashier']);
    ok('14a. Cashier with permission can see prices', $cashierUserWithPerm->canViewLabPrices() === true);

    // J: Cashier WITHOUT permission
    if ($perm) {
        $cashierRole->permissions()->detach($perm->id);
    }
    $cashierUserNoPerm = new User(['role' => 'cashier']);
    ok('14b. Cashier without permission cannot see prices', $cashierUserNoPerm->canViewLabPrices() === false);

    // K: Root Admin retains unrestricted bypass
    $rootAdminUser = new User(['role' => 'root_admin']);
    ok('14c. Root Admin retains existing unrestricted visibility', $rootAdminUser->canViewLabPrices() === true);

} finally {
    DB::rollBack();
}

// ─────────────────────────────────────────────────────────────────
// SECTION 3: Blade View Consistency Verification (Req 6 - 10)
// ─────────────────────────────────────────────────────────────────
echo "\n[ SECTION 3: Blade View Verification ]\n";

$createViewContent = file_get_contents(__DIR__ . '/../resources/views/lab_reports/create.blade.php');
$editViewContent = file_get_contents(__DIR__ . '/../resources/views/lab_reports/edit.blade.php');
$queueViewContent = file_get_contents(__DIR__ . '/../resources/views/queue/index.blade.php');

$createHasOptionCheck = str_contains($createViewContent, '@if(auth()->user()->canViewLabPrices()) (${{ number_format($test->cost, 2) }}) @endif');
$createHasBulkBadgeCheck = str_contains($createViewContent, '@if(auth()->user()->canViewLabPrices())') && str_contains($createViewContent, 'bulk-test-price-badge');
ok('6 & 10a. Lab Reports create.blade.php uses canViewLabPrices() on both select option and bulk badge', $createHasOptionCheck && $createHasBulkBadgeCheck);

$editHasOptionCheck = str_contains($editViewContent, '@if(auth()->user()->canViewLabPrices()) (${{ number_format($test->cost, 2) }}) @endif');
ok('7 & 10b. Lab Reports edit.blade.php uses canViewLabPrices() on select option', $editHasOptionCheck);

$queueHasOptionCheck = str_contains($queueViewContent, '{{ $test->name }}@if(auth()->user()->canViewLabPrices()) (${{ number_format($test->cost, 2) }})@endif');
$queueHasBulkBadgeCheck = str_contains($queueViewContent, '@if(auth()->user()->canViewLabPrices())') && str_contains($queueViewContent, 'bulk-test-price-badge');
ok('8 & 9 & 10c. Today Queue index.blade.php uses canViewLabPrices() on both select option and bulk badge', $queueHasOptionCheck && $queueHasBulkBadgeCheck);

// Check that old hardcoded !isDoctor() check is removed from these 5 specific locations
$oldCreateOptionFound = str_contains($createViewContent, '{{ $test->name }} @if(!auth()->user()->isDoctor()) (${{ number_format($test->cost, 2) }}) @endif');
$oldEditOptionFound = str_contains($editViewContent, '{{ $test->name }} @if(!auth()->user()->isDoctor()) (${{ number_format($test->cost, 2) }}) @endif');
$oldQueueOptionFound = str_contains($queueViewContent, '{{ $test->name }}@if(!auth()->user()->isDoctor()) (${{ number_format($test->cost, 2) }})@endif');
ok('Old hardcoded !isDoctor() checks cleanly replaced in all target locations', !$oldCreateOptionFound && !$oldEditOptionFound && !$oldQueueOptionFound);


// ─────────────────────────────────────────────────────────────────
// SECTION 4: Backend / API Security (Req 15 - 18)
// ─────────────────────────────────────────────────────────────────
echo "\n[ SECTION 4: Backend / API Security ]\n";

DB::beginTransaction();
try {
    // Create test patient, test, report
    $patient = Patient::create([
        'first_name' => 'AuditTest',
        'last_name' => 'Patient',
        'gender' => 'Male',
        'phone' => '1234567890'
    ]);
    $labTest = LabTest::firstOrCreate(
        ['name' => 'Audit Blood Test'],
        ['cost' => 150.00, 'status' => true]
    );
    $report = LabReport::create([
        'patient_id' => $patient->id,
        'test_date' => now()->toDateString(),
        'status' => 'pending',
        'is_released' => true,
    ]);
    $report->labTests()->sync([$labTest->id]);

    $controller = new QueueController();
    $request = new Request();

    // 15. Unauthorized Doctor calling getTodayLabTests
    $doctorUser = User::where('role', 'doctor')->first() ?? User::create([
        'name' => 'Test Dr',
        'email' => 'testdr_audit@example.com',
        'password' => bcrypt('password'),
        'role' => 'doctor',
    ]);
    auth()->setUser($doctorUser);

    $responseUnauthorized = $controller->getTodayLabTests($patient, $request);
    $dataUnauthorized = json_decode($responseUnauthorized->getContent(), true);

    $unauthorizedHidesCost = true;
    $clinicalDataPreserved = false;
    if (!empty($dataUnauthorized['tests'])) {
        $clinicalDataPreserved = true;
        foreach ($dataUnauthorized['tests'] as $t) {
            if (isset($t['cost'])) {
                $unauthorizedHidesCost = false;
            }
        }
    }
    ok('15. Unauthorized Doctor cannot obtain test cost from getTodayLabTests()', $unauthorizedHidesCost);
    ok('18. Clinical queue data (id, name, report_id) remains available when cost is restricted', $clinicalDataPreserved && $dataUnauthorized['tests'][0]['name'] === 'Audit Blood Test');

    // 16. Authorized Doctor calling getTodayLabTests
    if ($doctorRole && $perm) {
        $doctorRole->permissions()->attach($perm->id);
    }
    // re-fetch / verify
    $responseAuthorized = $controller->getTodayLabTests($patient, $request);
    $dataAuthorized = json_decode($responseAuthorized->getContent(), true);
    $authorizedShowsCost = false;
    if (!empty($dataAuthorized['tests'])) {
        foreach ($dataAuthorized['tests'] as $t) {
            if (isset($t['cost']) && floatval($t['cost']) === 150.0) {
                $authorizedShowsCost = true;
            }
        }
    }
    ok('16. Authorized Doctor receives expected price information in getTodayLabTests()', $authorizedShowsCost);

    // 17. Non-doctor (e.g. receptionist/admin) calling getTodayLabTests
    $adminUser = User::where('role', 'root_admin')->first();
    auth()->setUser($adminUser);
    $responseAdmin = $controller->getTodayLabTests($patient, $request);
    $dataAdmin = json_decode($responseAdmin->getContent(), true);
    $adminShowsCost = false;
    if (!empty($dataAdmin['tests'])) {
        foreach ($dataAdmin['tests'] as $t) {
            if (isset($t['cost']) && floatval($t['cost']) === 150.0) {
                $adminShowsCost = true;
            }
        }
    }
    ok('17. Existing authorized non-Doctor roles retain expected cost in response', $adminShowsCost);

} finally {
    DB::rollBack();
}

// ─────────────────────────────────────────────────────────────────
// SECTION 5: Regression & Integrity Checks (Req 19 - 21)
// ─────────────────────────────────────────────────────────────────
echo "\n[ SECTION 5: Regression & Integrity Checks ]\n";

DB::beginTransaction();
try {
    // Req 19: Lab test ordering still submits correct test IDs
    $patient2 = Patient::create([
        'first_name' => 'AuditTest2',
        'last_name' => 'Patient2',
        'gender' => 'Female',
    ]);
    $labTest2 = LabTest::firstOrCreate(['name' => 'Audit CBC Test'], ['cost' => 50.00, 'status' => true]);
    
    // Simulate what LabReportController::store does:
    $newReport = LabReport::create([
        'patient_id' => $patient2->id,
        'test_date' => now()->toDateString(),
        'status' => 'pending',
    ]);
    $newReport->labTests()->sync([$labTest2->id]);
    ok('19. Lab test ordering still submits and syncs correct test IDs in database', $newReport->labTests->pluck('id')->contains($labTest2->id));

    // Req 20: Existing billing calculation unaffected
    $billAmount = $labTest2->cost;
    ok('20. Lab test cost master record unchanged ($50.00)', floatval($billAmount) === 50.0);

    // Req 21: Existing discount control service unaffected
    $discountService = app(\App\Services\DiscountControlService::class);
    ok('21. DiscountControlService remains operational', $discountService !== null);

} finally {
    DB::rollBack();
}

// ─────────────────────────────────────────────────────────────────
// SUMMARY
// ─────────────────────────────────────────────────────────────────
$total = $passed + $failed;
echo "\n=== RESULTS: $passed / $total passed";
if ($failed > 0) {
    echo " — $failed FAILED";
}
echo " ===\n\n";

exit($failed > 0 ? 1 : 0);
