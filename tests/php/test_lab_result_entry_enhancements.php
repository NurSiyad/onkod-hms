<?php

/**
 * Test Suite: HMS Laboratory — Result Entry UI, Editable Normal Range & Full-Viewport Modal
 *
 * Verifies:
 * 1. Remarks and Interpretation columns & inputs removed from entry table.
 * 2. Omitted Remarks/Interpretation do NOT overwrite existing historical values with NULL.
 * 3. Normal Range is editable in component and legacy rows.
 * 4. Latest saved component range updates master component as default for future reports.
 * 5. Latest saved legacy range appears in future reports via latest pivot query.
 * 6. Historical snapshots are never overwritten when master default updates.
 * 7. Failed validation/persistence does NOT update master defaults (transaction atomicity).
 * 8. Modal has full-viewport layout and static backdrop protections.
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

echo "=== HMS Laboratory Result Entry Enhancements Verification ===\n\n";

// ─────────────────────────────────────────────
// Section 1: Template & Blade View Assertions
// ─────────────────────────────────────────────
echo "--- Section 1: Blade View Layout & Modal Assertions ---\n";

$bladePath = 'c:/xampp/htdocs/Hospital Management 2/hms-app/resources/views/lab_reports/index.blade.php';
$bladeContent = file_get_contents($bladePath);

// T01: Modal has data-bs-backdrop="static" and data-bs-keyboard="false"
$hasStaticBackdrop = str_contains($bladeContent, 'data-bs-backdrop="static"') && str_contains($bladeContent, 'data-bs-keyboard="false"');
assert_test($hasStaticBackdrop, 'T01', 'Modal has static backdrop and keyboard=false to prevent accidental close');

// T02: Modal has modal-fullscreen and modal-dialog-scrollable
$hasFullscreen = str_contains($bladeContent, 'modal-dialog modal-fullscreen modal-dialog-scrollable');
assert_test($hasFullscreen, 'T02', 'Modal dialog uses modal-fullscreen and modal-dialog-scrollable');

// T03: Table headers have Test Name, Result Value, Normal Range
$has3Headers = str_contains($bladeContent, '<th style="width:35%; min-width:200px;">Test Name</th>')
    && str_contains($bladeContent, '<th style="width:35%; min-width:180px;">Result Value</th>')
    && str_contains($bladeContent, '<th style="width:30%; min-width:160px;">Normal Range</th>');
assert_test($has3Headers, 'T03', 'Table thead defines exactly 3 columns: Test Name, Result Value, Normal Range');

// T04: Remarks and Interpretation headers removed from table
$noRemarksHeader = !preg_match('/<th[^>]*>Remarks<\/th>/i', $bladeContent);
$noInterpHeader  = !preg_match('/<th[^>]*>Interpretation<\/th>/i', $bladeContent);
assert_test($noRemarksHeader && $noInterpHeader, 'T04', 'Remarks and Interpretation table headers are absent');

// T05: Dynamic test header row has colspan="3"
$hasColspan3Header = str_contains($bladeContent, '<td colspan="3" class="fw-bold text-dark py-2">');
assert_test($hasColspan3Header, 'T05', 'Dynamic test grouping header row uses colspan="3"');

// T06: Dynamic empty row has colspan="3"
$hasColspan3Empty = str_contains($bladeContent, '<td colspan="3" class="text-center text-muted py-3">No tests found for this report.</td>');
assert_test($hasColspan3Empty, 'T06', 'Dynamic empty table row uses colspan="3"');

// T07: Dynamic component row renders editable normal_range input
$hasComponentRangeInput = str_contains($bladeContent, 'name="${baseName}[normal_range]"');
assert_test($hasComponentRangeInput, 'T07', 'Dynamic component row generates editable normal_range text input');

// T08: Dynamic component row does NOT generate remarksOptions or interpretation input
$noRemarksSelect = !str_contains($bladeContent, 'name="${baseName}[remarks]"');
$noInterpInput   = !str_contains($bladeContent, 'name="${baseName}[interpretation]"');
assert_test($noRemarksSelect && $noInterpInput, 'T08', 'Dynamic component row does not generate remarks select or interpretation input');

// T09: Legacy flat test row generates result_value and normal_range, but not remarks or interpretation
$hasLegacyRange = str_contains($bladeContent, 'name="tests[${test.id}][normal_range]"');
$noLegacyRemarks = !str_contains($bladeContent, 'name="tests[${test.id}][remarks]"');
$noLegacyInterp  = !str_contains($bladeContent, 'name="tests[${test.id}][interpretation]"');
assert_test($hasLegacyRange && $noLegacyRemarks && $noLegacyInterp, 'T09', 'Legacy test row generates normal_range input without remarks or interpretation inputs');

// T10: Separate sections preserved (Test Result / Summary, Conclusion, Doctor Notes)
$hasSummarySection    = str_contains($bladeContent, 'id="rm_result_summary"');
$hasConclusionSection = str_contains($bladeContent, 'id="rm_conclusion"');
$hasDoctorNotes       = str_contains($bladeContent, 'id="rm_doctor_notes"');
assert_test($hasSummarySection && $hasConclusionSection && $hasDoctorNotes, 'T10', 'Separate Summary, Conclusion, and Doctor Notes sections remain intact');

// ─────────────────────────────────────────────
// Section 2: Functional Controller & DB Tests
// ─────────────────────────────────────────────
echo "\n--- Section 2: Functional Logic & Database Transaction Tests ---\n";

DB::beginTransaction();

try {
// Resolve admin user
$adminUser = User::where('role', 'root_admin')->first() ?: User::where('role', 'admin')->first();
if (!$adminUser) {
    throw new \RuntimeException('No admin user found in database.');
}
Auth::setUser($adminUser);
Auth::login($adminUser);

    $patient = Patient::first();
    if (!$patient) {
        $patient = Patient::create([
            'first_name' => 'Test',
            'last_name'  => 'Patient',
            'gender'     => 'male',
            'dob'        => '1990-01-01',
        ]);
    }

    // Fixture: Category, LabTest with Component
    $category = LabTestCategory::firstOrCreate(['name' => 'Biochemistry']);
    $test = LabTest::create([
        'name'        => 'Electrolytes Panel Test',
        'category_id' => $category->id,
        'cost'        => 50.00,
        'status'      => true,
    ]);

    $compSodium = LabTestComponent::create([
        'lab_test_id'  => $test->id,
        'name'         => 'Serum Sodium',
        'code'         => 'NA',
        'field_type'   => 'numeric',
        'unit'         => 'mmol/L',
        'normal_range' => '135 - 145 mmol/L',
        'min_value'    => 100.00,
        'max_value'    => 200.00,
        'is_required'  => true,
        'sort_order'   => 1,
        'is_active'    => true,
    ]);

    $controller = new LabReportController();

    // ── T11: Initial report result entry with custom normal range ──
    $report1 = LabReport::create([
        'patient_id'  => $patient->id,
        'status'      => 'pending',
        'test_date'   => now()->toDateString(),
    ]);
    $report1->labTests()->attach($test->id);

    $req1 = Request::create("/lab_reports/{$report1->id}/results", 'POST', [
        'components' => [
            $test->id => [
                $compSodium->id => [
                    'result_value' => '138',
                    'normal_range' => '136 - 146 mmol/L', // Edited normal range!
                ],
            ],
        ],
        'conclusion' => 'Electrolytes normal',
    ]);
    app()->instance('request', $req1);

    $resp1 = $controller->storeResults($req1, $report1);
    $data1 = json_decode($resp1->getContent(), true);

    assert_test(
        ($data1['success'] ?? false) === true,
        'T11',
        'storeResults succeeds with edited component normal_range',
        "status=" . $resp1->getStatusCode() . ", msg=" . ($data1['message'] ?? '')
    );

    // T12: Snapshot verification on Report 1
    $snap1 = LabReportComponentResult::where('lab_report_id', $report1->id)
        ->where('component_id', $compSodium->id)
        ->first();
    assert_test(
        $snap1 && $snap1->normal_range === '136 - 146 mmol/L' && $snap1->result_value === '138',
        'T12',
        'Report 1 snapshot captures the custom submitted normal_range ("136 - 146 mmol/L")',
        "snap_range={$snap1?->normal_range}"
    );

    // T13: Master component updated to remember latest range
    $compSodium->refresh();
    assert_test(
        $compSodium->normal_range === '136 - 146 mmol/L',
        'T13',
        'Master component normal_range updated to remember latest value as default for future reports',
        "master_range={$compSodium->normal_range}"
    );

    // ── T14: Historical Report Protection & Non-Overwriting of Remarks/Interp ──
    // Create Report 2 as an older historical report with an earlier range and saved remarks/interpretation
    $report2 = LabReport::create([
        'patient_id'  => $patient->id,
        'status'      => 'completed',
        'test_date'   => '2026-01-01',
    ]);
    $report2->labTests()->attach($test->id);

    $snap2Initial = LabReportComponentResult::create([
        'lab_report_id'  => $report2->id,
        'lab_test_id'    => $test->id,
        'component_id'   => $compSodium->id,
        'component_name' => 'Serum Sodium',
        'component_code' => 'NA',
        'field_type'     => 'numeric',
        'unit'           => 'mmol/L',
        'normal_range'   => '130 - 140 mmol/L', // Historical range
        'result_value'   => '132',
        'remarks'        => 'Normal', // Historical remarks
        'interpretation' => 'Within expected historical limits', // Historical interpretation
        'sort_order'     => 1,
    ]);

    // Now re-save Report 2 from the new UI (which sends result_value and normal_range, but NO remarks or interpretation)
    $req2 = Request::create("/lab_reports/{$report2->id}/results", 'POST', [
        'components' => [
            $test->id => [
                $compSodium->id => [
                    'result_value' => '134',
                    // normal_range omitted or submitted
                ],
            ],
        ],
    ]);
    app()->instance('request', $req2);
    $resp2 = $controller->storeResults($req2, $report2);
    $data2 = json_decode($resp2->getContent(), true);

    $snap2After = LabReportComponentResult::where('lab_report_id', $report2->id)
        ->where('component_id', $compSodium->id)
        ->first();

    assert_test(
        $snap2After && $snap2After->remarks === 'Normal' && $snap2After->interpretation === 'Within expected historical limits',
        'T14',
        'Omitted Remarks and Interpretation do NOT overwrite existing historical values with NULL',
        "remarks={$snap2After?->remarks}, interp={$snap2After?->interpretation}"
    );

    // T15: Historical snapshot range was NOT altered merely because master changed
    assert_test(
        $snap2After && $snap2After->normal_range === '130 - 140 mmol/L',
        'T15',
        'Historical report snapshot retained its original range when re-saved without range change',
        "snap2_range={$snap2After?->normal_range}"
    );

    // ── T16: Future report auto-populates latest saved master default ──
    $report3 = LabReport::create([
        'patient_id' => $patient->id,
        'status'     => 'pending',
        'test_date'  => now()->toDateString(),
    ]);
    $report3->labTests()->attach($test->id);

    $getResp3 = $controller->getResults($report3);
    $getData3 = json_decode($getResp3->getContent(), true);
    $testData3 = collect($getData3['tests'])->firstWhere('id', $test->id);
    $compData3 = collect($testData3['components'])->firstWhere('id', $compSodium->id);

    assert_test(
        $compData3 && $compData3['normal_range'] === '136 - 146 mmol/L',
        'T16',
        'Future report automatically loads the most recently saved master default range in getResults()',
        "populated_range={$compData3['normal_range']}"
    );

    // ── T17: Atomicity — Failed validation in Pass 1 aborts without updating master default ──
    $reqFail = Request::create("/lab_reports/{$report3->id}/results", 'POST', [
        'components' => [
            $test->id => [
                $compSodium->id => [
                    'result_value' => 'INVALID_NOT_NUMERIC',
                    'normal_range' => '999 - 999 mmol/L', // Should NOT be saved
                ],
            ],
        ],
    ]);
    app()->instance('request', $reqFail);
    $respFail = $controller->storeResults($reqFail, $report3);
    $dataFail = json_decode($respFail->getContent(), true);

    assert_test($respFail->getStatusCode() === 422, 'T17', 'Validation failure returns HTTP 422 in Pass 1');

    $compSodium->refresh();
    assert_test(
        $compSodium->normal_range === '136 - 146 mmol/L',
        'T18',
        'Failed validation in Pass 1 does NOT update the master default range (Atomicity guaranteed)',
        "master_range={$compSodium->normal_range}"
    );

    // ── T19: Legacy test range persistence & future report memory ──
    $legacyTest = LabTest::create([
        'name'        => 'Legacy Blood Urea Test',
        'category_id' => $category->id,
        'cost'        => 30.00,
        'status'      => true,
    ]);

    $reportLegacy1 = LabReport::create([
        'patient_id' => $patient->id,
        'status'     => 'pending',
        'test_date'  => now()->toDateString(),
    ]);
    $reportLegacy1->labTests()->attach($legacyTest->id);

    $reqLeg1 = Request::create("/lab_reports/{$reportLegacy1->id}/results", 'POST', [
        'tests' => [
            $legacyTest->id => [
                'result_value' => '35 mg/dL',
                'normal_range' => '15 - 45 mg/dL', // Saved range
            ],
        ],
    ]);
    app()->instance('request', $reqLeg1);
    $respLeg1 = $controller->storeResults($reqLeg1, $reportLegacy1);
    $dataLeg1 = json_decode($respLeg1->getContent(), true);

    assert_test(($dataLeg1['success'] ?? false) === true, 'T19', 'Legacy test results and normal_range persist successfully');

    // T20: Check legacy pivot on Report 1
    $legPivot1 = DB::table('lab_report_test')
        ->where('lab_report_id', $reportLegacy1->id)
        ->where('lab_test_id', $legacyTest->id)
        ->first();
    assert_test(
        $legPivot1 && $legPivot1->normal_range === '15 - 45 mg/dL',
        'T20',
        'Legacy test normal_range saved to lab_report_test pivot table',
        "pivot_range={$legPivot1?->normal_range}"
    );

    // T21: Future report with same legacy test automatically pre-populates latest saved range
    $reportLegacy2 = LabReport::create([
        'patient_id' => $patient->id,
        'status'     => 'pending',
        'test_date'  => now()->toDateString(),
    ]);
    $reportLegacy2->labTests()->attach($legacyTest->id);

    $getLegResp2 = $controller->getResults($reportLegacy2);
    $getLegData2 = json_decode($getLegResp2->getContent(), true);
    $legTestData2 = collect($getLegData2['tests'])->firstWhere('id', $legacyTest->id);

    assert_test(
        $legTestData2 && $legTestData2['normal_range'] === '15 - 45 mg/dL',
        'T21',
        'Future report with same legacy test auto-populates latest saved normal_range in getResults()',
        "preloaded_legacy_range=" . ($legTestData2['normal_range'] ?? 'null')
    );

    // ── T21a: Fix A — Completed Legacy Snapshot Protection ──
    // ReportLegacy1 is completed. Attempt direct HTTP POST to tamper with normal_range while performing clinical correction.
    $reqLegTamper = Request::create("/lab_reports/{$reportLegacy1->id}/results", 'POST', [
        'tests' => [
            $legacyTest->id => [
                'result_value' => '42 mg/dL', // Legitimate clinical correction
                'normal_range' => 'TAMPERED_LEGACY_RANGE', // Should be IGNORED on completed report
            ],
        ],
    ]);
    app()->instance('request', $reqLegTamper);
    $controller->storeResults($reqLegTamper, $reportLegacy1);

    $legPivot1After = DB::table('lab_report_test')
        ->where('lab_report_id', $reportLegacy1->id)
        ->where('lab_test_id', $legacyTest->id)
        ->first();

    assert_test(
        $legPivot1After && $legPivot1After->normal_range === '15 - 45 mg/dL' && $legPivot1After->result_value === '42 mg/dL',
        'T21a',
        'Fix A: Completed legacy report Normal Range snapshot is protected against direct HTTP tampering while clinical correction is applied',
        "snap_range={$legPivot1After?->normal_range}, result_value={$legPivot1After?->result_value}"
    );

    // ── T21b: Fix B — Historical Re-save Does NOT Usurp Future Default (Clinical Date Precedence) ──
    $legacyDateTest = LabTest::create([
        'name'        => 'Legacy Clinical Date Test',
        'category_id' => $category->id,
        'cost'        => 35.00,
        'status'      => true,
    ]);

    // Setup two historical reports with different clinical test_dates:
    // Report Old: test_date 2025-01-15, range '10 - 30 mg/dL'
    $reportOld = LabReport::create([
        'patient_id' => $patient->id,
        'status'     => 'completed',
        'test_date'  => '2025-01-15',
    ]);
    $reportOld->labTests()->attach($legacyDateTest->id, [
        'normal_range' => '10 - 30 mg/dL',
        'result_value' => '25 mg/dL',
        'created_at'   => '2025-01-15 10:00:00',
        'updated_at'   => '2025-01-15 10:00:00',
    ]);

    // Report New: test_date 2026-06-01, range '18 - 48 mg/dL'
    $reportNew = LabReport::create([
        'patient_id' => $patient->id,
        'status'     => 'completed',
        'test_date'  => '2026-06-01',
    ]);
    $reportNew->labTests()->attach($legacyDateTest->id, [
        'normal_range' => '18 - 48 mg/dL',
        'result_value' => '30 mg/dL',
        'created_at'   => '2026-06-01 10:00:00',
        'updated_at'   => '2026-06-01 10:00:00',
    ]);

    // Now re-save the OLD report to perform a clinical correction on result_value (simulating an updated_at bump)
    $reqOldResave = Request::create("/lab_reports/{$reportOld->id}/results", 'POST', [
        'tests' => [
            $legacyDateTest->id => [
                'result_value' => '27 mg/dL',
            ],
        ],
    ]);
    app()->instance('request', $reqOldResave);
    $controller->storeResults($reqOldResave, $reportOld);

    // Touch pivot updated_at to ensure it has a more recent timestamp than reportNew
    DB::table('lab_report_test')
        ->where('lab_report_id', $reportOld->id)
        ->where('lab_test_id', $legacyDateTest->id)
        ->update(['updated_at' => now()]);

    // Now open a brand new pending report (Report Future)
    $reportFuture = LabReport::create([
        'patient_id' => $patient->id,
        'status'     => 'pending',
        'test_date'  => now()->toDateString(),
    ]);
    $reportFuture->labTests()->attach($legacyDateTest->id);

    $getFutureResp = $controller->getResults($reportFuture);
    $getFutureData = json_decode($getFutureResp->getContent(), true);
    $futureTestData = collect($getFutureData['tests'])->firstWhere('id', $legacyDateTest->id);

    assert_test(
        $futureTestData && $futureTestData['normal_range'] === '18 - 48 mg/dL',
        'T21b',
        'Fix B: Re-saving an older historical report does NOT usurp newer clinical report default range',
        "preloaded_range=" . ($futureTestData['normal_range'] ?? 'null')
    );

    // ── T21c: Fix B — Genuine Newer Clinical Report Sets Future Default ──
    $reportLatest = LabReport::create([
        'patient_id' => $patient->id,
        'status'     => 'pending',
        'test_date'  => '2026-09-01',
    ]);
    $reportLatest->labTests()->attach($legacyDateTest->id);

    $reqLatest = Request::create("/lab_reports/{$reportLatest->id}/results", 'POST', [
        'tests' => [
            $legacyDateTest->id => [
                'result_value' => '32 mg/dL',
                'normal_range' => '22 - 55 mg/dL',
            ],
        ],
    ]);
    app()->instance('request', $reqLatest);
    $controller->storeResults($reqLatest, $reportLatest);

    // New report should now preload '22 - 55 mg/dL'
    $reportSubsequent = LabReport::create([
        'patient_id' => $patient->id,
        'status'     => 'pending',
        'test_date'  => '2026-10-01',
    ]);
    $reportSubsequent->labTests()->attach($legacyDateTest->id);

    $getSubsequentResp = $controller->getResults($reportSubsequent);
    $getSubsequentData = json_decode($getSubsequentResp->getContent(), true);
    $subsequentTestData = collect($getSubsequentData['tests'])->firstWhere('id', $legacyDateTest->id);

    assert_test(
        $subsequentTestData && $subsequentTestData['normal_range'] === '22 - 55 mg/dL',
        'T21c',
        'Fix B: Genuine newer clinical report updates default normal_range for subsequent reports',
        "preloaded_range=" . ($subsequentTestData['normal_range'] ?? 'null')
    );

    // ── T21d: Fix B — Deterministic Ordering Edge Cases (Equal test_date tiebreaker id DESC) ──
    $equalDateTest = LabTest::create([
        'name'        => 'Equal Date Test',
        'category_id' => $category->id,
        'cost'        => 25.00,
        'status'      => true,
    ]);

    $reportEqual1 = LabReport::create([
        'patient_id' => $patient->id,
        'status'     => 'completed',
        'test_date'  => '2026-08-15',
    ]);
    $reportEqual1->labTests()->attach($equalDateTest->id, ['normal_range' => 'EQUAL_DATE_LOW_ID', 'result_value' => '10']);

    $reportEqual2 = LabReport::create([
        'patient_id' => $patient->id,
        'status'     => 'completed',
        'test_date'  => '2026-08-15',
    ]);
    $reportEqual2->labTests()->attach($equalDateTest->id, ['normal_range' => 'EQUAL_DATE_HIGH_ID', 'result_value' => '20']);

    $reportEqualNew = LabReport::create([
        'patient_id' => $patient->id,
        'status'     => 'pending',
        'test_date'  => '2026-08-20',
    ]);
    $reportEqualNew->labTests()->attach($equalDateTest->id);

    $getEqualResp = $controller->getResults($reportEqualNew);
    $getEqualData = json_decode($getEqualResp->getContent(), true);
    $equalTestData = collect($getEqualData['tests'])->firstWhere('id', $equalDateTest->id);

    assert_test(
        $equalTestData && $equalTestData['normal_range'] === 'EQUAL_DATE_HIGH_ID',
        'T21d',
        'Fix B: Equal test_date uses deterministic secondary tiebreaker id DESC',
        "preloaded_range=" . ($equalTestData['normal_range'] ?? 'null')
    );

    // ── T21e: Finding B-1 Protection: Direct HTTP request cannot alter completed report Normal Range ──
    // Report 2 is completed. Attempt direct HTTP POST to alter normal_range to 'MALICIOUS_RANGE'
    $reqB1Malicious = Request::create("/lab_reports/{$report2->id}/results", 'POST', [
        'components' => [
            $test->id => [
                $compSodium->id => [
                    'result_value' => '139', // Clinical correction
                    'normal_range' => 'MALICIOUS_RANGE', // Should be IGNORED on completed report
                ],
            ],
        ],
    ]);
    app()->instance('request', $reqB1Malicious);
    $controller->storeResults($reqB1Malicious, $report2);

    $snap2Protected = LabReportComponentResult::where('lab_report_id', $report2->id)
        ->where('component_id', $compSodium->id)
        ->first();

    assert_test(
        $snap2Protected && $snap2Protected->normal_range === '130 - 140 mmol/L' && $snap2Protected->result_value === '139',
        'T21e',
        'Finding B-1: Completed report Normal Range is protected against direct HTTP tampering while clinical correction is applied',
        "snap_range={$snap2Protected?->normal_range}, clinical_val={$snap2Protected?->result_value}"
    );

    // Verify master component was NOT modified to 'MALICIOUS_RANGE'
    $compSodium->refresh();
    assert_test(
        $compSodium->normal_range !== 'MALICIOUS_RANGE',
        'T21f',
        'Finding B-1: Re-saving completed report does NOT alter master catalog default range',
        "master_range={$compSodium->normal_range}"
    );

    // T22: Report status becomes 'completed' upon successful save
    $report1->refresh();
    assert_test($report1->status === 'completed', 'T22', 'Report status is set to completed after saving results');

} finally {
    // Zero persistent database modifications
    DB::rollBack();
    echo "\n  [INFO] DB::rollBack() executed. Database untouched.\n";
}

echo "\n======================================================\n";
echo "SUMMARY: Passed: {$passed} | Failed: {$failed} | Total: " . ($passed + $failed) . "\n";
echo "======================================================\n";

exit($failed === 0 ? 0 : 1);
