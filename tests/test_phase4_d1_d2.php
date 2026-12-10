<?php

/**
 * Automated Test Suite: HMS Phase 4 — D1 (Patient Data Privacy) & D2 (Ownership Validation)
 *
 * Tests:
 * D1: getPatientAppointments() AJAX endpoint returns only the requested patient's
 *     confirmed/completed appointments with no cross-patient data.
 * D2: BillController::store() and update() reject mismatched patient_id/appointment_id
 *     combinations, ineligible appointment statuses, and nonexistent appointment IDs.
 *
 * Run: C:\xampp\php\php.exe tests\test_phase4_d1_d2.php
 */

require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$request = Illuminate\Http\Request::create('/');
$app->instance('request', $request);

use Illuminate\Support\Facades\DB;
use App\Models\User;
use App\Models\Patient;
use App\Models\Appointment;
use App\Models\Bill;
use App\Models\Account;
use App\Models\AccountTransaction;
use App\Models\ErpJournalEntry;
use App\Http\Controllers\BillController;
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

function test_fail(string $label, string $detail = ''): void {
    global $passed, $failed;
    echo "  [FAIL] $label" . ($detail ? " ($detail)" : '') . "\n";
    $failed++;
}

// ─────────────────────────────────────────────────────────────────────────────
// BOOTSTRAP: Shared fixtures — created inside a transaction and rolled back.
// ─────────────────────────────────────────────────────────────────────────────
DB::beginTransaction();

try {
    // ── Shared auth user (accountant — has billing write access) ──────────────
    $authUser = User::where('role', 'accountant')->first()
             ?? User::where('role', 'admin')->first()
             ?? User::first();
    auth()->setUser($authUser);

    // ── Payment Account ───────────────────────────────────────────────────────
    $cashAccount = Account::where('type', 'asset')->where('is_coa_only', false)->first();
    if (!$cashAccount) {
        $cashAccount = Account::where('type', 'asset')->first();
    }

    // ── Patients ──────────────────────────────────────────────────────────────
    $patientA = Patient::create([
        'first_name' => 'D1D2TestPatientA',
        'phone'      => '0700000001',
        'gender'     => 'Male',
    ]);
    $patientB = Patient::create([
        'first_name' => 'D1D2TestPatientB',
        'phone'      => '0700000002',
        'gender'     => 'Female',
    ]);

    // ── Staff / Department for Appointment ───────────────────────────────────
    $staff      = DB::table('staff')->first();
    $department = DB::table('departments')->first();
    $staffId    = $staff      ? $staff->id      : null;
    $deptId     = $department ? $department->id : null;

    // ── Appointments with various statuses ───────────────────────────────────
    $makeApt = function(int $patientId, string $status) use ($staffId, $deptId): Appointment {
        return Appointment::create([
            'patient_id'       => $patientId,
            'appointment_date' => now()->toDateString(),
            'status'           => $status,
            'staff_id'         => $staffId,
            'department_id'    => $deptId,
        ]);
    };

    $aptA_confirmed  = $makeApt($patientA->id, 'confirmed');
    $aptA_completed  = $makeApt($patientA->id, 'completed');
    $aptA_pending    = $makeApt($patientA->id, 'pending');
    $aptA_cancelled  = $makeApt($patientA->id, 'cancelled');
    $aptB_confirmed  = $makeApt($patientB->id, 'confirmed');

    // ─────────────────────────────────────────────────────────────────────────
    // D1 TESTS — getPatientAppointments() AJAX endpoint
    // ─────────────────────────────────────────────────────────────────────────
    echo "\n── D1: getPatientAppointments() endpoint ────────────────────────────────\n";

    $ctrl = new BillController();

    // D1-01: No patient_id → empty array
    $resp = $ctrl->getPatientAppointments(Request::create('/'));
    $data = json_decode($resp->getContent(), true);
    test_ok('D1-01. No patient_id returns empty array', $data === []);

    // D1-02: Invalid patient_id → 422
    $resp = $ctrl->getPatientAppointments(Request::create('/', 'GET', ['patient_id' => 99999999]));
    test_ok('D1-02. Nonexistent patient_id returns 422', $resp->getStatusCode() === 422);

    // D1-03: Patient A returns only their own confirmed/completed appointments
    $resp = $ctrl->getPatientAppointments(Request::create('/', 'GET', ['patient_id' => $patientA->id]));
    $data = json_decode($resp->getContent(), true);
    $returnedIds = array_column($data, 'id');
    test_ok('D1-03. Patient A confirmed appointment is in response',
        in_array($aptA_confirmed->id, $returnedIds));
    test_ok('D1-04. Patient A completed appointment is in response',
        in_array($aptA_completed->id, $returnedIds));

    // D1-05: Pending appointment excluded
    test_ok('D1-05. Patient A pending appointment is excluded from AJAX response',
        !in_array($aptA_pending->id, $returnedIds));

    // D1-06: Cancelled appointment excluded
    test_ok('D1-06. Patient A cancelled appointment is excluded from AJAX response',
        !in_array($aptA_cancelled->id, $returnedIds));

    // D1-07: Patient B appointment not in Patient A response
    test_ok('D1-07. Patient B appointment not in Patient A response',
        !in_array($aptB_confirmed->id, $returnedIds));

    // D1-08: Response fields — no patient name, only id/patient_id/appointment_date/status/label
    $allowedKeys = ['id', 'patient_id', 'appointment_date', 'status', 'label'];
    $extraKeys   = [];
    foreach ($data as $row) {
        foreach (array_keys($row) as $k) {
            if (!in_array($k, $allowedKeys)) $extraKeys[] = $k;
        }
    }
    test_ok('D1-08. AJAX response contains no extra patient-identifying fields (no first_name/last_name)',
        !in_array('first_name', array_keys($data[0] ?? [])) &&
        !in_array('last_name',  array_keys($data[0] ?? [])));

    // D1-09: Patient B → only their own confirmed/completed appointments
    $respB = $ctrl->getPatientAppointments(Request::create('/', 'GET', ['patient_id' => $patientB->id]));
    $dataB = json_decode($respB->getContent(), true);
    $idsB  = array_column($dataB, 'id');
    test_ok('D1-09. Patient B confirmed appointment returned for Patient B',
        in_array($aptB_confirmed->id, $idsB));
    test_ok('D1-10. Patient A appointments not returned for Patient B query',
        !in_array($aptA_confirmed->id, $idsB) && !in_array($aptA_completed->id, $idsB));

    // D1-11: Response contains patient_id (needed for JS data-patient-id), not patient name
    $firstRow = $data[0] ?? null;
    test_ok('D1-11. Response row contains patient_id field for JS data attribute',
        $firstRow !== null && isset($firstRow['patient_id']));
    test_ok('D1-12. Response row label contains APT- prefix, not patient name',
        $firstRow !== null && str_starts_with($firstRow['label'], 'APT-'));

    // ─────────────────────────────────────────────────────────────────────────
    // D1-HTML: Verify create() controller no longer passes $appointments to view
    // ─────────────────────────────────────────────────────────────────────────
    echo "\n── D1: Controller HTML rendering inspection ─────────────────────────────\n";

    // The create() controller must not pass a system-wide $appointments collection to the view.
    // We verify by calling create() and inspecting the view data.
    $createRequest = Request::create('/bills/create', 'GET', []);
    $app->instance('request', $createRequest);
    auth()->setUser($authUser);
    $viewResponse = $ctrl->create($createRequest);

    // Check the view data — $appointments should NOT exist
    $viewData = $viewResponse instanceof \Illuminate\View\View
        ? $viewResponse->getData()
        : [];

    test_ok('D1-13. create() does not pass system-wide $appointments to view',
        !array_key_exists('appointments', $viewData));
    test_ok('D1-14. create() passes $patients, $accounts, $admissions (normal view data intact)',
        array_key_exists('patients', $viewData) && array_key_exists('accounts', $viewData));

    // edit() must not pass system-wide $appointments — only $linkedAppointment
    // Create an existing bill linked to Patient A's confirmed appointment to test edit()
    $billForEdit = Bill::create([
        'patient_id'     => $patientA->id,
        'appointment_id' => $aptA_confirmed->id,
        'bill_number'    => Bill::generateBillNumber(),
        'bill_date'      => now()->toDateString(),
        'amount'         => 100.00,
        'discount'       => 0,
        'tax'            => 0,
        'total'          => 100.00,
        'payment_status' => 'unpaid',
        'paid_amount'    => 0,
    ]);

    $editResponse = $ctrl->edit($billForEdit);
    $editData = $editResponse instanceof \Illuminate\View\View
        ? $editResponse->getData()
        : [];

    test_ok('D1-15. edit() does not pass system-wide $appointments to view',
        !array_key_exists('appointments', $editData));
    test_ok('D1-16. edit() passes $linkedAppointment for the bill\'s own appointment',
        array_key_exists('linkedAppointment', $editData));
    test_ok('D1-17. edit() $linkedAppointment matches bill\'s appointment_id',
        isset($editData['linkedAppointment']) &&
        $editData['linkedAppointment'] !== null &&
        (int)$editData['linkedAppointment']->id === (int)$aptA_confirmed->id);
    test_ok('D1-18. edit() bill with no appointment has null $linkedAppointment',
        (function() use ($ctrl, $patientA) {
            $billNoApt = Bill::create([
                'patient_id'     => $patientA->id,
                'appointment_id' => null,
                'bill_number'    => Bill::generateBillNumber(),
                'bill_date'      => now()->toDateString(),
                'amount'         => 50.00, 'discount' => 0, 'tax' => 0, 'total' => 50.00,
                'payment_status' => 'unpaid', 'paid_amount' => 0,
            ]);
            $r = $ctrl->edit($billNoApt);
            $d = $r instanceof \Illuminate\View\View ? $r->getData() : [];
            return array_key_exists('linkedAppointment', $d) && $d['linkedAppointment'] === null;
        })());

    // ─────────────────────────────────────────────────────────────────────────
    // D2 TESTS — store() and update() ownership + status validation
    // ─────────────────────────────────────────────────────────────────────────
    echo "\n── D2: store() ownership validation ─────────────────────────────────────\n";

    // Helper: minimal valid store request data
    $baseStoreData = [
        'bill_date'      => now()->toDateString(),
        'amount'         => 200.00,
        'discount'       => 0,
        'tax'            => 0,
        'payment_status' => 'unpaid',
        'paid_amount'    => 0,
    ];

    // D2-01: Patient A + Patient A's confirmed appointment → accepted (no ownership exception)
    $capturedStoreException = null;
    try {
        $storeReq = Request::create('/bills', 'POST', array_merge($baseStoreData, [
            'patient_id'     => $patientA->id,
            'appointment_id' => $aptA_confirmed->id,
        ]));
        auth()->setUser($authUser);
        $app->instance('request', $storeReq);
        $resp = $ctrl->store($storeReq);
        // No exception means ownership check passed. Status 302 (redirect) = success.
        test_ok('D2-01. Patient A + Patient A appointment accepted (redirects, no ownership error)',
            $resp->getStatusCode() === 302 || $resp->getStatusCode() === 200);
    } catch (\Illuminate\Validation\ValidationException $e) {
        $msgs = implode('; ', array_merge(...array_values($e->errors())));
        // If it's another validation error (e.g. account), that's not our concern — ownership passed.
        $isOwnershipError = str_contains($msgs, 'does not belong') || str_contains($msgs, 'ineligible');
        test_ok('D2-01. Patient A + Patient A appointment accepted (no ownership error)',
            !$isOwnershipError, $msgs);
    } catch (\Throwable $e) {
        test_fail('D2-01. Unexpected exception', $e->getMessage());
    }

    // D2-02: Patient A + Patient B appointment → rejected with 422
    $caughtOwnershipError = false;
    try {
        $storeReq = Request::create('/bills', 'POST', array_merge($baseStoreData, [
            'patient_id'     => $patientA->id,
            'appointment_id' => $aptB_confirmed->id,
        ]));
        auth()->setUser($authUser);
        $app->instance('request', $storeReq);
        $ctrl->store($storeReq);
        test_fail('D2-02. Expected 422 for cross-patient store() — but no exception thrown');
    } catch (\Illuminate\Validation\ValidationException $e) {
        $msgs = implode(' ', array_merge(...array_values($e->errors())));
        $caughtOwnershipError = str_contains($msgs, 'does not belong');
        test_ok('D2-02. Patient A + Patient B appointment rejected with ownership error',
            $caughtOwnershipError, $msgs);
    } catch (\Throwable $e) {
        test_fail('D2-02. Wrong exception type: ' . get_class($e), $e->getMessage());
    }

    // D2-03: Patient A + nonexistent appointment ID → rejected
    try {
        $storeReq = Request::create('/bills', 'POST', array_merge($baseStoreData, [
            'patient_id'     => $patientA->id,
            'appointment_id' => 99999999,
        ]));
        auth()->setUser($authUser);
        $app->instance('request', $storeReq);
        $ctrl->store($storeReq);
        test_fail('D2-03. Expected rejection for nonexistent appointment_id');
    } catch (\Illuminate\Validation\ValidationException $e) {
        $msgs = implode(' ', array_merge(...array_values($e->errors())));
        // Laravel's exists: rule or our ownership check both reject
        test_ok('D2-03. Nonexistent appointment_id rejected', true, 'Exception: ' . $msgs);
    } catch (\Throwable $e) {
        test_fail('D2-03. Wrong exception type: ' . get_class($e), $e->getMessage());
    }

    // D2-04: Patient-only bill (no appointment_id) → accepted as before
    try {
        $storeReq = Request::create('/bills', 'POST', array_merge($baseStoreData, [
            'patient_id'     => $patientA->id,
            'appointment_id' => '',  // explicitly empty
        ]));
        auth()->setUser($authUser);
        $app->instance('request', $storeReq);
        $resp = $ctrl->store($storeReq);
        test_ok('D2-04. Patient-only bill (no appointment_id) accepted (no ownership error)',
            $resp->getStatusCode() === 302 || $resp->getStatusCode() === 200);
    } catch (\Illuminate\Validation\ValidationException $e) {
        $msgs = implode(' ', array_merge(...array_values($e->errors())));
        $isOwnershipError = str_contains($msgs, 'does not belong') || str_contains($msgs, 'ineligible');
        test_ok('D2-04. Patient-only bill accepted (no ownership error)', !$isOwnershipError, $msgs);
    } catch (\Throwable $e) {
        test_fail('D2-04. Unexpected exception', $e->getMessage());
    }

    // D2-05: Ineligible appointment status (pending) → rejected
    try {
        $storeReq = Request::create('/bills', 'POST', array_merge($baseStoreData, [
            'patient_id'     => $patientA->id,
            'appointment_id' => $aptA_pending->id,
        ]));
        auth()->setUser($authUser);
        $app->instance('request', $storeReq);
        $ctrl->store($storeReq);
        test_fail('D2-05. Expected rejection for pending appointment status');
    } catch (\Illuminate\Validation\ValidationException $e) {
        $msgs = implode(' ', array_merge(...array_values($e->errors())));
        $isStatusError = str_contains($msgs, 'confirmed or completed') || str_contains($msgs, 'ineligible');
        test_ok('D2-05. Pending appointment status rejected', $isStatusError, $msgs);
    } catch (\Throwable $e) {
        test_fail('D2-05. Wrong exception type: ' . get_class($e), $e->getMessage());
    }

    // D2-06: Ineligible appointment status (cancelled) → rejected by exists: rule
    try {
        $storeReq = Request::create('/bills', 'POST', array_merge($baseStoreData, [
            'patient_id'     => $patientA->id,
            'appointment_id' => $aptA_cancelled->id,
        ]));
        auth()->setUser($authUser);
        $app->instance('request', $storeReq);
        $ctrl->store($storeReq);
        // Cancelled appointment: our D2 check still runs (exists: passes, ownership passes, status fails)
        test_fail('D2-06. Expected rejection for cancelled appointment');
    } catch (\Illuminate\Validation\ValidationException $e) {
        $msgs = implode(' ', array_merge(...array_values($e->errors())));
        test_ok('D2-06. Cancelled appointment rejected', true, $msgs);
    } catch (\Throwable $e) {
        test_fail('D2-06. Wrong exception type: ' . get_class($e), $e->getMessage());
    }

    // D2-07: D2 failure leaves no bill, no financial records (atomicity)
    echo "\n── D2: Atomicity — no side effects on rejection ─────────────────────────\n";

    $billCountBefore = Bill::where('patient_id', $patientA->id)->count();
    $jtCountBefore   = ErpJournalEntry::count();
    $txCountBefore   = AccountTransaction::count();

    try {
        $storeReq = Request::create('/bills', 'POST', array_merge($baseStoreData, [
            'patient_id'     => $patientA->id,
            'appointment_id' => $aptB_confirmed->id, // wrong patient
        ]));
        auth()->setUser($authUser);
        $app->instance('request', $storeReq);
        $ctrl->store($storeReq);
    } catch (\Illuminate\Validation\ValidationException $e) {
        // Expected
    } catch (\Throwable $e) {
        // Expected
    }

    $billCountAfter = Bill::where('patient_id', $patientA->id)->count();
    $jtCountAfter   = ErpJournalEntry::count();
    $txCountAfter   = AccountTransaction::count();

    test_ok('D2-07. No bill record created when ownership check fails',
        $billCountAfter === $billCountBefore);
    test_ok('D2-08. No journal entries created when ownership check fails',
        $jtCountAfter === $jtCountBefore);
    test_ok('D2-09. No account transactions created when ownership check fails',
        $txCountAfter === $txCountBefore);

    // ─────────────────────────────────────────────────────────────────────────
    // D2 UPDATE tests
    // ─────────────────────────────────────────────────────────────────────────
    echo "\n── D2: update() ownership validation ────────────────────────────────────\n";

    // Create an existing bill for update tests (Patient A, confirmed appointment)
    $existingBill = Bill::create([
        'patient_id'     => $patientA->id,
        'appointment_id' => $aptA_confirmed->id,
        'bill_number'    => Bill::generateBillNumber(),
        'bill_date'      => now()->toDateString(),
        'amount'         => 150.00,
        'discount'       => 0,
        'tax'            => 0,
        'total'          => 150.00,
        'payment_status' => 'unpaid',
        'paid_amount'    => 0,
    ]);

    $baseUpdateData = [
        'patient_id'     => $patientA->id,
        'bill_date'      => now()->toDateString(),
        'amount'         => 150.00,
        'discount'       => 0,
        'tax'            => 0,
        'payment_status' => 'unpaid',
    ];

    // D2-10: Retain matching appointment → accepted
    try {
        $updateReq = Request::create('/bills/' . $existingBill->id, 'PUT', array_merge($baseUpdateData, [
            'appointment_id' => $aptA_confirmed->id,
        ]));
        auth()->setUser($authUser);
        $app->instance('request', $updateReq);
        $resp = $ctrl->update($updateReq, $existingBill);
        test_ok('D2-10. Retaining matching appointment in update() accepted',
            $resp->getStatusCode() === 302 || $resp->getStatusCode() === 200);
    } catch (\Illuminate\Validation\ValidationException $e) {
        $msgs = implode(' ', array_merge(...array_values($e->errors())));
        $isOwnershipError = str_contains($msgs, 'does not belong');
        test_ok('D2-10. Retaining matching appointment accepted (no ownership error)', !$isOwnershipError, $msgs);
    } catch (\Throwable $e) {
        test_fail('D2-10. Unexpected exception', $e->getMessage());
    }

    // D2-11: Switch to mismatched appointment (Patient B's) → rejected
    try {
        $updateReq = Request::create('/bills/' . $existingBill->id, 'PUT', array_merge($baseUpdateData, [
            'appointment_id' => $aptB_confirmed->id,
        ]));
        auth()->setUser($authUser);
        $app->instance('request', $updateReq);
        $ctrl->update($updateReq, $existingBill);
        test_fail('D2-11. Expected ownership rejection when switching to mismatched appointment in update()');
    } catch (\Illuminate\Validation\ValidationException $e) {
        $msgs = implode(' ', array_merge(...array_values($e->errors())));
        test_ok('D2-11. Mismatched appointment in update() rejected', str_contains($msgs, 'does not belong'), $msgs);
    } catch (\Throwable $e) {
        test_fail('D2-11. Wrong exception: ' . get_class($e), $e->getMessage());
    }

    // D2-12: Remove appointment (set to empty) → accepted
    try {
        $updateReq = Request::create('/bills/' . $existingBill->id, 'PUT', array_merge($baseUpdateData, [
            'appointment_id' => '',
        ]));
        auth()->setUser($authUser);
        $app->instance('request', $updateReq);
        $resp = $ctrl->update($updateReq, $existingBill);
        test_ok('D2-12. Removing appointment from bill in update() accepted',
            $resp->getStatusCode() === 302 || $resp->getStatusCode() === 200);
    } catch (\Illuminate\Validation\ValidationException $e) {
        $msgs = implode(' ', array_merge(...array_values($e->errors())));
        $isOwnershipError = str_contains($msgs, 'does not belong');
        test_ok('D2-12. Removing appointment accepted (no ownership error)', !$isOwnershipError, $msgs);
    } catch (\Throwable $e) {
        test_fail('D2-12. Unexpected exception', $e->getMessage());
    }

    // D2-13: Ineligible status (pending) on update() → rejected
    try {
        $updateReq = Request::create('/bills/' . $existingBill->id, 'PUT', array_merge($baseUpdateData, [
            'appointment_id' => $aptA_pending->id,
        ]));
        auth()->setUser($authUser);
        $app->instance('request', $updateReq);
        $ctrl->update($updateReq, $existingBill);
        test_fail('D2-13. Expected rejection for pending appointment status in update()');
    } catch (\Illuminate\Validation\ValidationException $e) {
        $msgs = implode(' ', array_merge(...array_values($e->errors())));
        $isStatusError = str_contains($msgs, 'confirmed or completed') || str_contains($msgs, 'ineligible');
        test_ok('D2-13. Pending appointment rejected in update()', $isStatusError, $msgs);
    } catch (\Throwable $e) {
        test_fail('D2-13. Wrong exception: ' . get_class($e), $e->getMessage());
    }

    // D2-14: D2 update failure leaves bill unchanged
    $billBeforeFailedUpdate = Bill::find($existingBill->id);
    $apptIdBefore = $billBeforeFailedUpdate->appointment_id;

    try {
        $updateReq = Request::create('/bills/' . $existingBill->id, 'PUT', array_merge($baseUpdateData, [
            'appointment_id' => $aptB_confirmed->id,
        ]));
        auth()->setUser($authUser);
        $app->instance('request', $updateReq);
        $ctrl->update($updateReq, $existingBill);
    } catch (\Throwable $e) {}

    $billAfterFailedUpdate = Bill::find($existingBill->id);
    test_ok('D2-14. Bill appointment_id unchanged after failed ownership check in update()',
        (int)$billAfterFailedUpdate->appointment_id === (int)$apptIdBefore);

    // ─────────────────────────────────────────────────────────────────────────
    // D2: Appointment status policy — getPatientAppointments exclusions mirror D2 guard
    // ─────────────────────────────────────────────────────────────────────────
    echo "\n── D2: Status policy consistency check ──────────────────────────────────\n";

    // The AJAX endpoint (D1) excludes pending — the write-path check (D2) also rejects pending.
    // Confirm they are consistent: pending excluded from AJAX, also rejected on write.
    $respA = $ctrl->getPatientAppointments(Request::create('/', 'GET', ['patient_id' => $patientA->id]));
    $ajaxIds = array_column(json_decode($respA->getContent(), true), 'id');

    test_ok('D2-15. AJAX endpoint excludes pending appointment (consistent with D2 write guard)',
        !in_array($aptA_pending->id, $ajaxIds));
    test_ok('D2-16. AJAX endpoint excludes cancelled appointment (consistent with D2 write guard)',
        !in_array($aptA_cancelled->id, $ajaxIds));
    test_ok('D2-17. AJAX endpoint includes confirmed appointment (consistent with D2 write guard)',
        in_array($aptA_confirmed->id, $ajaxIds));
    test_ok('D2-18. AJAX endpoint includes completed appointment (consistent with D2 write guard)',
        in_array($aptA_completed->id, $ajaxIds));

} finally {
    DB::rollBack();
}

// ─────────────────────────────────────────────────────────────────────────────
// SUMMARY
// ─────────────────────────────────────────────────────────────────────────────
$total = $passed + $failed;
echo "\n=================================================================\n";
echo " RESULTS: $passed / $total passed";
if ($failed > 0) {
    echo " — $failed FAILED";
}
echo "\n=================================================================\n\n";

exit($failed > 0 ? 1 : 0);
