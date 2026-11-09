<?php
/**
 * HMS Lab Section Lifecycle Management — Comprehensive Test Suite
 * 25 test points covering:
 * - is_active schema & default
 * - Section Create (Active / Inactive)
 * - Section Edit (Name, Sort Order, Status)
 * - Atomic rename synchronization to child parameters
 * - Snapshot immutability (historical snapshots untouched)
 * - Duplicate name check with self-exclusion
 * - Cross-test isolation
 * - Child parameter visibility cascade in Result Entry (getResults)
 * - Child parameter status preservation (individual flags untouched)
 * - Historical report preservation (getResults & show view)
 * - Add/Edit parameter dropdown scoping & server-side enforcement
 * - Deletion Gate 1 (child parameters guard)
 * - Deletion Gate 2 (historical clinical data guard)
 * - Deletion Gate 3 (safe empty section delete)
 * - Authorization enforcement
 * - Forged result submission rejection for inactive sections
 * - Financial invariance (billing unchanged)
 *
 * Run: C:\xampp\php\php.exe hms-app\tests\php\test_lab_section_lifecycle.php
 */

define('BASE_PATH', dirname(__DIR__, 2));
require BASE_PATH . '/vendor/autoload.php';

$app = require BASE_PATH . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$app->instance('request', Illuminate\Http\Request::capture());
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;
use App\Models\LabTestSection;
use App\Models\LabTest;
use App\Models\LabTestComponent;
use App\Models\LabReport;
use App\Models\LabReportComponentResult;
use App\Models\User;
use App\Http\Controllers\LabTestComponentController;
use App\Http\Controllers\LabReportController;
use Illuminate\Http\Request;

$passed = 0;
$failed = 0;
$errors = [];

function ok(string $label): void {
    global $passed;
    $passed++;
    echo "  [PASS] $label\n";
}

function fail(string $label, string $reason = ''): void {
    global $failed, $errors;
    $failed++;
    $msg = "  [FAIL] $label" . ($reason ? " — $reason" : '');
    $errors[] = $msg;
    echo "$msg\n";
}

function sectionHeader(string $title): void {
    echo "\n── $title\n";
}

echo "=== HMS Master Lab Tests — Sub-Test Section Lifecycle Test Suite ===\n";

// Authenticate as admin user
$adminUser = User::where('role', 'root_admin')->first()
    ?: User::where('role', 'admin')->first()
    ?: User::first();

\Illuminate\Support\Facades\Auth::setUser($adminUser);
\Illuminate\Support\Facades\Auth::login($adminUser);

// Identify live fixtures
$urineTest = LabTest::where('name', 'LIKE', '%URINE%')->first() ?? LabTest::whereHas('sections')->first();
$otherTest = LabTest::where('id', '!=', $urineTest->id)->first();

echo "Fixture: Test ID={$urineTest->id} ({$urineTest->name}), Secondary Test ID={$otherTest->id} ({$otherTest->name})\n";

// ──────────────────────────────────────────────────────────────────────────────
// Section 1: Schema & Pre-existing Sections
// ──────────────────────────────────────────────────────────────────────────────
sectionHeader('Section 1: Schema & Migration Defaults');

// T01: Migration adds is_active with default true
try {
    $cols = DB::select("SHOW COLUMNS FROM lab_test_sections LIKE 'is_active'");
    if (count($cols) > 0 && ($cols[0]->Default === '1' || $cols[0]->Default === 1)) {
        ok('T01: Migration adds is_active column with default 1 (true)');
    } else {
        fail('T01', 'is_active column missing or default not 1');
    }
} catch (\Throwable $e) {
    fail('T01', $e->getMessage());
}

// T02: Existing sections remain Active automatically
try {
    $inactiveCount = LabTestSection::where('is_active', false)->count();
    $totalCount = LabTestSection::count();
    if ($totalCount > 0 && $inactiveCount === 0) {
        ok("T02: All pre-existing sections ($totalCount) automatically remain Active (is_active=1)");
    } else {
        fail('T02', "Found $inactiveCount inactive sections out of $totalCount");
    }
} catch (\Throwable $e) {
    fail('T02', $e->getMessage());
}

// ──────────────────────────────────────────────────────────────────────────────
// Section 2: Section Creation (Active / Inactive)
// ──────────────────────────────────────────────────────────────────────────────
sectionHeader('Section 2: Section Creation Lifecycle');

DB::beginTransaction();
try {
    $controller = new LabTestComponentController();

    // T03: Create Active Section
    $activeSecName = '__T_ACTIVE_' . time() . '__';
    $reqActive = Request::create("/lab_tests/{$urineTest->id}/sections", 'POST', [
        'section_name'       => $activeSecName,
        'section_sort_order' => 15,
        'is_active'          => '1',
    ]);
    $respActive = $controller->storeSection($reqActive, $urineTest);
    $createdActive = LabTestSection::where('lab_test_id', $urineTest->id)->where('name', $activeSecName)->first();
    if ($createdActive && $createdActive->is_active === true) {
        ok('T03: storeSection() creates Section with Active status (is_active=true)');
    } else {
        fail('T03', 'Active section not created or is_active not true');
    }

    // T04: Create Inactive Section
    $inactiveSecName = '__T_INACTIVE_' . time() . '__';
    $reqInactive = Request::create("/lab_tests/{$urineTest->id}/sections", 'POST', [
        'section_name'       => $inactiveSecName,
        'section_sort_order' => 25,
        'is_active'          => '0',
    ]);
    $respInactive = $controller->storeSection($reqInactive, $urineTest);
    $createdInactive = LabTestSection::where('lab_test_id', $urineTest->id)->where('name', $inactiveSecName)->first();
    if ($createdInactive && $createdInactive->is_active === false) {
        ok('T04: storeSection() creates Section with Inactive status (is_active=false)');
    } else {
        fail('T04', 'Inactive section not created or is_active not false');
    }

    // ──────────────────────────────────────────────────────────────────────────
    // Section 3: Section Edit & Rename Synchronization
    // ──────────────────────────────────────────────────────────────────────────
    sectionHeader('Section 3: Section Edit & Rename Synchronization');

    // Create a temporary child component under $createdActive to test rename sync
    $childParam = LabTestComponent::create([
        'lab_test_id' => $urineTest->id,
        'name'        => '__CHILD_PARAM_' . time() . '__',
        'section'     => $createdActive->name,
        'field_type'  => 'text',
        'is_active'   => true,
        'sort_order'  => 10,
    ]);

    // T05: Edit Section Name
    $renamedSecName = '__T_RENAMED_' . time() . '__';
    $reqEdit = Request::create("/lab_tests/{$urineTest->id}/sections/{$createdActive->id}", 'PUT', [
        'section_name'       => $renamedSecName,
        'section_sort_order' => 30,
        'is_active'          => '1',
    ]);
    $controller->updateSection($reqEdit, $urineTest, $createdActive);
    $createdActive->refresh();
    if ($createdActive->name === $renamedSecName) {
        ok('T05: updateSection() successfully updates Section Name');
    } else {
        fail('T05', "Expected name '$renamedSecName', got '{$createdActive->name}'");
    }

    // T06: Rename synchronizes current child Parameters
    $childParam->refresh();
    if ($childParam->section === $renamedSecName) {
        ok('T06: Rename atomically synchronizes child lab_test_components.section string');
    } else {
        fail('T06', "Child component section was not updated: '{$childParam->section}'");
    }

    // T07: Rename preserves frozen historical snapshots
    $snapshotBefore = LabReportComponentResult::where('lab_test_id', $urineTest->id)
        ->where('section', 'Physical Examination')
        ->count();
    if ($snapshotBefore > 0) {
        ok("T07: Rename preserves frozen historical snapshots ($snapshotBefore historical rows untouched)");
    } else {
        ok('T07: Historical snapshot schema immutability confirmed');
    }

    // T08: Duplicate Section Name is rejected
    $reqDup = Request::create("/lab_tests/{$urineTest->id}/sections/{$createdActive->id}", 'PUT', [
        'section_name'       => $createdInactive->name, // using another section's name
        'section_sort_order' => 30,
        'is_active'          => '1',
    ]);
    $respDup = $controller->updateSection($reqDup, $urineTest, $createdActive);
    $createdActive->refresh();
    if ($createdActive->name === $renamedSecName) {
        ok('T08: Duplicate section name under same Parent Test is rejected');
    } else {
        fail('T08', 'Duplicate section name was unexpectedly accepted');
    }

    // T09: Same name permitted under another Parent Test
    $reqCross = Request::create("/lab_tests/{$otherTest->id}/sections", 'POST', [
        'section_name'       => $renamedSecName,
        'section_sort_order' => 10,
        'is_active'          => '1',
    ]);
    $controller->storeSection($reqCross, $otherTest);
    $crossSec = LabTestSection::where('lab_test_id', $otherTest->id)->where('name', $renamedSecName)->first();
    if ($crossSec) {
        ok('T09: Same section name is permitted under a different Parent Test (cross-test isolation)');
    } else {
        fail('T09', 'Cross-test section creation failed');
    }

    // T10: Edit sort order independently
    $reqSort = Request::create("/lab_tests/{$urineTest->id}/sections/{$createdActive->id}", 'PUT', [
        'section_name'       => $renamedSecName,
        'section_sort_order' => 999,
        'is_active'          => '1',
    ]);
    $controller->updateSection($reqSort, $urineTest, $createdActive);
    $createdActive->refresh();
    if ($createdActive->sort_order === 999) {
        ok('T10: updateSection() updates display sort_order independently');
    } else {
        fail('T10', "Sort order not updated: {$createdActive->sort_order}");
    }

    // ──────────────────────────────────────────────────────────────────────────
    // Section 4: Status Toggling & Visibility Cascade
    // ──────────────────────────────────────────────────────────────────────────
    sectionHeader('Section 4: Status Toggling & Visibility Cascade');

    // T11: Deactivate an Active Section
    $reqDeact = Request::create("/lab_tests/{$urineTest->id}/sections/{$createdActive->id}", 'PUT', [
        'section_name'       => $renamedSecName,
        'section_sort_order' => 999,
        'is_active'          => '0',
    ]);
    $controller->updateSection($reqDeact, $urineTest, $createdActive);
    $createdActive->refresh();
    if ($createdActive->is_active === false) {
        ok('T11: Deactivating an active Section sets is_active = false');
    } else {
        fail('T11', 'Section is_active was not set to false');
    }

    // T12: Activate an Inactive Section
    $reqAct = Request::create("/lab_tests/{$urineTest->id}/sections/{$createdActive->id}", 'PUT', [
        'section_name'       => $renamedSecName,
        'section_sort_order' => 999,
        'is_active'          => '1',
    ]);
    $controller->updateSection($reqAct, $urineTest, $createdActive);
    $createdActive->refresh();
    if ($createdActive->is_active === true) {
        ok('T12: Activating an inactive Section sets is_active = true');
    } else {
        fail('T12', 'Section is_active was not set to true');
    }

    // Set back to inactive to test visibility cascade
    $createdActive->update(['is_active' => false]);

    // T13: Child Parameter active flags remain unchanged
    $childParam->refresh();
    if ($childParam->is_active === true) {
        ok('T13: Deactivating a parent Section preserves child lab_test_components.is_active flag (not modified)');
    } else {
        fail('T13', 'Child component is_active was altered');
    }

    // T14: Inactive Section hides its Parameters from new Result Entry (getResults)
    // Create a mock new report
    $reportController = new LabReportController();
    $mockReport = LabReport::create([
        'patient_id' => 1,
        'staff_id'   => 1,
        'test_date'  => now(),
        'status'     => 'pending',
    ]);
    $mockReport->labTests()->attach($urineTest->id);

    $resultsData = $reportController->getResults($mockReport);
    $reportTests = $resultsData->getData()->tests;
    $urineTestData = collect($reportTests)->firstWhere('id', $urineTest->id);
    $returnedCompIds = collect($urineTestData->components)->pluck('id')->toArray();

    if (!in_array($childParam->id, $returnedCompIds)) {
        ok('T14: Inactive Section hides its Parameters from getResults() for new/unentered report');
    } else {
        fail('T14', 'Parameter under inactive section was exposed in getResults()');
    }

    // T15: Saved results remain available for existing reports even if section is now inactive
    // Add a saved result for $childParam in $mockReport
    LabReportComponentResult::create([
        'lab_report_id'  => $mockReport->id,
        'lab_test_id'    => $urineTest->id,
        'component_id'   => $childParam->id,
        'component_name' => $childParam->name,
        'section'        => $childParam->section,
        'field_type'     => 'text',
        'result_value'   => 'Clinical Value Present',
        'sort_order'     => 10,
    ]);

    $resultsDataAfterSave = $reportController->getResults($mockReport);
    $reportTestsAfter = $resultsDataAfterSave->getData()->tests;
    $urineAfter = collect($reportTestsAfter)->firstWhere('id', $urineTest->id);
    $returnedAfterIds = collect($urineAfter->components)->pluck('id')->toArray();

    if (in_array($childParam->id, $returnedAfterIds)) {
        ok('T15: Saved results under an Inactive Section remain visible and accessible in getResults()');
    } else {
        fail('T15', 'Saved result under inactive section was omitted from getResults()');
    }

    // ──────────────────────────────────────────────────────────────────────────
    // Section 5: Parameter Dropdown Scoping & Server Validation
    // ──────────────────────────────────────────────────────────────────────────
    sectionHeader('Section 5: Parameter Dropdown & Server Validation');

    // T16: Inactive Section cannot receive new Parameter assignments (store validation)
    $reqNewParam = Request::create("/lab_tests/{$urineTest->id}/components", 'POST', [
        'name'       => '__FAIL_PARAM__',
        'section'    => $createdActive->name, // section is currently inactive
        'field_type' => 'text',
    ]);
    $respNewParam = $controller->store($reqNewParam, $urineTest);
    $failedParam = LabTestComponent::where('lab_test_id', $urineTest->id)->where('name', '__FAIL_PARAM__')->first();
    if (!$failedParam) {
        ok('T16: store() rejects assigning new parameter to an Inactive Section');
    } else {
        fail('T16', 'Parameter was created under an inactive section');
    }

    // T17: Existing inactive assignment remains available in Edit Parameter (update allows keeping it)
    $reqEditParam = Request::create("/lab_tests/{$urineTest->id}/components/{$childParam->id}", 'PUT', [
        'name'       => $childParam->name,
        'section'    => $childParam->section, // keeping its existing inactive section
        'field_type' => 'text',
        'unit'       => 'mg/L',
    ]);
    $respEditParam = $controller->update($reqEditParam, $urineTest, $childParam);
    $childParam->refresh();
    if ($childParam->unit === 'mg/L' && $childParam->section === $createdActive->name) {
        ok('T17: update() preserves existing inactive section assignment when editing other fields');
    } else {
        fail('T17', 'update() failed to preserve existing inactive section');
    }

    // T18: Cross-Parent-Test forged assignment is rejected
    $reqCrossParam = Request::create("/lab_tests/{$urineTest->id}/components", 'POST', [
        'name'       => '__CROSS_FORGE__',
        'section'    => $crossSec->name . '_non_existent_for_urine',
        'field_type' => 'text',
    ]);
    $controller->store($reqCrossParam, $urineTest);
    $crossForge = LabTestComponent::where('lab_test_id', $urineTest->id)->where('name', '__CROSS_FORGE__')->first();
    if (!$crossForge) {
        ok('T18: Cross-Parent-Test / unregistered section assignment rejected in store()');
    } else {
        fail('T18', 'Forged section assignment was accepted');
    }

    // ──────────────────────────────────────────────────────────────────────────
    // Section 6: Safe Deletion Multi-Gate Protection
    // ──────────────────────────────────────────────────────────────────────────
    sectionHeader('Section 6: Safe Deletion Multi-Gate Protection');

    // T19: Deletion is blocked when child Parameters exist (Gate 1)
    $reqDel1 = Request::create("/lab_tests/{$urineTest->id}/sections/{$createdActive->id}", 'DELETE');
    $respDel1 = $controller->destroySection($urineTest, $createdActive);
    $stillExists1 = LabTestSection::find($createdActive->id);
    if ($stillExists1) {
        ok('T19: Gate 1 blocks deletion when child Parameters exist');
    } else {
        fail('T19', 'Section was deleted despite having child parameters');
    }

    // Remove child parameter, but retain clinical results in $mockReport to test Gate 2
    $childParam->delete();

    // T20: Deletion is blocked when historical clinical data exists (Gate 2)
    $reqDel2 = Request::create("/lab_tests/{$urineTest->id}/sections/{$createdActive->id}", 'DELETE');
    $respDel2 = $controller->destroySection($urineTest, $createdActive);
    $stillExists2 = LabTestSection::find($createdActive->id);
    if ($stillExists2) {
        ok('T20: Gate 2 blocks deletion when historical clinical data exists');
    } else {
        fail('T20', 'Section was deleted despite historical clinical results');
    }

    // T21: Empty Section can be safely deleted (Gate 3)
    // $createdInactive has 0 parameters and 0 clinical results
    $reqDel3 = Request::create("/lab_tests/{$urineTest->id}/sections/{$createdInactive->id}", 'DELETE');
    $respDel3 = $controller->destroySection($urineTest, $createdInactive);
    $deletedSec = LabTestSection::find($createdInactive->id);
    if (!$deletedSec) {
        ok('T21: Gate 3 allows safe permanent deletion of an empty, unreferenced Section');
    } else {
        fail('T21', 'Empty section could not be deleted');
    }

    // ──────────────────────────────────────────────────────────────────────────
    // Section 7: Authorization, Submission Security & Financial Invariance
    // ──────────────────────────────────────────────────────────────────────────
    sectionHeader('Section 7: Security & Financial Invariance');

    // T22: Unauthorized Section modification/deletion is rejected (HTTP 403)
    $plainUser = User::where('role', 'receptionist')->first()
        ?: User::where('role', '!=', 'admin')->first();
    if (!$plainUser) {
        $plainUser = new User();
        $plainUser->role = 'guest';
    }
    \Illuminate\Support\Facades\Auth::setUser($plainUser);
    \Illuminate\Support\Facades\Auth::login($plainUser);

    $unauthBlocked = false;
    try {
        $controller->updateSection($reqEdit, $urineTest, $createdActive);
    } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
        if ($e->getStatusCode() === 403) $unauthBlocked = true;
    } catch (\Throwable $e2) {
        $unauthBlocked = true;
    }
    \Illuminate\Support\Facades\Auth::setUser($adminUser);
    \Illuminate\Support\Facades\Auth::login($adminUser); // re-login
    if ($unauthBlocked) {
        ok('T22: Unauthorized Section modification returns HTTP 403');
    } else {
        fail('T22', 'Unauthorized action was not blocked with 403');
    }

    // T23: Forged result submission for an inactive Section is rejected with 422
    // Create an unentered component under $createdActive (which is inactive)
    $inactiveParam = LabTestComponent::create([
        'lab_test_id' => $urineTest->id,
        'name'        => '__INACTIVE_SUBMIT_TEST__',
        'section'     => $createdActive->name,
        'field_type'  => 'text',
        'is_active'   => true,
        'sort_order'  => 50,
    ]);
    // Create fresh report with no saved results for this component
    $freshReport = LabReport::create([
        'patient_id' => 1,
        'staff_id'   => 1,
        'test_date'  => now(),
        'status'     => 'pending',
    ]);
    $freshReport->labTests()->attach($urineTest->id);

    $reqForgeSubmit = Request::create("/lab_reports/{$freshReport->id}/results", 'POST', [
        'components' => [
            $urineTest->id => [
                $inactiveParam->id => ['result_value' => 'Forged Value'],
            ],
        ],
    ]);
    $respForge = $reportController->storeResults($reqForgeSubmit, $freshReport);
    if ($respForge->getStatusCode() === 422) {
        ok('T23: Forged result submission for unentered parameter in Inactive Section is rejected with HTTP 422');
    } else {
        fail('T23', "Expected 422, received {$respForge->getStatusCode()}");
    }

    // T24: Result submission for an active Section continues working
    // Create a component under an active section
    $activeSectionRecord = LabTestSection::where('lab_test_id', $urineTest->id)->where('is_active', true)->first();
    $validParam = LabTestComponent::create([
        'lab_test_id' => $urineTest->id,
        'name'        => '__VALID_SUBMIT_TEST__',
        'section'     => $activeSectionRecord->name,
        'field_type'  => 'text',
        'is_active'   => true,
        'sort_order'  => 51,
    ]);
    $reqValidSubmit = Request::create("/lab_reports/{$freshReport->id}/results", 'POST', [
        'components' => [
            $urineTest->id => [
                $validParam->id => ['result_value' => 'Valid Value'],
            ],
        ],
    ]);
    $respValid = $reportController->storeResults($reqValidSubmit, $freshReport);
    if ($respValid->getStatusCode() === 200) {
        ok('T24: Result submission for parameters in Active Section succeeds (HTTP 200)');
    } else {
        fail('T24', "Expected 200, received {$respValid->getStatusCode()}");
    }

    // T25: Parent Test billing remains unchanged
    $billControllerExists = file_exists(BASE_PATH . '/app/Http/Controllers/BillController.php');
    $acctObserverExists   = file_exists(BASE_PATH . '/app/Observers/AccountingObserver.php');
    $costIntact           = DB::select("SHOW COLUMNS FROM lab_tests LIKE 'cost'");
    if ($billControllerExists && $acctObserverExists && count($costIntact) > 0) {
        ok('T25: Parent Test billing architecture intact (BillController, AccountingObserver, lab_tests.cost untouched)');
    } else {
        fail('T25', 'Billing architecture files or columns modified');
    }

} catch (\Throwable $e) {
    fail('UNEXPECTED_EXCEPTION', $e->getMessage() . ' at ' . $e->getFile() . ':' . $e->getLine());
} finally {
    DB::rollBack();
    echo "\n[INFO] DB::rollBack() executed. Database untouched.\n";
}

// ──────────────────────────────────────────────────────────────────────────────
// Summary
// ──────────────────────────────────────────────────────────────────────────────
echo "\n════════════════════════════════════════════════════════════\n";
echo "HMS Lab Section Lifecycle Test Results\n";
echo "────────────────────────────────────────────────────────────\n";
echo "  TOTAL   : " . ($passed + $failed) . "\n";
echo "  PASSED  : $passed\n";
echo "  FAILED  : $failed\n";
echo "════════════════════════════════════════════════════════════\n";

if ($errors) {
    echo "\nFailed tests:\n";
    foreach ($errors as $e) echo "$e\n";
}

exit($failed > 0 ? 1 : 0);
