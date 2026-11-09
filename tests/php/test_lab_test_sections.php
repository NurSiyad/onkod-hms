<?php

/**
 * Test Suite: HMS Master Lab Tests — Option B-1 Implementation
 * Three-Level Hierarchy: Parent Test → Sub-Test Sections → Individual Parameters
 *
 * All operations execute within DB::beginTransaction() ... DB::rollBack()
 * guaranteeing ZERO persistent changes to the database.
 */

require __DIR__ . '/../../vendor/autoload.php';

$app    = require_once __DIR__ . '/../../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Patient;
use App\Models\Staff;
use App\Models\LabTest;
use App\Models\LabTestCategory;
use App\Models\LabTestComponent;
use App\Models\LabReport;
use App\Models\LabReportComponentResult;
use App\Models\Bill;
use App\Http\Controllers\LabReportController;
use App\Http\Controllers\LabTestComponentController;
use App\Http\Controllers\BillController;
use App\Observers\AccountingObserver;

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
        echo "  [FAIL] {$id}: {$description}\n";
        if ($detail) {
            echo "         Detail: {$detail}\n";
        }
    }
}

echo "\n=== HMS Master Lab Tests — Option B-1 Three-Level Hierarchy Test Suite ===\n\n";

DB::beginTransaction();

try {
    // -------------------------------------------------------------------------
    // Setup Admin and Doctor users
    // -------------------------------------------------------------------------
    $adminUser = User::where('role', 'root_admin')->first()
        ?: User::where('role', 'admin')->first()
        ?: User::first();
    Auth::setUser($adminUser);
    Auth::login($adminUser);

    $patient = Patient::first();
    if (!$patient) {
        $patient = Patient::create([
            'patient_id' => 'P-TEST-001',
            'first_name' => 'John',
            'last_name'  => 'Doe',
            'gender'     => 'male',
            'dob'        => '1990-01-01',
            'phone'      => '555-0100',
        ]);
    }

    $staff = Staff::first();

    // -------------------------------------------------------------------------
    // T01: Migration schema verification
    // -------------------------------------------------------------------------
    $hasLtcSection = Schema::hasColumn('lab_test_components', 'section');
    $hasLrcrSection = Schema::hasColumn('lab_report_component_results', 'section');
    assert_test($hasLtcSection && $hasLrcrSection, 'T01', 'Migration adds nullable section columns to lab_test_components and lab_report_component_results');

    // -------------------------------------------------------------------------
    // T02 & T03 & T04: Create Parent Test with 3 Sections and varied Parameters
    // -------------------------------------------------------------------------
    $parentTest = LabTest::create([
        'name'        => 'URINE ANALYSIS (TEST)',
        'cost'        => 35.00,
        'description' => 'Comprehensive Urinalysis panel with 3 sections',
        'status'      => true,
    ]);

    // Section 1: Physical Examination (sort order base 10)
    $pColor = $parentTest->components()->create([
        'section'      => 'Physical Examination',
        'name'         => 'Color',
        'code'         => 'COL',
        'field_type'   => 'select',
        'options'      => ['Pale Yellow', 'Yellow', 'Amber', 'Red'],
        'normal_range' => 'Yellow / Pale Yellow',
        'is_required'  => true,
        'sort_order'   => 10,
        'is_active'    => true,
    ]);

    $pApp = $parentTest->components()->create([
        'section'      => 'Physical Examination',
        'name'         => 'Appearance',
        'code'         => 'APP',
        'field_type'   => 'text',
        'normal_range' => 'Clear',
        'is_required'  => false,
        'sort_order'   => 20,
        'is_active'    => true,
    ]);

    $pSG = $parentTest->components()->create([
        'section'      => 'Physical Examination',
        'name'         => 'Specific Gravity',
        'code'         => 'SG',
        'field_type'   => 'numeric',
        'min_value'    => 1.000,
        'max_value'    => 1.050,
        'normal_range' => '1.005 - 1.030',
        'is_required'  => true,
        'sort_order'   => 30,
        'is_active'    => true,
    ]);

    // Section 2: Chemical Examination (sort order base 40)
    $pProt = $parentTest->components()->create([
        'section'      => 'Chemical Examination',
        'name'         => 'Protein',
        'code'         => 'PRO',
        'field_type'   => 'boolean_pos_neg',
        'options'      => ['Negative', 'Trace', 'Positive', '1+', '2+'],
        'normal_range' => 'Negative',
        'is_required'  => true,
        'sort_order'   => 40,
        'is_active'    => true,
    ]);

    $pGlu = $parentTest->components()->create([
        'section'      => 'Chemical Examination',
        'name'         => 'Glucose',
        'code'         => 'GLU',
        'field_type'   => 'boolean_pos_neg',
        'options'      => ['Negative', 'Trace', 'Positive'],
        'normal_range' => 'Negative',
        'is_required'  => true,
        'sort_order'   => 50,
        'is_active'    => true,
    ]);

    $pPH = $parentTest->components()->create([
        'section'      => 'Chemical Examination',
        'name'         => 'pH',
        'code'         => 'PH',
        'field_type'   => 'numeric',
        'min_value'    => 4.0,
        'max_value'    => 9.0,
        'normal_range' => '5.0 - 8.0',
        'is_required'  => false,
        'sort_order'   => 60,
        'is_active'    => true,
    ]);

    // Section 3: Microscopic Examination (sort order base 70)
    $pRBC = $parentTest->components()->create([
        'section'      => 'Microscopic Examination',
        'name'         => 'RBC',
        'code'         => 'RBC_U',
        'field_type'   => 'text',
        'unit'         => '/HPF',
        'normal_range' => '0 - 2 /HPF',
        'is_required'  => false,
        'sort_order'   => 70,
        'is_active'    => true,
    ]);

    $pWBC = $parentTest->components()->create([
        'section'      => 'Microscopic Examination',
        'name'         => 'WBC',
        'code'         => 'WBC_U',
        'field_type'   => 'text',
        'unit'         => '/HPF',
        'normal_range' => '0 - 5 /HPF',
        'is_required'  => false,
        'sort_order'   => 80,
        'is_active'    => true,
    ]);

    $pCasts = $parentTest->components()->create([
        'section'      => 'Microscopic Examination',
        'name'         => 'Casts',
        'code'         => 'CAST',
        'field_type'   => 'textarea',
        'normal_range' => 'None seen',
        'is_required'  => false,
        'sort_order'   => 90,
        'is_active'    => true,
    ]);

    $distinctSections = $parentTest->components()->distinct()->pluck('section')->toArray();
    assert_test(count($distinctSections) === 3 && in_array('Physical Examination', $distinctSections) && in_array('Chemical Examination', $distinctSections) && in_array('Microscopic Examination', $distinctSections),
        'T02', 'Parent Test supports multiple distinct sections');

    $compCount = $parentTest->components()->count();
    assert_test($compCount === 9, 'T03', 'Each Section supports multiple Parameters (total 9 parameters created across 3 sections)');

    $fieldTypes = $parentTest->components()->pluck('field_type')->unique()->toArray();
    assert_test(in_array('select', $fieldTypes) && in_array('text', $fieldTypes) && in_array('numeric', $fieldTypes) && in_array('boolean_pos_neg', $fieldTypes) && in_array('textarea', $fieldTypes),
        'T04', 'Different Parameter field types (select, text, numeric, boolean_pos_neg, textarea) work within Sections');

    // -------------------------------------------------------------------------
    // T05: Ordering Parent Test creates only existing Parent Test pivot record
    // -------------------------------------------------------------------------
    $labReport = LabReport::create([
        'patient_id'  => $patient->id,
        'staff_id'    => $staff?->id,
        'lab_test_id' => $parentTest->id,
        'test_date'   => date('Y-m-d'),
        'status'      => 'pending',
        'created_by'  => $adminUser->id,
    ]);
    $labReport->labTests()->sync([$parentTest->id]);

    $pivotRows = DB::table('lab_report_test')->where('lab_report_id', $labReport->id)->get();
    assert_test($pivotRows->count() === 1 && (int)$pivotRows->first()->lab_test_id === (int)$parentTest->id,
        'T05', 'Parent Test ordering creates exactly 1 Parent Test pivot record in lab_report_test');

    // -------------------------------------------------------------------------
    // T06 & T07: Result loading includes all active parameters grouped by section
    // -------------------------------------------------------------------------
    $controller = app(LabReportController::class);
    $resJson = $controller->getResults($labReport);
    $resData = json_decode($resJson->getContent(), true);

    $testData = $resData['tests'][0] ?? [];
    $loadedComps = $testData['components'] ?? [];

    assert_test(count($loadedComps) === 9, 'T06', 'Result loading includes all active Parameters across all Sections (9/9)');

    // Verify ordering and grouping
    $sectionsInOrder = [];
    foreach ($loadedComps as $c) {
        $sec = $c['section'];
        if (!in_array($sec, $sectionsInOrder)) {
            $sectionsInOrder[] = $sec;
        }
    }
    $expectedOrder = ['Physical Examination', 'Chemical Examination', 'Microscopic Examination'];
    assert_test($sectionsInOrder === $expectedOrder,
        'T07', 'Result loading preserves deterministic Section grouping and ordering (Physical -> Chemical -> Microscopic)');

    // -------------------------------------------------------------------------
    // T08 & T09: Inactive parameters and empty sections
    // -------------------------------------------------------------------------
    // Deactivate WBC
    $pWBC->update(['is_active' => false]);
    $resJson2 = $controller->getResults($labReport);
    $loadedComps2 = json_decode($resJson2->getContent(), true)['tests'][0]['components'];
    $wbcLoaded = collect($loadedComps2)->firstWhere('name', 'WBC');
    assert_test($wbcLoaded === null && count($loadedComps2) === 8, 'T08', 'Inactive Parameters are excluded from result loading when no saved result exists');

    // Deactivate RBC and Casts too, making Microscopic Examination completely inactive
    $pRBC->update(['is_active' => false]);
    $pCasts->update(['is_active' => false]);
    $resJson3 = $controller->getResults($labReport);
    $loadedComps3 = json_decode($resJson3->getContent(), true)['tests'][0]['components'];
    $secs3 = collect($loadedComps3)->pluck('section')->unique()->toArray();
    assert_test(!in_array('Microscopic Examination', $secs3) && count($loadedComps3) === 6, 'T09', 'Empty Sections (all parameters inactive) are completely omitted from result payload');

    // Reactivate for subsequent tests
    $pWBC->update(['is_active' => true]);
    $pRBC->update(['is_active' => true]);
    $pCasts->update(['is_active' => true]);

    // -------------------------------------------------------------------------
    // T10 & T11: Independent result entry and section snapshots
    // -------------------------------------------------------------------------
    $submitPayload = [
        'components' => [
            $parentTest->id => [
                $pColor->id => ['result_value' => 'Yellow', 'normal_range' => 'Yellow / Pale Yellow'],
                $pApp->id   => ['result_value' => 'Clear', 'normal_range' => 'Clear'],
                $pSG->id    => ['result_value' => '1.015', 'normal_range' => '1.005 - 1.030'],
                $pProt->id  => ['result_value' => 'Negative', 'normal_range' => 'Negative'],
                $pGlu->id   => ['result_value' => 'Negative', 'normal_range' => 'Negative'],
                $pPH->id    => ['result_value' => '6.5', 'normal_range' => '5.0 - 8.0'],
                $pRBC->id   => ['result_value' => '0 - 1 /HPF', 'normal_range' => '0 - 2 /HPF'],
                $pWBC->id   => ['result_value' => '1 - 2 /HPF', 'normal_range' => '0 - 5 /HPF'],
                $pCasts->id => ['result_value' => 'None seen', 'normal_range' => 'None seen'],
            ]
        ],
        'conclusion' => 'Urinalysis findings are within normal clinical limits.',
    ];

    $storeReq = Request::create("/lab_reports/{$labReport->id}/results", 'POST', $submitPayload);
    $storeRes = $controller->storeResults($storeReq, $labReport);
    $storeData = json_decode($storeRes->getContent(), true);
    if (!($storeData['success'] ?? false)) {
        echo "STORE ERROR: " . json_encode($storeData) . "\n";
    }

    $savedResults = LabReportComponentResult::where('lab_report_id', $labReport->id)->get();
    assert_test($storeData['success'] === true && $savedResults->count() === 9,
        'T10', 'Each Parameter saves an independent clinical result in lab_report_component_results (9/9 rows)');

    $snapshotSections = $savedResults->pluck('section')->unique()->toArray();
    $allHaveSection = $savedResults->every(fn($r) => !empty($r->section));
    assert_test($allHaveSection && count($snapshotSections) === 3,
        'T11', 'Section names are captured and frozen in lab_report_component_results.section snapshot column');

    // -------------------------------------------------------------------------
    // T12: Historical Section snapshots survive master Section renaming
    // -------------------------------------------------------------------------
    // Rename master section from 'Physical Examination' to 'Macroscopic & Physical Tests'
    $pColor->update(['section' => 'Macroscopic & Physical Tests']);
    $pApp->update(['section' => 'Macroscopic & Physical Tests']);
    $pSG->update(['section' => 'Macroscopic & Physical Tests']);

    // Re-check saved snapshot in lab_report_component_results for completed report
    $labReport->refresh();
    $colorSnapshot = LabReportComponentResult::where('lab_report_id', $labReport->id)
        ->where('component_id', $pColor->id)
        ->first();
    assert_test($colorSnapshot && $colorSnapshot->section === 'Physical Examination',
        'T12', 'Historical Section snapshots survive master Section renaming (snapshot retained "Physical Examination")');

    // Re-save completed report and confirm snapshot still retains original section
    $reStoreReq = Request::create("/lab_reports/{$labReport->id}/results", 'POST', $submitPayload);
    $controller->storeResults($reStoreReq, $labReport);
    $colorSnapshotAfterReSave = LabReportComponentResult::where('lab_report_id', $labReport->id)
        ->where('component_id', $pColor->id)
        ->first();
    assert_test($colorSnapshotAfterReSave->section === 'Physical Examination',
        'T12b', 'Re-saving an already completed report does not overwrite frozen section snapshot with master name');

    // Revert master section for consistency
    $pColor->update(['section' => 'Physical Examination']);
    $pApp->update(['section' => 'Physical Examination']);
    $pSG->update(['section' => 'Physical Examination']);

    // -------------------------------------------------------------------------
    // T13: NULL-section tests (e.g. CBC) retain legacy flat display
    // -------------------------------------------------------------------------
    $cbcTest = LabTest::create([
        'name'   => 'CBC (FLAT TEST)',
        'cost'   => 20.00,
        'status' => true,
    ]);
    $cbcHgb = $cbcTest->components()->create([
        'section'      => null, // Unsectioned flat test
        'name'         => 'Hemoglobin',
        'field_type'   => 'numeric',
        'unit'         => 'g/dL',
        'normal_range' => '13.0 - 17.0',
        'sort_order'   => 1,
        'is_active'    => true,
    ]);
    $cbcWbc = $cbcTest->components()->create([
        'section'      => null, // Unsectioned flat test
        'name'         => 'WBC Count',
        'field_type'   => 'numeric',
        'unit'         => '10^3/mcL',
        'normal_range' => '4.0 - 11.0',
        'sort_order'   => 2,
        'is_active'    => true,
    ]);

    $cbcReport = LabReport::create([
        'patient_id'  => $patient->id,
        'lab_test_id' => $cbcTest->id,
        'test_date'   => date('Y-m-d'),
        'status'      => 'pending',
        'created_by'  => $adminUser->id,
    ]);
    $cbcReport->labTests()->sync([$cbcTest->id]);

    $cbcResultsJson = $controller->getResults($cbcReport);
    $cbcComps = json_decode($cbcResultsJson->getContent(), true)['tests'][0]['components'];
    $allCbcNullSection = collect($cbcComps)->every(fn($c) => $c['section'] === null);
    assert_test(count($cbcComps) === 2 && $allCbcNullSection,
        'T13', 'NULL-section tests (e.g. CBC) retain flat display structure with section=null');

    // -------------------------------------------------------------------------
    // T14: Tests with no components retain legacy behavior
    // -------------------------------------------------------------------------
    $legacyTest = LabTest::create([
        'name'   => 'LEGACY WIDAL TEST',
        'cost'   => 15.00,
        'status' => true,
    ]);
    $legacyReport = LabReport::create([
        'patient_id'  => $patient->id,
        'lab_test_id' => $legacyTest->id,
        'test_date'   => date('Y-m-d'),
        'status'      => 'pending',
        'created_by'  => $adminUser->id,
    ]);
    $legacyReport->labTests()->sync([$legacyTest->id]);

    $legacyResJson = $controller->getResults($legacyReport);
    $legacyData = json_decode($legacyResJson->getContent(), true)['tests'][0];
    assert_test($legacyData['has_components'] === false && empty($legacyData['components']),
        'T14', 'Tests with no components retain legacy behavior (has_components=false, components=[])');

    // -------------------------------------------------------------------------
    // T15, T16, T17: Billing and Accounting Invariance
    // -------------------------------------------------------------------------
    $billController = app(BillController::class);
    $billReq = Request::create('/billing/appointment-services', 'GET', [
        'patient_id' => $patient->id,
    ]);
    $unbilledRes = $billController->getAppointmentServices($billReq);
    $unbilledData = json_decode($unbilledRes->getContent(), true);

    $services = $unbilledData['services'] ?? [];
    $urineServices = array_filter($services, function($s) use ($labReport) {
        return isset($s['lab_report_id']) && (int)$s['lab_report_id'] === (int)$labReport->id;
    });

    assert_test(count($urineServices) === 1,
        'T15', 'Billing creates exactly one billable service line for the ordered Parent Test');

    $firstService = reset($urineServices);
    assert_test((float)$firstService['cost'] === 35.00,
        'T16', 'Sections and Parameters create no additional charges (bill line cost equals Parent Test cost $35.00)');

    // Verify GL Account 404000 via AccountingObserver simulation
    $testBill = Bill::create([
        'bill_number'    => 'BIL-TEST-SEC',
        'patient_id'     => $patient->id,
        'bill_date'      => date('Y-m-d'),
        'amount'         => 35.00,
        'discount'       => 0.00,
        'tax'            => 0.00,
        'total'          => 35.00,
        'paid_amount'    => 35.00,
        'payment_status' => 'paid',
        'payment_method' => 'cash',
    ]);
    $labReport->update(['bill_id' => $testBill->id]);

    $obs = new AccountingObserver();
    $reflection = new \ReflectionClass(AccountingObserver::class);
    $method = $reflection->getMethod('resolveBillRevenueBreakdown');
    $method->setAccessible(true);
    $breakdown = $method->invoke($obs, $testBill, 35.00);

    $labAlloc = collect($breakdown)->firstWhere('code', '404000');
    assert_test($labAlloc && (float)$labAlloc['amount'] === 35.00,
        'T17', 'GL Account 404000 receives the correct Parent Test revenue ($35.00) with balanced revenue allocation');

    // -------------------------------------------------------------------------
    // T18: Unauthorized user cannot manage components
    // -------------------------------------------------------------------------
    $plainUser = User::where('role', 'receptionist')->first();
    if (!$plainUser) {
        $plainUser = User::where('role', '!=', 'admin')->first();
    }
    Auth::login($plainUser);

    $componentController = app(LabTestComponentController::class);
    $unauthStoreReq = Request::create("/lab_tests/{$parentTest->id}/components", 'POST', [
        'name'       => 'Hacker Parameter',
        'field_type' => 'text',
        'section'    => 'Hacked Section',
    ]);

    $caught403 = false;
    try {
        $componentController->store($unauthStoreReq, $parentTest);
    } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
        if ($e->getStatusCode() === 403) {
            $caught403 = true;
        }
    }
    assert_test($caught403, 'T18', 'Unauthorized user without lab_tests permissions cannot add components/sections (HTTP 403)');

    // Relogin admin
    Auth::setUser($adminUser);
    Auth::login($adminUser);

    // -------------------------------------------------------------------------
    // T19: Cross-test component injection rejected
    // -------------------------------------------------------------------------
    $crossTestComp = $cbcHgb; // Belongs to $cbcTest, not $parentTest
    $injectedPayload = [
        'components' => [
            $parentTest->id => [
                $crossTestComp->id => ['result_value' => '14.0'],
            ]
        ]
    ];
    $injectReq = Request::create("/lab_reports/{$labReport->id}/results", 'POST', $injectedPayload);
    $injectRes = $controller->storeResults($injectReq, $labReport);
    assert_test($injectRes->getStatusCode() === 422,
        'T19', 'Components cannot be attached to an unrelated Parent Test (Cross-test injection returns HTTP 422)');

    // -------------------------------------------------------------------------
    // T20: Field-type validation and required-field checks remain intact in sections
    // -------------------------------------------------------------------------
    // pColor is marked required. Submit empty string.
    $emptyReqPayload = [
        'components' => [
            $parentTest->id => [
                $pColor->id => ['result_value' => ''],
            ]
        ]
    ];
    $emptyReq = Request::create("/lab_reports/{$labReport->id}/results", 'POST', $emptyReqPayload);
    $emptyRes = $controller->storeResults($emptyReq, $labReport);
    $emptyData = json_decode($emptyRes->getContent(), true);
    assert_test($emptyRes->getStatusCode() === 422 && str_contains($emptyData['message'], 'Color'),
        'T20a', 'Required-field validation in sections rejects empty submission with HTTP 422');

    // pSG is numeric between 1.000 and 1.050. Submit text and out-of-bounds.
    $badNumPayload = [
        'components' => [
            $parentTest->id => [
                $pColor->id => ['result_value' => 'Yellow'],
                $pSG->id    => ['result_value' => 'not-a-number'],
            ]
        ]
    ];
    $badNumReq = Request::create("/lab_reports/{$labReport->id}/results", 'POST', $badNumPayload);
    $badNumRes = $controller->storeResults($badNumReq, $labReport);
    assert_test($badNumRes->getStatusCode() === 422,
        'T20b', 'Field-type validation within sections rejects non-numeric input for numeric parameter with HTTP 422');

    $outOfBoundsPayload = [
        'components' => [
            $parentTest->id => [
                $pColor->id => ['result_value' => 'Yellow'],
                $pSG->id    => ['result_value' => '1.099'], // Exceeds max 1.050
            ]
        ]
    ];
    $oobReq = Request::create("/lab_reports/{$labReport->id}/results", 'POST', $outOfBoundsPayload);
    $oobRes = $controller->storeResults($oobReq, $labReport);
    assert_test($oobRes->getStatusCode() === 422,
        'T20c', 'Numeric boundary validation within sections rejects out-of-bounds value with HTTP 422');

} catch (\Throwable $e) {
    echo "\n[ERROR] Exception encountered during test execution:\n";
    echo $e->getMessage() . "\n";
    echo $e->getTraceAsString() . "\n";
    $failed++;
} finally {
    DB::rollBack();
    echo "\n[INFO] DB::rollBack() executed. Database untouched.\n";
}

echo "\n======================================================\n";
echo "SUMMARY: Passed: {$passed} | Failed: {$failed} | Total: " . ($passed + $failed) . "\n";
echo "======================================================\n\n";

exit($failed > 0 ? 1 : 0);
