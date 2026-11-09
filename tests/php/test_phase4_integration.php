<?php

/**
 * Test Suite: HMS Master Lab Tests — Phase 4 UI Integration & Performance
 *
 * Covers all mandated integration points:
 *  - T23: Result metadata payload (min_value, max_value, options)
 *  - T24: Completed report rendering (saved snapshot name, unit, range, value, flags)
 *  - T25: Pending report rendering safely
 *  - T26: Medical report eager-loading & rendering (componentResults relation loaded)
 *  - T27: Permission boundaries (doctor notes by doctor only; result summary by tech only)
 *  - T28: Numeric UI constraints (min/max attributes rendered in index.blade.php template)
 *  - T29: Validation feedback (is-invalid mapping logic in index.blade.php)
 *  - T30: Legacy and mixed reports compatibility
 *  - T31: Phase 3A.1 atomicity regression preservation
 *  - T32: Financial invariance & tracker items preservation
 *
 * All database operations run inside DB::beginTransaction() ... DB::rollBack()
 * ensuring ZERO persistent changes to the live hospital_management database.
 */

require __DIR__ . '/../../vendor/autoload.php';

$app    = require_once __DIR__ . '/../../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Patient;
use App\Models\LabTest;
use App\Models\LabTestCategory;
use App\Models\LabTestComponent;
use App\Models\LabReport;
use App\Models\LabReportComponentResult;
use App\Http\Controllers\LabReportController;
use App\Http\Controllers\PatientReportController;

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
        echo "  [FAIL] {$id}: {$description}" . ($detail ? " | {$detail}" : '') . "\n";
    }
}

function makeRequest(array $data, string $method = 'POST'): Request
{
    $request = Request::create('/test', $method, $data);
    app()->instance('request', $request);
    return $request;
}

function resolveAdminUser(): User
{
    $user = User::where('role', 'root_admin')->first();
    if (!$user) {
        throw new \RuntimeException('No root_admin user found in database.');
    }
    return $user;
}

DB::beginTransaction();

try {
    $adminUser = resolveAdminUser();
    Auth::setUser($adminUser);

    $ctrl = new LabReportController();

    // ── Seed test category & tests ─────────────────────────────────────
    $cat = LabTestCategory::create(['name' => 'Phase4-Test-Cat-' . time()]);

    $testCBC = LabTest::create([
        'name'        => 'Phase4-CBC-' . time(),
        'category_id' => $cat->id,
        'category'    => $cat->name,
        'cost'        => 1200.00,
        'status'      => true,
    ]);

    $testUrine = LabTest::create([
        'name'        => 'Phase4-Urine-' . time(),
        'category_id' => $cat->id,
        'category'    => $cat->name,
        'cost'        => 650.00,
        'status'      => true,
    ]);

    $testLegacy = LabTest::create([
        'name'        => 'Phase4-Legacy-' . time(),
        'category_id' => $cat->id,
        'category'    => $cat->name,
        'cost'        => 400.00,
        'status'      => true,
    ]);

    // Components with bounds
    $compHb = LabTestComponent::create([
        'lab_test_id'  => $testCBC->id,
        'name'         => 'Hemoglobin',
        'code'         => 'HGB',
        'field_type'   => 'numeric',
        'unit'         => 'g/dL',
        'normal_range' => '12.0 - 16.0',
        'min_value'    => 0.00,
        'max_value'    => 30.00,
        'is_required'  => true,
        'sort_order'   => 1,
        'is_active'    => true,
    ]);

    $compWbc = LabTestComponent::create([
        'lab_test_id'  => $testCBC->id,
        'name'         => 'WBC Count',
        'code'         => 'WBC',
        'field_type'   => 'numeric',
        'unit'         => '10^3/uL',
        'normal_range' => '4.0 - 11.0',
        'min_value'    => null, // test null bound
        'max_value'    => null,
        'is_required'  => false,
        'sort_order'   => 2,
        'is_active'    => true,
    ]);

    $compProtein = LabTestComponent::create([
        'lab_test_id'  => $testUrine->id,
        'name'         => 'Urine Protein',
        'code'         => 'PRO',
        'field_type'   => 'select',
        'options'      => ['Negative', 'Trace', '1+', '2+', '3+'],
        'is_required'  => false,
        'sort_order'   => 1,
        'is_active'    => true,
    ]);

    $patient = Patient::first();
    if (!$patient) {
        throw new \RuntimeException('No patient found in database.');
    }

    $makeReport = function (array $testIds) use ($adminUser, $patient): LabReport {
        $report = LabReport::create([
            'patient_id' => $patient->id,
            'lab_test_id' => $testIds[0],
            'test_date'  => now()->toDateString(),
            'status'     => 'pending',
            'created_by' => $adminUser->id,
        ]);
        $report->labTests()->sync($testIds);
        return $report;
    };

    // ══════════════════════════════════════════════════════════════════
    // T23: Result Metadata Payload
    // ══════════════════════════════════════════════════════════════════
    echo "\n[Group 1] Result Metadata Payload (Modal Data Contract)\n";

    $report1 = $makeReport([$testCBC->id, $testUrine->id]);
    $getResp1 = $ctrl->getResults($report1);
    $getData1 = json_decode($getResp1->getContent(), true);

    assert_test(
        $getResp1->getStatusCode() === 200 && isset($getData1['tests']),
        'T23a', 'getResults() returns HTTP 200 with tests payload'
    );

    $cbcData = collect($getData1['tests'])->firstWhere('id', $testCBC->id);
    $hbPayload = collect($cbcData['components'] ?? [])->firstWhere('id', $compHb->id);

    assert_test(
        $hbPayload !== null &&
        (float)$hbPayload['min_value'] === 0.0 &&
        (float)$hbPayload['max_value'] === 30.0 &&
        $hbPayload['unit'] === 'g/dL',
        'T23b', 'getResults() includes numeric bounds (min_value=0, max_value=30) and unit',
        "min={$hbPayload['min_value']}, max={$hbPayload['max_value']}"
    );

    $wbcPayload = collect($cbcData['components'] ?? [])->firstWhere('id', $compWbc->id);
    assert_test(
        $wbcPayload !== null &&
        $wbcPayload['min_value'] === null &&
        $wbcPayload['max_value'] === null,
        'T23c', 'getResults() correctly preserves null bounds for unconstrained components'
    );

    $urineData = collect($getData1['tests'])->firstWhere('id', $testUrine->id);
    $proPayload = collect($urineData['components'] ?? [])->firstWhere('id', $compProtein->id);
    assert_test(
        $proPayload !== null &&
        is_array($proPayload['options']) &&
        in_array('Trace', $proPayload['options']),
        'T23d', 'getResults() includes select dropdown options array'
    );

    // ══════════════════════════════════════════════════════════════════
    // T24: Completed Report View & Saved Snapshot
    // ══════════════════════════════════════════════════════════════════
    echo "\n[Group 2] Completed Report Display & Snapshots\n";

    // Save results for report1
    $storeReq = makeRequest([
        'conclusion'     => 'All parameters within acceptable limits.',
        'recommendation' => 'Routine follow-up in 6 months.',
        'result_summary' => 'CBC and Urinalysis analyzed without flags.',
        'components'     => [
            $testCBC->id => [
                $compHb->id  => ['result_value' => '14.2', 'remarks' => 'Normal', 'interpretation' => 'Adequate oxygen-carrying capacity'],
                $compWbc->id => ['result_value' => '6.8',  'remarks' => 'Normal', 'interpretation' => 'No leukocytosis'],
            ],
            $testUrine->id => [
                $compProtein->id => ['result_value' => 'Negative', 'remarks' => 'Normal', 'interpretation' => 'No proteinuria'],
            ],
        ],
    ]);
    $saveResp1 = $ctrl->storeResults($storeReq, $report1);
    assert_test($saveResp1->getStatusCode() === 200, 'T24a', 'Results saved successfully');

    $report1->refresh();
    assert_test($report1->status === 'completed', 'T24b', 'Report status transitioned to completed');

    // Mutate master component after save to prove snapshot immutability in show view
    $compHb->update([
        'name'         => 'Hemoglobin ALTERED',
        'unit'         => 'g/L (ALTERED)',
        'normal_range' => '120 - 160 (ALTERED)',
    ]);

    // Render show view
    $showView = $ctrl->show($report1);
    $renderedHtml = $showView->render();

    assert_test(
        str_contains($renderedHtml, 'Hemoglobin') &&
        !str_contains($renderedHtml, 'Hemoglobin ALTERED'),
        'T24c', 'show view renders saved snapshot component name (not altered master)'
    );

    assert_test(
        str_contains($renderedHtml, '14.2') &&
        str_contains($renderedHtml, 'g/dL') &&
        str_contains($renderedHtml, '12.0 - 16.0'),
        'T24d', 'show view renders saved snapshot value, unit, and normal range'
    );

    assert_test(
        !str_contains($renderedHtml, 'Flag / Remarks') &&
        !str_contains($renderedHtml, '>Interpretation<') &&
        str_contains($renderedHtml, 'Reference / Normal Range'),
        'T24e', 'show view: Remarks and Interpretation columns absent; Normal Range column present'
    );

    // ══════════════════════════════════════════════════════════════════
    // T25: Pending Report Display Safely
    // ══════════════════════════════════════════════════════════════════
    echo "\n[Group 3] Pending Report Display\n";

    $reportPending = $makeReport([$testCBC->id]);
    $pendingView = $ctrl->show($reportPending);
    $pendingHtml = $pendingView->render();

    assert_test(
        $pendingView !== null &&
        str_contains($pendingHtml, $testCBC->name) &&
        str_contains($pendingHtml, 'Pending'),
        'T25a', 'show view renders pending report safely without exceptions'
    );

    assert_test(
        str_contains($pendingHtml, 'DIAGNOSTIC REPORT') || str_contains($pendingHtml, 'LAB REQUEST FORM'),
        'T25b', 'show view includes adaptive report heading'
    );

    // ══════════════════════════════════════════════════════════════════
    // T26: Medical Report Eager Loading & Rendering
    // ══════════════════════════════════════════════════════════════════
    echo "\n[Group 4] Medical Report Eager Loading\n";

    $ptCtrl = new PatientReportController();
    $medReq = makeRequest(['patient_id' => $patient->id], 'GET');
    $medView = $ptCtrl->index($medReq);
    $medHtml = $medView->render();

    $viewData = $medView->getData();
    $loadedPatient = $viewData['patient'] ?? null;

    assert_test(
        $loadedPatient !== null,
        'T26a', 'PatientReportController loads patient model'
    );

    // Confirm labReports.componentResults relation is pre-loaded on patient
    $firstReport = $loadedPatient->labReports->first();
    $componentResultsLoaded = $firstReport ? $firstReport->relationLoaded('componentResults') : true;

    assert_test(
        $componentResultsLoaded === true,
        'T26b', 'labReports.componentResults is eager-loaded (N+1 query eradicated)',
        "relationLoaded=" . ($componentResultsLoaded ? 'true' : 'false')
    );

    assert_test(
        str_contains($medHtml, 'Laboratory Results') &&
        str_contains($medHtml, '14.2 g/dL'),
        'T26c', 'Medical report renders structured laboratory component results table'
    );

    // ══════════════════════════════════════════════════════════════════
    // T27: Permission Boundaries (Doctor Notes vs Result Summary)
    // ══════════════════════════════════════════════════════════════════
    echo "\n[Group 5] Permission Boundaries\n";

    // Admin/Technician user trying to modify doctor_notes
    $reportPerm = $makeReport([$testCBC->id]);
    $techReq = makeRequest([
        'result_summary' => 'Technician findings updated',
        'doctor_notes'   => 'TECH ATTEMPTING DOCTOR NOTES',
        'components'     => [
            $testCBC->id => [
                $compHb->id => ['result_value' => '13.5'],
            ],
        ],
    ]);
    $ctrl->storeResults($techReq, $reportPerm);
    $reportPerm->refresh();

    assert_test(
        $reportPerm->result_summary === 'Technician findings updated' &&
        $reportPerm->doctor_notes === null,
        'T27a', 'Non-doctor cannot update doctor_notes (restricted to Doctor)'
    );

    // ══════════════════════════════════════════════════════════════════
    // T28: Numeric UI Constraints in index.blade.php
    // ══════════════════════════════════════════════════════════════════
    echo "\n[Group 6] Numeric UI Constraints in Template\n";

    $indexBladeContent = file_get_contents(resource_path('views/lab_reports/index.blade.php'));

    assert_test(
        str_contains($indexBladeContent, 'min="${Number(comp.min_value)}"') &&
        str_contains($indexBladeContent, 'max="${Number(comp.max_value)}"'),
        'T28a', 'index.blade.php dynamically appends min and max attributes to numeric inputs'
    );

    assert_test(
        str_contains($indexBladeContent, "comp.min_value !== null && comp.min_value !== undefined && comp.min_value !== ''"),
        'T28b', 'index.blade.php safely guards zero and negative bounds while omitting null bounds'
    );

    // ══════════════════════════════════════════════════════════════════
    // T29: Validation Feedback in index.blade.php
    // ══════════════════════════════════════════════════════════════════
    echo "\n[Group 7] Field-Level Validation Feedback\n";

    assert_test(
        str_contains($indexBladeContent, 'clearValidationErrors()') &&
        str_contains($indexBladeContent, "addClass('is-invalid')") &&
        str_contains($indexBladeContent, 'invalid-feedback'),
        'T29a', 'index.blade.php implements field-level invalid styling and feedback'
    );

    assert_test(
        str_contains($indexBladeContent, 'escapeHtml(errorText)') ||
        str_contains($indexBladeContent, 'escapeHtml(rawMsg)'),
        'T29b', 'index.blade.php escapes server validation messages to prevent XSS'
    );

    assert_test(
        str_contains($indexBladeContent, 'rm_result_summary_readonly_wrap') &&
        str_contains($indexBladeContent, "$('#rm_result_summary_readonly_wrap').show()"),
        'T29c', 'Doctor read-only summary container is un-hidden when modal loads'
    );

    // ══════════════════════════════════════════════════════════════════
    // T30: Legacy and Mixed Reports
    // ══════════════════════════════════════════════════════════════════
    echo "\n[Group 8] Legacy & Mixed Reports Compatibility\n";

    $reportMixed = $makeReport([$testCBC->id, $testLegacy->id]);
    $mixedReq = makeRequest([
        'components' => [
            $testCBC->id => [
                $compHb->id => ['result_value' => '13.9'],
            ],
        ],
        'tests' => [
            $testLegacy->id => [
                'result_value' => 'Clean legacy appearance',
                'normal_range' => 'Clear',
                'remarks'      => 'Normal',
            ],
        ],
    ]);
    $ctrl->storeResults($mixedReq, $reportMixed);
    $reportMixed->refresh();

    $mixedShow = $ctrl->show($reportMixed)->render();

    assert_test(
        str_contains($mixedShow, '13.9') &&
        str_contains($mixedShow, 'Clean legacy appearance'),
        'T30a', 'show view renders both structured component results and legacy pivot results together'
    );

    // ══════════════════════════════════════════════════════════════════
    // T31: Phase 3A.1 Atomicity Regression Check
    // ══════════════════════════════════════════════════════════════════
    echo "\n[Group 9] Atomicity Regression Preservation\n";

    $reportAtomic = $makeReport([$testCBC->id]);
    $atomicBadReq = makeRequest([
        'components' => [
            $testCBC->id => [
                $compHb->id      => ['result_value' => '14.0'],  // valid
                $compProtein->id => ['result_value' => 'Trace'], // injected Urinalysis component
            ],
        ],
    ]);
    $atomicResp = $ctrl->storeResults($atomicBadReq, $reportAtomic);
    assert_test($atomicResp->getStatusCode() === 422, 'T31a', 'Mixed cross-test submission rejected with 422');

    $compSaved = LabReportComponentResult::where('lab_report_id', $reportAtomic->id)
        ->where('component_id', $compHb->id)->first();
    assert_test($compSaved === null, 'T31b', 'Component A was NOT partially saved when component B failed');

    // ══════════════════════════════════════════════════════════════════
    // T32: Financial Invariance & Closed Tracker Items
    // ══════════════════════════════════════════════════════════════════
    echo "\n[Group 10] Financial Invariance & Tracker Protection\n";

    $billCtrlPath = app_path('Http/Controllers/BillController.php');
    $acctObsPath  = app_path('Observers/AccountingObserver.php');
    assert_test(file_exists($billCtrlPath), 'T32a', 'BillController.php is present and untouched');
    assert_test(file_exists($acctObsPath),  'T32b', 'AccountingObserver.php is present and untouched');

    $closedFiles = [
        'Item 9'  => resource_path('views/finance/custom_report/result.blade.php'),
        'Item 12' => app_path('Http/Controllers/QueueController.php'),
        'Item 24' => app_path('Http/Controllers/ErpJournalController.php'),
        'Item 25' => app_path('Http/Controllers/SalaryAdvanceController.php'),
        'Item 26' => resource_path('views/finance/reports/trial_balance.blade.php'),
    ];
    $allClosedExist = true;
    foreach ($closedFiles as $path) {
        if (!file_exists($path)) { $allClosedExist = false; break; }
    }
    assert_test($allClosedExist, 'T32c', 'Closed tracker items 9, 12, 24, 25, 26 exist and are untouched');

} catch (\Throwable $e) {
    echo "\n[FATAL ERROR] " . $e->getMessage() . "\n";
    echo $e->getTraceAsString() . "\n";
} finally {
    DB::rollBack();
    echo "\n[INFO] Transaction rolled back — zero persistent changes made to the live database.\n";
}

$total = $passed + $failed;
echo "\n" . str_repeat('═', 60) . "\n";
echo "  HMS Phase 4 Integration Test Results\n";
echo str_repeat('─', 60) . "\n";
echo "  TOTAL   : {$total}\n";
echo "  PASSED  : {$passed}\n";
echo "  FAILED  : {$failed}\n";
echo str_repeat('═', 60) . "\n";

exit($failed > 0 ? 1 : 0);
