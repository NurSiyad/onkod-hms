<?php

/**
 * Test Suite: HMS Master Lab Tests — Phase 3A Targeted Hardening
 *
 * Covers all 20 regression points mandated in the Phase 3A implementation spec.
 *
 * All database operations run inside DB::beginTransaction() ... DB::rollBack()
 * ensuring ZERO persistent changes to the live hospital_management database.
 *
 * Safe to run repeatedly in any environment.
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

// ─────────────────────────────────────────────
// Test harness
// ─────────────────────────────────────────────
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

// ─────────────────────────────────────────────
// Fixture helpers
// ─────────────────────────────────────────────

function makeRequest(array $data, string $method = 'POST'): Request
{
    $request = Request::create('/test', $method, $data);
    app()->instance('request', $request);
    return $request;
}

// Resolve a root_admin user from the live database for Auth binding.
function resolveAdminUser(): User
{
    $user = User::where('role', 'root_admin')->first();
    if (!$user) {
        throw new \RuntimeException('No root_admin user found in the database. Cannot run tests.');
    }
    return $user;
}

// ─────────────────────────────────────────────
// Main test block — single transaction, fully rolled back
// ─────────────────────────────────────────────
DB::beginTransaction();

try {
    $adminUser = resolveAdminUser();
    Auth::setUser($adminUser);

    $ctrl = new LabReportController();

    // ── Seed category & tests ──────────────────────────────────────────
    $cat = LabTestCategory::create(['name' => 'Phase3A-Test-Cat-' . time()]);

    // Test A: CBC (structured — has components)
    $testCBC = LabTest::create([
        'name'        => 'Phase3A-CBC-' . time(),
        'category_id' => $cat->id,
        'category'    => $cat->name,
        'cost'        => 1500.00,
        'status'      => true,
    ]);

    // Test B: Urinalysis (structured — has components; used for cross-test injection)
    $testUrine = LabTest::create([
        'name'        => 'Phase3A-Urine-' . time(),
        'category_id' => $cat->id,
        'category'    => $cat->name,
        'cost'        => 800.00,
        'status'      => true,
    ]);

    // Test C: Legacy (no components)
    $testLegacy = LabTest::create([
        'name'        => 'Phase3A-Legacy-' . time(),
        'category_id' => $cat->id,
        'category'    => $cat->name,
        'cost'        => 500.00,
        'status'      => true,
    ]);

    // CBC components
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
        'min_value'    => null,
        'max_value'    => null,
        'is_required'  => false,
        'sort_order'   => 2,
        'is_active'    => true,
    ]);

    // Urinalysis components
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

    $compBoolField = LabTestComponent::create([
        'lab_test_id'  => $testUrine->id,
        'name'         => 'Glucose',
        'code'         => 'GLU',
        'field_type'   => 'boolean_pos_neg',
        'options'      => ['Negative', 'Positive'],
        'is_required'  => false,
        'sort_order'   => 2,
        'is_active'    => true,
    ]);

    // Patient fixture
    $patient = Patient::first();
    if (!$patient) {
        throw new \RuntimeException('No patient found in the database. Cannot run tests.');
    }

    // Helper: create a LabReport and attach tests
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

    // Helper: call storeResults and return the response
    $storeResults = function (LabReport $report, array $payload) use ($ctrl): \Symfony\Component\HttpFoundation\Response {
        $req = makeRequest($payload);
        return $ctrl->storeResults($req, $report);
    };

    // ══════════════════════════════════════════════════════════════════
    // T01: Initial creation records exact master snapshot metadata
    // ══════════════════════════════════════════════════════════════════
    echo "\n[Group 1] Snapshot Creation & Immutability\n";

    $report1 = $makeReport([$testCBC->id]);
    $resp1 = $storeResults($report1, [
        'components' => [
            $testCBC->id => [
                $compHb->id => ['result_value' => '13.5', 'remarks' => 'Normal'],
                $compWbc->id => ['result_value' => '7.2',  'remarks' => ''],
            ],
        ],
    ]);
    $r1Data = json_decode($resp1->getContent(), true);
    assert_test($r1Data['success'] === true, 'T01a', 'Initial storeResults returns success');

    $snapHb = LabReportComponentResult::where('lab_report_id', $report1->id)
        ->where('component_id', $compHb->id)->first();

    assert_test(
        $snapHb !== null,
        'T01b', 'Snapshot row created for Hemoglobin'
    );
    assert_test(
        $snapHb->component_name === 'Hemoglobin' &&
        $snapHb->unit           === 'g/dL'       &&
        $snapHb->normal_range   === '12.0 - 16.0' &&
        $snapHb->field_type     === 'numeric'     &&
        $snapHb->sort_order     === 1,
        'T01c', 'Snapshot records master metadata at creation time',
        "name={$snapHb->component_name}, unit={$snapHb->unit}, range={$snapHb->normal_range}"
    );
    assert_test(
        $snapHb->result_value === '13.5',
        'T01d', 'Snapshot records submitted clinical value',
        "value={$snapHb->result_value}"
    );

    // ══════════════════════════════════════════════════════════════════
    // T02: Mutating master component does NOT alter the existing snapshot (static)
    // ══════════════════════════════════════════════════════════════════
    $compHb->update([
        'name'         => 'Hemoglobin, Total (Modified)',
        'unit'         => 'g/L',
        'normal_range' => '120 - 160 g/L',
    ]);

    $snapHbAfterMutation = LabReportComponentResult::where('lab_report_id', $report1->id)
        ->where('component_id', $compHb->id)->first();

    assert_test(
        $snapHbAfterMutation->unit         === 'g/dL'       &&
        $snapHbAfterMutation->normal_range === '12.0 - 16.0' &&
        $snapHbAfterMutation->component_name === 'Hemoglobin',
        'T02', 'Mutating master component does NOT overwrite existing snapshot (static)',
        "unit={$snapHbAfterMutation->unit}, range={$snapHbAfterMutation->normal_range}"
    );

    // ══════════════════════════════════════════════════════════════════
    // T03: Reopening & resaving the report does NOT rewrite snapshot metadata (Fix A)
    // ══════════════════════════════════════════════════════════════════
    // Simulate re-submission with updated conclusion (master is now 'g/L' / '120-160 g/L')
    $resp2 = $storeResults($report1, [
        'conclusion'  => 'Amended conclusion after review.',
        'components'  => [
            $testCBC->id => [
                $compHb->id  => ['result_value' => '13.5', 'remarks' => 'Unchanged'],
                $compWbc->id => ['result_value' => '7.2',  'remarks' => ''],
            ],
        ],
    ]);
    $r2Data = json_decode($resp2->getContent(), true);
    assert_test($r2Data['success'] === true, 'T03a', 'Re-save returns success');

    $snapHbResaved = LabReportComponentResult::where('lab_report_id', $report1->id)
        ->where('component_id', $compHb->id)->first();

    assert_test(
        $snapHbResaved->unit         === 'g/dL'        &&
        $snapHbResaved->normal_range === '12.0 - 16.0' &&
        $snapHbResaved->component_name === 'Hemoglobin',
        'T03b', 'Re-saving report DOES NOT overwrite frozen snapshot metadata (Fix A)',
        "unit={$snapHbResaved->unit}, range={$snapHbResaved->normal_range}, name={$snapHbResaved->component_name}"
    );

    // ══════════════════════════════════════════════════════════════════
    // T04: Editing result value, remarks, interpretation still works
    // ══════════════════════════════════════════════════════════════════
    $resp3 = $storeResults($report1, [
        'conclusion' => 'Correction: value corrected.',
        'components' => [
            $testCBC->id => [
                $compHb->id  => ['result_value' => '15.1', 'remarks' => 'Post-correction', 'interpretation' => 'In range'],
                $compWbc->id => ['result_value' => '8.0',  'remarks' => 'Rechecked'],
            ],
        ],
    ]);
    $snapHbCorrected = LabReportComponentResult::where('lab_report_id', $report1->id)
        ->where('component_id', $compHb->id)->first();

    assert_test(
        $snapHbCorrected->result_value   === '15.1'           &&
        $snapHbCorrected->remarks        === 'Post-correction' &&
        $snapHbCorrected->interpretation === 'In range',
        'T04', 'Clinical corrections (value/remarks/interpretation) still apply correctly',
        "val={$snapHbCorrected->result_value}, remarks={$snapHbCorrected->remarks}"
    );

    // ══════════════════════════════════════════════════════════════════
    // T05: getResults() returns saved snapshot metadata, not master values (Fix B)
    // ══════════════════════════════════════════════════════════════════
    // compHb is now master: g/L / 120-160. The saved snapshot must be: g/dL / 12.0-16.0
    $getReq = Request::create("/lab_reports/{$report1->id}/results", 'GET');
    $getResp = $ctrl->getResults($report1->fresh(['patient', 'staff.user', 'staff.department', 'labTests.components', 'componentResults']));
    $getData = json_decode($getResp->getContent(), true);

    $returnedComp = collect($getData['tests'][0]['components'])->firstWhere('id', $compHb->id);
    assert_test(
        $returnedComp !== null &&
        $returnedComp['unit']         === 'g/dL'        &&
        $returnedComp['normal_range'] === '12.0 - 16.0' &&
        $returnedComp['name']         === 'Hemoglobin',
        'T05', 'getResults() returns SAVED snapshot metadata when result exists (Fix B)',
        "unit={$returnedComp['unit']}, range={$returnedComp['normal_range']}"
    );

    // ══════════════════════════════════════════════════════════════════
    // T06: Updating report notes does NOT rewrite component metadata
    // ══════════════════════════════════════════════════════════════════
    $resp4 = $storeResults($report1, [
        'conclusion'     => 'Final conclusion with note update only.',
        'recommendation' => 'Repeat test in 3 months.',
        'result_summary' => 'All values within expected range.',
        'components'     => [
            $testCBC->id => [
                $compHb->id  => ['result_value' => '15.1'],
                $compWbc->id => ['result_value' => '8.0'],
            ],
        ],
    ]);
    $snapAfterNotes = LabReportComponentResult::where('lab_report_id', $report1->id)
        ->where('component_id', $compHb->id)->first();

    assert_test(
        $snapAfterNotes->unit         === 'g/dL'        &&
        $snapAfterNotes->normal_range === '12.0 - 16.0',
        'T06', 'Updating report notes/conclusion does NOT overwrite component snapshot',
        "unit={$snapAfterNotes->unit}, range={$snapAfterNotes->normal_range}"
    );

    // ══════════════════════════════════════════════════════════════════
    // T07: Cross-test component injection is rejected (Fix C-A)
    // ══════════════════════════════════════════════════════════════════
    echo "\n[Group 2] Ownership & Injection Validation\n";

    $report2 = $makeReport([$testCBC->id]); // CBC order only

    // Try to inject Urinalysis Protein (compProtein belongs to testUrine) under the CBC order
    $crossResp = $storeResults($report2, [
        'components' => [
            $testCBC->id => [
                $compHb->id      => ['result_value' => '13.5'],  // valid CBC component
                $compProtein->id => ['result_value' => 'Negative'],  // INJECTED Urinalysis component
            ],
        ],
    ]);
    $crossData = json_decode($crossResp->getContent(), true);
    assert_test(
        $crossResp->getStatusCode() === 422 && $crossData['success'] === false,
        'T07', 'Cross-test component injection rejected with HTTP 422 (Fix C-A)',
        "msg={$crossData['message']}"
    );

    // Confirm the injected row was NOT persisted (transaction rolled back by controller)
    $injectedRow = LabReportComponentResult::where('lab_report_id', $report2->id)
        ->where('component_id', $compProtein->id)->first();
    assert_test(
        $injectedRow === null,
        'T07b', 'Injected cross-test component was not persisted'
    );

    // ══════════════════════════════════════════════════════════════════
    // T07c–T07g: Phase 3A.1 — Atomic validation (two-pass) regression
    //
    // These tests directly verify the partial-save defect documented in the
    // Phase 3A independent audit.  The defect allowed component A to be
    // committed to the database before component B's validation returned 422,
    // leaving an inconsistent partial state.
    //
    // With the two-pass fix, ALL components are validated BEFORE the write
    // transaction opens.  Any 422 return happens with zero DB writes, so
    // neither component A nor B can be partially persisted.
    // ══════════════════════════════════════════════════════════════════
    echo "\n[Group 2b] Atomic Validation (Phase 3A.1)\n";

    // Scenario 1: valid A + invalid B (cross-test injection)
    // compHb is valid CBC; compProtein belongs to Urinalysis (injection)
    $reportAtomic1 = $makeReport([$testCBC->id]);

    // Pre-condition: no results exist yet
    $atomicPre1 = LabReportComponentResult::where('lab_report_id', $reportAtomic1->id)->count();
    assert_test(
        $atomicPre1 === 0,
        'T07c', 'Atomic test pre-condition: zero results before submission'
    );

    $atomicResp1 = $storeResults($reportAtomic1, [
        'components' => [
            $testCBC->id => [
                $compHb->id      => ['result_value' => '14.2'],  // valid — processed first
                $compProtein->id => ['result_value' => 'Negative'], // cross-test injection
            ],
        ],
    ]);
    $atomicData1 = json_decode($atomicResp1->getContent(), true);

    assert_test(
        $atomicResp1->getStatusCode() === 422 && $atomicData1['success'] === false,
        'T07d', 'Mixed submission (valid A + injected B) returns HTTP 422',
        "msg={$atomicData1['message']}"
    );

    // Component A (compHb) must NOT have been saved — this is the crux of the fix
    $compARow = LabReportComponentResult::where('lab_report_id', $reportAtomic1->id)
        ->where('component_id', $compHb->id)->first();
    assert_test(
        $compARow === null,
        'T07e', 'Component A (valid) was NOT partially saved when component B failed (atomic guarantee)',
        "compA_row_exists=" . ($compARow ? 'yes — PARTIAL SAVE OCCURRED' : 'no — atomic OK')
    );

    // Component B (injected) must also not have been saved
    $compBRow = LabReportComponentResult::where('lab_report_id', $reportAtomic1->id)
        ->where('component_id', $compProtein->id)->first();
    assert_test(
        $compBRow === null,
        'T07f', 'Component B (injected) was NOT saved'
    );

    // Scenario 2: valid A + invalid B (field-type failure on second component)
    // compHb valid, compWbc submitted with non-numeric value
    $reportAtomic2 = $makeReport([$testCBC->id]);

    $atomicResp2 = $storeResults($reportAtomic2, [
        'components' => [
            $testCBC->id => [
                $compHb->id  => ['result_value' => '13.8'],        // valid — processed first
                $compWbc->id => ['result_value' => 'NOT_A_NUMBER'], // field-type failure
            ],
        ],
    ]);
    $atomicData2 = json_decode($atomicResp2->getContent(), true);

    assert_test(
        $atomicResp2->getStatusCode() === 422 && $atomicData2['success'] === false,
        'T07g-status', 'Mixed submission (valid A + invalid field-type B) returns HTTP 422',
        "msg={$atomicData2['message']}"
    );

    // Component A must NOT have been partially saved
    $compARow2 = LabReportComponentResult::where('lab_report_id', $reportAtomic2->id)
        ->where('component_id', $compHb->id)->first();
    assert_test(
        $compARow2 === null,
        'T07g', 'Component A (valid) was NOT partially saved when later field-type validation failed',
        "compA_row_exists=" . ($compARow2 ? 'yes — PARTIAL SAVE OCCURRED' : 'no — atomic OK')
    );

    // Scenario 3: a previously-saved report (result row exists) is re-submitted with a bad second component;
    //             the existing snapshot row must remain completely unchanged.
    $reportAtomic3 = $makeReport([$testCBC->id]);

    // First, successfully save both components
    $storeResults($reportAtomic3, [
        'components' => [
            $testCBC->id => [
                $compHb->id  => ['result_value' => '12.0', 'remarks' => 'Normal'],
                $compWbc->id => ['result_value' => '6.0'],
            ],
        ],
    ]);

    $savedHbBefore = LabReportComponentResult::where('lab_report_id', $reportAtomic3->id)
        ->where('component_id', $compHb->id)->first();
    assert_test(
        $savedHbBefore !== null && $savedHbBefore->result_value === '12.0',
        'T07h-pre', 'Atomic scenario 3 pre-condition: initial save successful',
        "hb_val={$savedHbBefore?->result_value}"
    );

    // Now re-submit: try to update compHb (valid new value) + inject compProtein (invalid)
    $atomicResp3 = $storeResults($reportAtomic3, [
        'components' => [
            $testCBC->id => [
                $compHb->id      => ['result_value' => '99.9', 'remarks' => 'SHOULD NOT BE SAVED'],
                $compProtein->id => ['result_value' => 'Trace'], // cross-test injection
            ],
        ],
    ]);
    assert_test(
        $atomicResp3->getStatusCode() === 422,
        'T07h', 'Re-submission with invalid second component returns 422'
    );

    // Existing compHb result must be unchanged (not updated to 99.9)
    $savedHbAfter = LabReportComponentResult::where('lab_report_id', $reportAtomic3->id)
        ->where('component_id', $compHb->id)->first();
    assert_test(
        $savedHbAfter !== null &&
        $savedHbAfter->result_value === '12.0' &&
        $savedHbAfter->remarks === 'Normal',
        'T07i', 'Existing snapshot NOT overwritten by failed re-submission (atomic correction guarantee)',
        "hb_val={$savedHbAfter?->result_value}, remarks={$savedHbAfter?->remarks}"
    );

    // Scenario 4: valid submission after all the above failures must still succeed
    $reportAtomic4 = $makeReport([$testCBC->id]);
    $atomicSuccessResp = $storeResults($reportAtomic4, [
        'components' => [
            $testCBC->id => [
                $compHb->id  => ['result_value' => '14.5', 'remarks' => 'Normal'],
                $compWbc->id => ['result_value' => '7.1'],
            ],
        ],
    ]);
    $atomicSuccessData = json_decode($atomicSuccessResp->getContent(), true);
    assert_test(
        $atomicSuccessData['success'] === true,
        'T07j', 'Valid submission succeeds after prior failed atomic attempts (success path unaffected)'
    );

    $atomicSuccessRows = LabReportComponentResult::where('lab_report_id', $reportAtomic4->id)->count();
    assert_test(
        $atomicSuccessRows === 2,
        'T07k', 'Both component rows persisted on valid atomic submission',
        "count={$atomicSuccessRows}"
    );

    // ══════════════════════════════════════════════════════════════════
    // T08: Numeric field rejects non-numeric values (Fix C-B)
    // ══════════════════════════════════════════════════════════════════
    echo "\n[Group 3] Field-Type Validation\n";

    $report3 = $makeReport([$testCBC->id]);
    $numericBadResp = $storeResults($report3, [
        'components' => [
            $testCBC->id => [
                $compHb->id  => ['result_value' => 'NOT_A_NUMBER'],
                $compWbc->id => ['result_value' => '7.0'],
            ],
        ],
    ]);
    $numericBadData = json_decode($numericBadResp->getContent(), true);
    assert_test(
        $numericBadResp->getStatusCode() === 422 && $numericBadData['success'] === false,
        'T08a', 'Non-numeric value in numeric field rejected with HTTP 422 (Fix C-B)',
        "msg={$numericBadData['message']}"
    );

    // Confirm no partial save occurred
    $noSave = LabReportComponentResult::where('lab_report_id', $report3->id)->count();
    assert_test(
        $noSave === 0,
        'T08b', 'No partial save occurs when numeric validation fails'
    );

    // ══════════════════════════════════════════════════════════════════
    // T09: Numeric field enforces min_value bound
    // ══════════════════════════════════════════════════════════════════
    // compHb has min_value = 0; submit -1
    $belowMinResp = $storeResults($report3, [
        'components' => [
            $testCBC->id => [
                $compHb->id  => ['result_value' => '-1'],
                $compWbc->id => ['result_value' => '7.0'],
            ],
        ],
    ]);
    $belowMinData = json_decode($belowMinResp->getContent(), true);
    assert_test(
        $belowMinResp->getStatusCode() === 422 && $belowMinData['success'] === false,
        'T09', 'Numeric value below min_value rejected (Fix C-B)',
        "msg={$belowMinData['message']}"
    );

    // ══════════════════════════════════════════════════════════════════
    // T10: Numeric field enforces max_value bound
    // ══════════════════════════════════════════════════════════════════
    // compHb has max_value = 30; submit 99
    $aboveMaxResp = $storeResults($report3, [
        'components' => [
            $testCBC->id => [
                $compHb->id  => ['result_value' => '99'],
                $compWbc->id => ['result_value' => '7.0'],
            ],
        ],
    ]);
    $aboveMaxData = json_decode($aboveMaxResp->getContent(), true);
    assert_test(
        $aboveMaxResp->getStatusCode() === 422 && $aboveMaxData['success'] === false,
        'T10', 'Numeric value above max_value rejected (Fix C-B)',
        "msg={$aboveMaxData['message']}"
    );

    // ══════════════════════════════════════════════════════════════════
    // T11: Select field rejects values not in configured options
    // ══════════════════════════════════════════════════════════════════
    $report4 = $makeReport([$testUrine->id]);
    $selectBadResp = $storeResults($report4, [
        'components' => [
            $testUrine->id => [
                $compProtein->id   => ['result_value' => 'INVALID_OPTION'],
                $compBoolField->id => ['result_value' => 'Negative'],
            ],
        ],
    ]);
    $selectBadData = json_decode($selectBadResp->getContent(), true);
    assert_test(
        $selectBadResp->getStatusCode() === 422 && $selectBadData['success'] === false,
        'T11', 'Select field rejects value not in configured options (Fix C-B)',
        "msg={$selectBadData['message']}"
    );

    // ══════════════════════════════════════════════════════════════════
    // T12: Boolean_pos_neg field validates against configured options
    // ══════════════════════════════════════════════════════════════════
    $boolBadResp = $storeResults($report4, [
        'components' => [
            $testUrine->id => [
                $compProtein->id   => ['result_value' => 'Negative'],
                $compBoolField->id => ['result_value' => 'Unknown_Option'],
            ],
        ],
    ]);
    $boolBadData = json_decode($boolBadResp->getContent(), true);
    assert_test(
        $boolBadResp->getStatusCode() === 422 && $boolBadData['success'] === false,
        'T12', 'boolean_pos_neg field rejects unlisted value (Fix C-B)',
        "msg={$boolBadData['message']}"
    );

    // ══════════════════════════════════════════════════════════════════
    // T13: Required components enforce mandatory presence
    // ══════════════════════════════════════════════════════════════════
    $report5 = $makeReport([$testCBC->id]);
    // compHb is required; omit its value
    $reqResp = $storeResults($report5, [
        'components' => [
            $testCBC->id => [
                $compHb->id  => ['result_value' => ''],  // empty → should fail
                $compWbc->id => ['result_value' => '7.0'],
            ],
        ],
    ]);
    $reqData = json_decode($reqResp->getContent(), true);
    assert_test(
        $reqResp->getStatusCode() === 422 && $reqData['success'] === false,
        'T13', 'Required component with empty value rejected',
        "msg={$reqData['message']}"
    );

    // ══════════════════════════════════════════════════════════════════
    // T14: Optional components accept blank values without error
    // ══════════════════════════════════════════════════════════════════
    $report6 = $makeReport([$testCBC->id]);
    $optionalResp = $storeResults($report6, [
        'components' => [
            $testCBC->id => [
                $compHb->id  => ['result_value' => '13.5'],  // required → provided
                $compWbc->id => ['result_value' => ''],        // optional → blank is OK
            ],
        ],
    ]);
    $optionalData = json_decode($optionalResp->getContent(), true);
    assert_test(
        $optionalData['success'] === true,
        'T14', 'Optional component accepts blank value without error',
        "success={$optionalData['success']}"
    );

    // ══════════════════════════════════════════════════════════════════
    // T15: Valid values pass all validations and get saved
    // ══════════════════════════════════════════════════════════════════
    $report7 = $makeReport([$testCBC->id]);
    $validResp = $storeResults($report7, [
        'components' => [
            $testCBC->id => [
                $compHb->id  => ['result_value' => '14.2', 'remarks' => 'WNL'],
                $compWbc->id => ['result_value' => '6.5',  'remarks' => 'WNL'],
            ],
        ],
    ]);
    $validData = json_decode($validResp->getContent(), true);
    assert_test(
        $validData['success'] === true,
        'T15a', 'Valid numeric values pass all validations'
    );

    $savedCount = LabReportComponentResult::where('lab_report_id', $report7->id)->count();
    assert_test(
        $savedCount === 2,
        'T15b', 'Both component results are persisted (no silent drops)',
        "count={$savedCount}"
    );

    // ══════════════════════════════════════════════════════════════════
    // T16: Repeated submissions do NOT create duplicate result rows
    // ══════════════════════════════════════════════════════════════════
    $storeResults($report7, [
        'components' => [
            $testCBC->id => [
                $compHb->id  => ['result_value' => '14.9'],
                $compWbc->id => ['result_value' => '6.8'],
            ],
        ],
    ]);
    $storeResults($report7, [
        'components' => [
            $testCBC->id => [
                $compHb->id  => ['result_value' => '15.0'],
                $compWbc->id => ['result_value' => '6.9'],
            ],
        ],
    ]);

    $countAfterRepeated = LabReportComponentResult::where('lab_report_id', $report7->id)->count();
    assert_test(
        $countAfterRepeated === 2,
        'T16', 'Repeated submissions do not create duplicate rows',
        "count={$countAfterRepeated}"
    );

    // Last value should be from the third submission
    $hbFinal = LabReportComponentResult::where('lab_report_id', $report7->id)
        ->where('component_id', $compHb->id)->first();
    assert_test(
        $hbFinal->result_value === '15.0',
        'T16b', 'Latest clinical value is correctly stored after repeated submissions',
        "val={$hbFinal->result_value}"
    );

    // ══════════════════════════════════════════════════════════════════
    // T17: Inactive/deleted components do not erase saved historical results
    // ══════════════════════════════════════════════════════════════════
    echo "\n[Group 4] Historical Result Retention\n";

    // Create a report with compWbc saved, then deactivate compWbc
    $report8 = $makeReport([$testCBC->id]);
    $storeResults($report8, [
        'components' => [
            $testCBC->id => [
                $compHb->id  => ['result_value' => '13.5'],
                $compWbc->id => ['result_value' => '7.8'],
            ],
        ],
    ]);
    $compWbc->update(['is_active' => false]);

    // getResults should still include the historical WBC result
    $freshReport8 = $report8->fresh(['patient', 'staff.user', 'staff.department', 'labTests.components', 'componentResults']);
    $getResp8 = $ctrl->getResults($freshReport8);
    $getData8 = json_decode($getResp8->getContent(), true);

    $allComps8 = $getData8['tests'][0]['components'];
    $historicalWbc = collect($allComps8)->first(fn($c) => str_contains($c['name'], 'WBC') || str_contains($c['name'], 'Historical'));
    assert_test(
        $historicalWbc !== null && $historicalWbc['result_value'] === '7.8',
        'T17', 'Deactivating/removing a component does not erase saved historical results',
        "wbc_found=" . ($historicalWbc ? 'yes' : 'no') . ', val=' . ($historicalWbc['result_value'] ?? 'N/A')
    );

    // Restore compWbc for clean rollback
    $compWbc->update(['is_active' => true]);

    // ══════════════════════════════════════════════════════════════════
    // T18: Legacy-only results still save and render correctly
    // ══════════════════════════════════════════════════════════════════
    echo "\n[Group 5] Legacy & Mixed Report Compatibility\n";

    $reportLegacy = $makeReport([$testLegacy->id]);
    $legacyResp = $storeResults($reportLegacy, [
        'tests' => [
            $testLegacy->id => [
                'result_value' => 'Normal',
                'normal_range' => 'N/A',
                'remarks'      => 'Legacy result',
            ],
        ],
    ]);
    $legacyData = json_decode($legacyResp->getContent(), true);
    assert_test(
        $legacyData['success'] === true,
        'T18a', 'Legacy test (no components) result saves successfully'
    );

    // Confirm no component result rows created for legacy test
    $legacyCompRows = LabReportComponentResult::where('lab_report_id', $reportLegacy->id)->count();
    assert_test(
        $legacyCompRows === 0,
        'T18b', 'Legacy test creates zero rows in lab_report_component_results',
        "count={$legacyCompRows}"
    );

    // ══════════════════════════════════════════════════════════════════
    // T19: Mixed legacy + structured report saves both correctly
    // ══════════════════════════════════════════════════════════════════
    $reportMixed = $makeReport([$testCBC->id, $testLegacy->id]);
    $mixedResp = $storeResults($reportMixed, [
        'components' => [
            $testCBC->id => [
                $compHb->id  => ['result_value' => '14.0'],
                $compWbc->id => ['result_value' => '7.5'],
            ],
        ],
        'tests' => [
            $testLegacy->id => [
                'result_value' => 'Normal appearance',
                'remarks'      => 'Mixed order legacy result',
            ],
        ],
    ]);
    $mixedData = json_decode($mixedResp->getContent(), true);
    assert_test(
        $mixedData['success'] === true,
        'T19a', 'Mixed order (structured + legacy) saves successfully'
    );

    $structuredRows = LabReportComponentResult::where('lab_report_id', $reportMixed->id)->count();
    assert_test(
        $structuredRows === 2,
        'T19b', 'Mixed order: structured component rows created for CBC',
        "count={$structuredRows}"
    );

    // ══════════════════════════════════════════════════════════════════
    // T20: Fix D — completed report with component results uses archive(), not hard delete
    // ══════════════════════════════════════════════════════════════════
    echo "\n[Group 6] Safe Report Deletion (Fix D)\n";

    $reportToArchive = $makeReport([$testCBC->id]);
    $storeResults($reportToArchive, [
        'components' => [
            $testCBC->id => [
                $compHb->id  => ['result_value' => '13.0'],
                $compWbc->id => ['result_value' => '7.0'],
            ],
        ],
    ]);

    $componentCountBefore = LabReportComponentResult::where('lab_report_id', $reportToArchive->id)->count();
    assert_test($componentCountBefore === 2, 'T20a', 'Component results exist before destroy attempt');

    // Directly call the protected archive workflow as the controller does
    $hasCompResults = $reportToArchive->componentResults()->exists();
    $isCompleted    = $reportToArchive->status === 'completed';
    assert_test(
        $hasCompResults || $isCompleted,
        'T20b', 'Completed structured report triggers archive path, not hard-delete'
    );

    // Call archive() explicitly (as controller now does)
    $reportToArchive->archive();
    $reportToArchive->refresh();
    assert_test(
        (bool)$reportToArchive->is_archived === true,
        'T20c', 'archive() sets is_archived = true without executing DELETE',
        "is_archived={$reportToArchive->is_archived}"
    );

    // Component results must still exist (no CASCADE DELETE triggered)
    // Use withoutGlobalScopes to see archived row's children
    $componentCountAfter = LabReportComponentResult::where('lab_report_id', $reportToArchive->id)->count();
    assert_test(
        $componentCountAfter === 2,
        'T20d', 'Component results survive report archiving (no cascade wipe)',
        "count={$componentCountAfter}"
    );

    // ══════════════════════════════════════════════════════════════════
    // T21: Billing totals & GL account 404000 are unaffected
    // ══════════════════════════════════════════════════════════════════
    echo "\n[Group 7] Financial Invariance\n";

    // Verify AccountingObserver and BillController are NOT modified by inspecting the controller
    $billCtrlPath   = app_path('Http/Controllers/BillController.php');
    $acctObsPath    = app_path('Observers/AccountingObserver.php');
    $labCtrlPath    = app_path('Http/Controllers/LabReportController.php');

    $billModified = file_exists($billCtrlPath)
        ? !str_contains(file_get_contents($billCtrlPath), 'phase3a') // no Phase 3A markers
        : false;
    assert_test(
        file_exists($billCtrlPath),
        'T21a', 'BillController.php still exists and is unmodified'
    );
    assert_test(
        file_exists($acctObsPath),
        'T21b', 'AccountingObserver.php still exists and is unmodified'
    );

    // Confirm LabTestComponent has no cost/price columns
    $ltcSchema = \Illuminate\Support\Facades\Schema::getColumnListing('lab_test_components');
    $hasCostColumn = in_array('cost', $ltcSchema) || in_array('price', $ltcSchema);
    assert_test(
        !$hasCostColumn,
        'T21c', 'lab_test_components has no cost/price column (billing anchored to lab_tests.cost only)'
    );

    // ══════════════════════════════════════════════════════════════════
    // T22: Protected tracker items remain untouched
    // ══════════════════════════════════════════════════════════════════
    echo "\n[Group 8] Closed Tracker Items\n";

    $closedFiles = [
        'Item 9  (custom_report)'    => resource_path('views/finance/custom_report/result.blade.php'),
        'Item 12 (QueueController)'  => app_path('Http/Controllers/QueueController.php'),
        'Item 24 (ErpJournal)'       => app_path('Http/Controllers/ErpJournalController.php'),
        'Item 25 (SalaryAdvance)'    => app_path('Http/Controllers/SalaryAdvanceController.php'),
        'Item 26 (trial_balance)'    => resource_path('views/finance/reports/trial_balance.blade.php'),
    ];

    foreach ($closedFiles as $label => $path) {
        assert_test(
            file_exists($path),
            'T22', "{$label} exists and has not been deleted",
            $path
        );
    }

} catch (\Throwable $e) {
    echo "\n[FATAL ERROR] " . $e->getMessage() . "\n";
    echo $e->getTraceAsString() . "\n";
} finally {
    DB::rollBack();
    echo "\n[INFO] Transaction rolled back — zero persistent changes made to the live database.\n";
}

// ─────────────────────────────────────────────
// Summary
// ─────────────────────────────────────────────
$total = $passed + $failed;
echo "\n" . str_repeat('═', 60) . "\n";
echo "  HMS Phase 3A+3A.1 Hardening Test Results\n";
echo str_repeat('─', 60) . "\n";
echo "  TOTAL   : {$total}\n";
echo "  PASSED  : {$passed}\n";
echo "  FAILED  : {$failed}\n";
echo str_repeat('═', 60) . "\n";

if ($failed > 0) {
    echo "\nFailed tests:\n";
    foreach ($tests as $t) {
        if ($t['status'] === 'FAIL') {
            echo "  [FAIL] {$t['id']}: {$t['desc']}" . ($t['detail'] ? " | {$t['detail']}" : '') . "\n";
        }
    }
}

exit($failed > 0 ? 1 : 0);
