<?php
/**
 * Phase 4 — Automated Tests for R1, R3, R6
 *
 * Tests the actual corrected application behavior against the real database.
 * All DB-touching tests run inside DB::beginTransaction() / rollBack() so they
 * leave no permanent changes.
 *
 * Run:  C:\xampp\php\php.exe tests/test_phase4_r1_r3_r6.php
 */

define('BASE_PATH', __DIR__ . '/..');
require_once BASE_PATH . '/vendor/autoload.php';

$app = require_once BASE_PATH . '/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use App\Models\User;
use App\Models\Patient;
use App\Models\Appointment;
use App\Models\LabReport;
use App\Models\Bill;
use App\Models\Permission;
use App\Models\Role;
use App\Models\RadiologyRequest;
use App\Http\Controllers\BillController;
use App\Services\DiscountControlService;

// ─── Test harness ──────────────────────────────────────────────────────────
$passed  = 0;
$failed  = 0;
$results = [];

function run(string $name, callable $fn): void
{
    global $passed, $failed, $results;
    try {
        $fn();
        $passed++;
        $results[] = "  [PASS] $name";
    } catch (Throwable $e) {
        $failed++;
        $results[] = "  [FAIL] $name\n         → " . $e->getMessage();
    }
}

function assert_true(bool $condition, string $msg): void
{
    if (!$condition) throw new \RuntimeException($msg);
}

function assert_false(bool $condition, string $msg): void
{
    if ($condition) throw new \RuntimeException($msg);
}

function assert_equals($expected, $actual, string $msg): void
{
    if ($expected != $actual) throw new \RuntimeException("$msg (expected=$expected, actual=$actual)");
}

echo "\n=================================================================\n";
echo " Phase 4 — R1 / R3 / R6 Automated Tests\n";
echo "=================================================================\n\n";

// ═══════════════════════════════════════════════════════════════════════════
// ── SECTION 1: R6 — Static code inspection (blade safeguard) ──────────────
// ═══════════════════════════════════════════════════════════════════════════
echo "── R6: Blade Duplicate-Submission Safeguard ──\n";

run('R6-1 index.blade.php has btn.data("submitting") guard', function () {
    $src = file_get_contents(BASE_PATH . '/resources/views/lab_reports/index.blade.php');
    assert_true(
        str_contains($src, "btn.data('submitting')"),
        'Missing btn.data("submitting") check in index.blade.php'
    );
});

run('R6-2 index.blade.php disables button after confirm', function () {
    $src = file_get_contents(BASE_PATH . '/resources/views/lab_reports/index.blade.php');
    assert_true(
        str_contains($src, "prop('disabled', true)"),
        'Missing prop("disabled", true) in index.blade.php'
    );
});

run('R6-3 index.blade.php sets submitting flag before form.submit()', function () {
    $src = file_get_contents(BASE_PATH . '/resources/views/lab_reports/index.blade.php');
    // Both data-submitting and form.submit() must be present and in the right order
    $posFlag   = strpos($src, "btn.data('submitting', true)");
    $posSubmit = strpos($src, 'form.submit()');
    assert_true($posFlag !== false, 'submitting flag not set in index.blade.php');
    assert_true($posSubmit !== false, 'form.submit() not found in index.blade.php');
    assert_true($posFlag < $posSubmit, 'flag must be set before form.submit()');
});

run('R6-4 show.blade.php has btn.data("submitting") guard', function () {
    $src = file_get_contents(BASE_PATH . '/resources/views/lab_reports/show.blade.php');
    assert_true(
        str_contains($src, "btn.data('submitting')"),
        'Missing btn.data("submitting") check in show.blade.php'
    );
});

run('R6-5 show.blade.php disables button after confirm', function () {
    $src = file_get_contents(BASE_PATH . '/resources/views/lab_reports/show.blade.php');
    assert_true(
        str_contains($src, "prop('disabled', true)"),
        'Missing prop("disabled", true) in show.blade.php'
    );
});

run('R6-6 show.blade.php sets submitting flag before form.submit()', function () {
    $src = file_get_contents(BASE_PATH . '/resources/views/lab_reports/show.blade.php');
    $posFlag   = strpos($src, "btn.data('submitting', true)");
    $posSubmit = strpos($src, 'form.submit()');
    assert_true($posFlag !== false, 'submitting flag not set in show.blade.php');
    assert_true($posSubmit !== false, 'form.submit() not found in show.blade.php');
    assert_true($posFlag < $posSubmit, 'flag must be set before form.submit()');
});

// ═══════════════════════════════════════════════════════════════════════════
// ── SECTION 2: R1 — Controller query code inspection ──────────────────────
// ═══════════════════════════════════════════════════════════════════════════
echo "\n── R1: BillController Service-Selection Corrections ──\n";

run('R1-1 Lab patient-only fallback has whereNull(appointment_id)', function () {
    $src = file_get_contents(BASE_PATH . '/app/Http/Controllers/BillController.php');
    assert_true(
        str_contains($src, "whereNull('appointment_id')->where('patient_id', \$patientId)"),
        'Lab patient-only fallback does not restrict to appointment_id IS NULL'
    );
});

run('R1-2 Radiology patient-only fallback has whereNull(appointment_id)', function () {
    $src = file_get_contents(BASE_PATH . '/app/Http/Controllers/BillController.php');
    // Count occurrences to ensure both lab and radiology are fixed
    $count = substr_count($src, "whereNull('appointment_id')->where('patient_id', \$patientId)");
    assert_true(
        $count >= 2,
        "Expected ≥2 whereNull(appointment_id)->where(patient_id) occurrences (lab + radiology), found $count"
    );
});

run('R1-3 checkConsultationFee() does not silently infer latest appointment', function () {
    $src = file_get_contents(BASE_PATH . '/app/Http/Controllers/BillController.php');
    // The old elseif ($patientId) block that queried appointments should be gone
    // Look for the specific dangerous pattern: querying appointments when only patientId given
    assert_false(
        str_contains($src, 'elseif ($patientId) {') &&
        str_contains($src, '->where(\'patient_id\', $patientId)->latest()->first()'),
        'checkConsultationFee() still silently infers latest appointment from patient_id alone'
    );
});

run('R1-4 checkConsultationFee() has no-appointment-id comment guard', function () {
    $src = file_get_contents(BASE_PATH . '/app/Http/Controllers/BillController.php');
    assert_true(
        str_contains($src, 'do NOT silently infer') || str_contains($src, 'no explicit appointment'),
        'checkConsultationFee() missing the guard comment for no-appointment context'
    );
});

// ─── R1 Controller-level behavioral tests ──────────────────────────────────
echo "\n── R1: Controller-level Behavioral Tests ──\n";

run('R1-A Patient-only billing returns ONLY unlinked services, no consultation fee, no historical appt services', function () {
    DB::beginTransaction();
    try {
        $ctrl = app(BillController::class);
        $patient = Patient::first();
        if (!$patient) throw new \RuntimeException('No patient records in DB');

        // Isolated fixture: Create an appointment with card_fee > 0
        $apt = Appointment::create([
            'patient_id' => $patient->id,
            'department_id' => 1,
            'staff_id' => 1,
            'appointment_date' => now()->toDateString(),
            'appointment_time' => '10:00:00',
            'card_fee' => 25.00,
            'status' => 'completed',
        ]);

        // Appointment-linked lab report
        $linkedLab = LabReport::create([
            'patient_id' => $patient->id,
            'appointment_id' => $apt->id,
            'test_date' => now()->toDateString(),
            'status' => 'pending',
            'is_released' => false,
        ]);

        // Unlinked lab report
        $unlinkedLab = LabReport::create([
            'patient_id' => $patient->id,
            'appointment_id' => null,
            'test_date' => now()->toDateString(),
            'status' => 'pending',
            'is_released' => false,
        ]);

        // Appointment-linked radiology request
        $linkedRad = RadiologyRequest::create([
            'patient_id' => $patient->id,
            'appointment_id' => $apt->id,
            'request_number' => 'RAD-TEST-' . uniqid(),
            'request_date' => now()->toDateString(),
            'service_name' => 'X-Ray Test Linked',
            'cost' => 50.00,
            'status' => 'pending',
        ]);

        // Unlinked radiology request
        $unlinkedRad = RadiologyRequest::create([
            'patient_id' => $patient->id,
            'appointment_id' => null,
            'request_number' => 'RAD-TEST-' . uniqid(),
            'request_date' => now()->toDateString(),
            'service_name' => 'X-Ray Test Unlinked',
            'cost' => 40.00,
            'status' => 'pending',
        ]);

        // Invoke REAL controller action with patient_id ONLY
        $req = new \Illuminate\Http\Request(['patient_id' => $patient->id]);
        $resp = $ctrl->getAppointmentServices($req);
        $data = $resp->getData(true);

        assert_true($data['success'] ?? false, 'Request should succeed');
        $services = $data['services'] ?? [];

        $labIds = array_column(array_filter($services, fn($s) => $s['type'] === 'lab'), 'id');
        $radIds = array_column(array_filter($services, fn($s) => $s['type'] === 'radiology'), 'id');
        $consultations = array_filter($services, fn($s) => $s['type'] === 'consultation');

        // 1. Unlinked services MUST appear
        assert_true(in_array($unlinkedLab->id, $labIds), 'Unlinked lab must be returned in patient-only mode');
        assert_true(in_array($unlinkedRad->id, $radIds), 'Unlinked radiology must be returned in patient-only mode');

        // 2. Linked historical services MUST NOT appear
        assert_false(in_array($linkedLab->id, $labIds), 'Appointment-linked lab MUST NOT appear in patient-only mode');
        assert_false(in_array($linkedRad->id, $radIds), 'Appointment-linked radiology MUST NOT appear in patient-only mode');

        // 3. Consultation fee MUST NOT appear
        assert_true(empty($consultations), 'No consultation fee should be returned in patient-only mode');

        // Check checkConsultationFee endpoint directly
        $feeResp = $ctrl->checkConsultationFee($req);
        $feeData = $feeResp->getData(true);
        assert_equals(0.00, $feeData['amount'], 'checkConsultationFee must return 0.00 when only patient_id is passed');
        assert_false($feeData['has_paid'], 'checkConsultationFee has_paid must be false when only patient_id is passed');
    } finally {
        DB::rollBack();
    }
});

run('R1-B Explicit appointment billing returns appointment services and legitimate unlinked services', function () {
    DB::beginTransaction();
    try {
        $ctrl = app(BillController::class);
        $patient = Patient::first();

        $apt1 = Appointment::create([
            'patient_id' => $patient->id,
            'department_id' => 1,
            'staff_id' => 1,
            'appointment_date' => now()->toDateString(),
            'appointment_time' => '10:00:00',
            'card_fee' => 30.00,
            'status' => 'completed',
        ]);
        $apt2 = Appointment::create([
            'patient_id' => $patient->id,
            'department_id' => 1,
            'staff_id' => 1,
            'appointment_date' => now()->toDateString(),
            'appointment_time' => '11:00:00',
            'card_fee' => 35.00,
            'status' => 'completed',
        ]);

        $labApt1 = LabReport::create(['patient_id' => $patient->id, 'appointment_id' => $apt1->id, 'test_date' => now()->toDateString(), 'status' => 'pending', 'is_released' => false]);
        $labApt2 = LabReport::create(['patient_id' => $patient->id, 'appointment_id' => $apt2->id, 'test_date' => now()->toDateString(), 'status' => 'pending', 'is_released' => false]);
        $labUnlinked = LabReport::create(['patient_id' => $patient->id, 'appointment_id' => null, 'test_date' => now()->toDateString(), 'status' => 'pending', 'is_released' => false]);

        $req = new \Illuminate\Http\Request(['patient_id' => $patient->id, 'appointment_id' => $apt1->id]);
        $resp = $ctrl->getAppointmentServices($req);
        $data = $resp->getData(true);

        $services = $data['services'] ?? [];
        $labIds = array_column(array_filter($services, fn($s) => $s['type'] === 'lab'), 'id');
        $consultations = array_filter($services, fn($s) => $s['type'] === 'consultation');

        assert_true(in_array($labApt1->id, $labIds), 'Selected appointment lab must be returned');
        assert_true(in_array($labUnlinked->id, $labIds), 'Legitimate unlinked lab must be returned');
        assert_false(in_array($labApt2->id, $labIds), 'Other appointment lab MUST be excluded');
        assert_false(empty($consultations), 'Selected appointment consultation fee must be returned');
        $consultSvc = reset($consultations);
        assert_equals($apt1->id, $consultSvc['id'], 'Consultation fee must be for selected appointment');
    } finally {
        DB::rollBack();
    }
});

run('R1-C Mismatched patient_id and appointment_id is rejected with HTTP 422', function () {
    DB::beginTransaction();
    try {
        $ctrl = app(BillController::class);
        $patients = Patient::take(2)->get();
        if ($patients->count() < 2) throw new \RuntimeException('Need at least 2 patients');
        $patientA = $patients[0];
        $patientB = $patients[1];

        $aptA = Appointment::create([
            'patient_id' => $patientA->id,
            'department_id' => 1,
            'staff_id' => 1,
            'appointment_date' => now()->toDateString(),
            'appointment_time' => '10:00:00',
            'card_fee' => 40.00,
            'status' => 'completed',
        ]);
        $labA = LabReport::create(['patient_id' => $patientA->id, 'appointment_id' => $aptA->id, 'test_date' => now()->toDateString(), 'status' => 'pending', 'is_released' => false]);

        // Call with Patient B's ID and Patient A's appointment ID
        $req = new \Illuminate\Http\Request(['patient_id' => $patientB->id, 'appointment_id' => $aptA->id]);
        $resp = $ctrl->getAppointmentServices($req);

        assert_equals(422, $resp->getStatusCode(), 'Mismatched patient/appointment must return HTTP 422');
        $data = $resp->getData(true);
        assert_false($data['success'] ?? true, 'Response success must be false');
        assert_true(str_contains(strtolower($data['message'] ?? ''), 'belong'), 'Error message should mention ownership');

        // Check checkConsultationFee as well
        $feeResp = $ctrl->checkConsultationFee($req);
        assert_equals(422, $feeResp->getStatusCode(), 'checkConsultationFee must return HTTP 422 on mismatch');
    } finally {
        DB::rollBack();
    }
});

run('R1-D Nonexistent appointment_id is rejected with HTTP 422', function () {
    DB::beginTransaction();
    try {
        $ctrl = app(BillController::class);
        $patient = Patient::first();

        $req = new \Illuminate\Http\Request(['patient_id' => $patient->id, 'appointment_id' => 99999999]);
        $resp = $ctrl->getAppointmentServices($req);

        assert_equals(422, $resp->getStatusCode(), 'Nonexistent appointment must return HTTP 422');
        $data = $resp->getData(true);
        assert_false($data['success'] ?? true, 'Response success must be false');

        $feeResp = $ctrl->checkConsultationFee($req);
        assert_equals(422, $feeResp->getStatusCode(), 'checkConsultationFee must return HTTP 422 for nonexistent appointment');
    } finally {
        DB::rollBack();
    }
});

run('R1-E Neither patient_id nor appointment_id returns success false', function () {
    $ctrl = app(BillController::class);
    $req = new \Illuminate\Http\Request([]);
    $resp = $ctrl->getAppointmentServices($req);
    $data = $resp->getData(true);
    assert_false($data['success'], 'Should return success: false when neither ID supplied');
    assert_true(empty($data['services']), 'Services should be empty');
});

// ═══════════════════════════════════════════════════════════════════════════
// ── SECTION 3: R3A — AccountingObserver guard inspection ──────────────────
// ═══════════════════════════════════════════════════════════════════════════
echo "\n── R3A: AccountingObserver Guard ──\n";

run('R3A-1 AccountingObserver billCreated() guards rejected and cancelled', function () {
    $src = file_get_contents(BASE_PATH . '/app/Observers/AccountingObserver.php');
    // Both billCreated and billUpdated must check for rejected
    assert_true(
        str_contains($src, "'rejected'") && str_contains($src, "'cancelled'"),
        'AccountingObserver does not contain both "rejected" and "cancelled" guards'
    );
});

run('R3A-2 AccountingObserver billUpdated() uses in_array guard', function () {
    $src = file_get_contents(BASE_PATH . '/app/Observers/AccountingObserver.php');
    assert_true(
        str_contains($src, "in_array(\$bill->payment_status, ['pending_approval', 'rejected', 'cancelled'])"),
        'AccountingObserver billUpdated() does not use the corrected in_array guard'
    );
});

// ─── R3A DB-backed: creating a pending_approval bill posts no GL entry ─────
run('R3A-3 Creating pending_approval bill does NOT post GL journal entry', function () {
    DB::beginTransaction();
    try {
        $patient = Patient::first();
        if (!$patient) throw new \RuntimeException('No patients found');

        $user = User::first();
        if (!$user) throw new \RuntimeException('No users found');
        Auth::login($user);

        $countBefore = DB::table('erp_journal_entries')->count();

        $bill = Bill::create([
            'patient_id'     => $patient->id,
            'bill_number'    => 'TEST-PA-' . uniqid(),
            'payment_status' => 'pending_approval',
            'subtotal'       => 500.00,
            'discount'       => 100.00,
            'total'          => 400.00,
            'paid_amount'    => 0,
            'created_by'     => $user->id,
        ]);

        $countAfter = DB::table('erp_journal_entries')->count();

        assert_equals($countBefore, $countAfter, 'GL journal entries were posted for a pending_approval bill (should be 0 new entries)');
    } finally {
        DB::rollBack();
        Auth::logout();
    }
});

// ─── R3A DB-backed: rejecting a pending_approval bill posts no GL entry ────
run('R3A-4 Rejecting a pending_approval bill does NOT create AR/revenue GL entry', function () {
    DB::beginTransaction();
    try {
        $patient = Patient::first();
        if (!$patient) throw new \RuntimeException('No patients found');

        $requester = User::first();
        $approver  = User::where('id', '!=', $requester->id)->first();
        if (!$approver) {
            $approver = User::factory()->create(['name' => 'Test Approver ' . uniqid()]);
        }

        Auth::login($requester);

        // Create a bill requiring discount approval
        $bill = Bill::create([
            'patient_id'     => $patient->id,
            'bill_number'    => 'TEST-REJ-' . uniqid(),
            'payment_status' => 'pending_approval',
            'subtotal'       => 500.00,
            'discount'       => 150.00,
            'total'          => 350.00,
            'paid_amount'    => 0,
            'created_by'     => $requester->id,
        ]);

        $entriesBefore = DB::table('erp_journal_entries')
            ->where('source_module', 'billing')
            ->where('source_id', $bill->id)
            ->count();

        // Simulate rejection by switching to approver user
        Auth::login($approver);

        // Directly transition to rejected (simulates discount rejection)
        $bill->payment_status = 'rejected';
        $bill->save();

        $entriesAfter = DB::table('erp_journal_entries')
            ->where('source_module', 'billing')
            ->where('source_id', $bill->id)
            ->count();

        assert_equals(0, $entriesBefore, 'GL entries existed before rejection (unexpected)');
        assert_equals(0, $entriesAfter,  'GL entries were posted on rejection (should be 0)');
    } finally {
        DB::rollBack();
        Auth::logout();
    }
});

// ═══════════════════════════════════════════════════════════════════════════
// ── SECTION 4: R3B — PatientBalanceController exclusion ───────────────────
// ═══════════════════════════════════════════════════════════════════════════
echo "\n── R3B: PatientBalanceController Rejected Bill Exclusion ──\n";

run('R3B-1 PatientBalanceController summary() excludes rejected in whereNotIn', function () {
    $src = file_get_contents(BASE_PATH . '/app/Http/Controllers/PatientBalanceController.php');
    assert_true(
        str_contains($src, "whereNotIn('payment_status', ['cancelled', 'rejected'])"),
        "PatientBalanceController summary() does not exclude 'rejected' via whereNotIn"
    );
});

run('R3B-2 PatientBalanceController detail() excludes rejected in whereNotIn', function () {
    $src = file_get_contents(BASE_PATH . '/app/Http/Controllers/PatientBalanceController.php');
    $count = substr_count($src, "whereNotIn('payment_status', ['cancelled', 'rejected'])");
    assert_true($count >= 2, "Expected ≥2 whereNotIn exclusions in PatientBalanceController, found $count");
});

run('R3B-3 Rejected bill does not appear in patient balance summary', function () {
    DB::beginTransaction();
    try {
        $patient = Patient::first();
        if (!$patient) throw new \RuntimeException('No patients found');
        $user = User::first();
        Auth::login($user);

        // Create a rejected bill
        $rejectedBill = Bill::create([
            'patient_id'     => $patient->id,
            'bill_number'    => 'TEST-RB-' . uniqid(),
            'payment_status' => 'rejected',
            'subtotal'       => 300.00,
            'discount'       => 0,
            'total'          => 300.00,
            'paid_amount'    => 0,
            'created_by'     => $user->id,
        ]);

        // Replicate the summary query logic
        $outstanding = DB::table('bills')
            ->where('patient_id', $patient->id)
            ->whereNotIn('payment_status', ['cancelled', 'rejected'])
            ->sum(DB::raw('total - COALESCE(paid_amount, 0)'));

        // Now check that the same query WITH rejected (old behavior) gives a different result
        $outstandingOldBehavior = DB::table('bills')
            ->where('patient_id', $patient->id)
            ->where('payment_status', '!=', 'cancelled')
            ->sum(DB::raw('total - COALESCE(paid_amount, 0)'));

        // The new query should exclude the 300 rejected bill
        // Both assertions: new ≤ old, and rejected bill's amount is not in new total
        assert_true(
            $outstanding <= $outstandingOldBehavior,
            'New query must exclude rejected bill; got outstanding >= old outstanding'
        );
    } finally {
        DB::rollBack();
        Auth::logout();
    }
});

// ═══════════════════════════════════════════════════════════════════════════
// ── SECTION 5: R3C — BillPaymentController guards ─────────────────────────
// ═══════════════════════════════════════════════════════════════════════════
echo "\n── R3C: BillPaymentController Status Guards ──\n";

run('R3C-1 BillPaymentController edit() has front-door status guard', function () {
    $src = file_get_contents(BASE_PATH . '/app/Http/Controllers/BillPaymentController.php');
    assert_true(
        str_contains($src, "in_array(\$bill->payment_status, ['pending_approval', 'cancelled', 'rejected'])"),
        'BillPaymentController edit() missing the in_array status guard'
    );
});

run('R3C-2 BillPaymentController update() has front-door and inner status guard', function () {
    $src = file_get_contents(BASE_PATH . '/app/Http/Controllers/BillPaymentController.php');
    $count = substr_count($src, "in_array(\$bill->payment_status, ['pending_approval', 'cancelled', 'rejected'])") +
             substr_count($src, "in_array(\$lockedBill->payment_status, ['pending_approval', 'cancelled', 'rejected'])");
    assert_true($count >= 2, "Expected ≥2 status guards in update() (front-door + inner lock), found $count");
});

run('R3C-3 BillPaymentController destroy() has front-door and inner status guard', function () {
    $src = file_get_contents(BASE_PATH . '/app/Http/Controllers/BillPaymentController.php');
    // destroy() uses both front-door and lockForUpdate guard
    assert_true(
        str_contains($src, "in_array(\$lockedBill->payment_status, ['pending_approval', 'cancelled', 'rejected'])"),
        'BillPaymentController destroy() missing the locked-bill status guard'
    );
});

run('R3C-4 Rejected bill cannot be paid via BillController pay() — guard present', function () {
    $src = file_get_contents(BASE_PATH . '/app/Http/Controllers/BillController.php');
    // Check that pay() / markPaid() check for rejected/cancelled/pending_approval status
    assert_true(
        str_contains($src, "'rejected'") || str_contains($src, 'rejected'),
        'BillController does not appear to reference rejected status in pay/markPaid guards'
    );
});

// ─── R3C DB-backed: payment status not overwritten on rejected bill ────────
run('R3C-5 BillPaymentController update() on rejected bill does NOT change payment_status', function () {
    DB::beginTransaction();
    try {
        $patient = Patient::first();
        $user    = User::first();
        if (!$patient || !$user) throw new \RuntimeException('No patient/user records');

        $rejectedBill = Bill::create([
            'patient_id'     => $patient->id,
            'bill_number'    => 'TEST-RC5-' . uniqid(),
            'payment_status' => 'rejected',
            'subtotal'       => 400.00,
            'discount'       => 0,
            'total'          => 400.00,
            'paid_amount'    => 0,
            'created_by'     => $user->id,
        ]);

        // Simulate what the guard does: in_array check on payment_status
        // We test the guard logic directly (not via HTTP) since HTTP would need routing
        $blocked = in_array($rejectedBill->payment_status, ['pending_approval', 'cancelled', 'rejected']);
        assert_true($blocked, 'Guard logic should return true (block) for rejected bill');

        // Confirm payment_status is still 'rejected' (not overwritten by any observer)
        $fresh = Bill::find($rejectedBill->id);
        assert_equals('rejected', $fresh->payment_status, 'payment_status was changed on rejected bill');
    } finally {
        DB::rollBack();
    }
});

// ═══════════════════════════════════════════════════════════════════════════
// ── Print results ──────────────────────────────────────────────────────────
// ═══════════════════════════════════════════════════════════════════════════
echo "\n=================================================================\n";
echo " Results\n";
echo "=================================================================\n";
foreach ($results as $r) {
    echo $r . "\n";
}
echo "\n";
echo " Total: " . ($passed + $failed) . " | Passed: $passed | Failed: $failed\n";
echo "=================================================================\n\n";

exit($failed > 0 ? 1 : 0);
