<?php

/**
 * Focused Automated Test Suite: HMS Phase 8 — Targeted FIN-P5-02 Stale Payment-State Correction
 *
 * Covers:
 * 1. Stale route-bound unpaid bill transitions to 'paid' concurrently in DB before locked update:
 *    - Early guard (checking stale in-memory model) passes
 *    - Locked-state guard inside DB::transaction intercepts and rejects
 * 2. Stale route-bound unpaid bill transitions to 'partial' concurrently in DB before locked update:
 *    - Locked-state guard inside DB::transaction intercepts and rejects
 * 3. Existing source-record bill_id associations remain unchanged after rejection
 * 4. No financial records altered by the rejected update (paid_amount, payments intact)
 * 5. Unpaid bill can still add, remove, and replace service items (regression)
 * 6. Paid bill can still perform permitted metadata-only updates (notes, serial_number, due_date)
 * 7. AJAX/JSON request with stale route-bound bill receives HTTP 422 JSON response with success: false
 * 8. Stale route-bound bill with radiology_requests or lab_reports rejected by locked guard
 * 9. CONC-P5-01 atomic linking behavior remains intact in store()
 *
 * Run: C:\xampp\php\php.exe tests\test_phase8_fin_p5_02_stale_state.php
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
use App\Models\Bill;
use App\Models\Account;
use App\Models\Operation;
use App\Models\AmbulanceTrip;
use App\Models\BloodIssue;
use App\Models\EmergencyCase;
use App\Models\MaternityAncVisit;
use App\Models\MaternityDelivery;
use App\Models\LabReport;
use App\Models\LabTest;
use App\Models\RadiologyRequest;
use App\Http\Controllers\BillController;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

$passed = 0;
$failed = 0;

function test_ok(string $label, bool $condition, string $detail = ''): void {
    global $passed, $failed;
    if ($condition) {
        echo "  [PASS] $label\n";
        $passed++;
    } else {
        echo "  [FAIL] $label" . ($detail ? " — $detail" : "") . "\n";
        $failed++;
    }
}

echo "========================================================================\n";
echo "HMS Phase 8: Targeted FIN-P5-02 Stale Payment-State Verification\n";
echo "========================================================================\n\n";

DB::beginTransaction();

try {
    $authUser = User::first() ?? User::factory()->create();
    auth()->setUser($authUser);

    $ctrl = new BillController();

    // Setup Patient
    $patient = Patient::create([
        'first_name' => 'Phase8 Patient',
        'gender'     => 'Male',
        'phone'      => '8881111111',
    ]);

    // Setup Reference Records
    $ambId = DB::table('ambulances')->insertGetId([
        'vehicle_number' => 'AMB-P8-' . uniqid(),
        'vehicle_type'   => 'Basic Life Support',
        'model'          => 'Transit',
        'brand'          => 'Ford',
        'fuel_type'      => 'Diesel',
        'created_at'     => now(),
        'updated_at'     => now(),
    ]);

    $driverId = DB::table('ambulance_drivers')->insertGetId([
        'name'           => 'Driver P8',
        'license_number' => 'LIC-P8-' . uniqid(),
        'license_expiry' => '2030-01-01',
        'phone'          => '8885555555',
        'created_at'     => now(),
        'updated_at'     => now(),
    ]);

    $ambReqId = DB::table('ambulance_requests')->insertGetId([
        'request_number'  => 'AR-P8-' . uniqid(),
        'pickup_location' => 'Residence P8',
        'destination'     => 'Hospital Main',
        'request_date'    => date('Y-m-d'),
        'request_time'    => '10:00:00',
        'created_at'      => now(),
        'updated_at'      => now(),
    ]);

    $labTest = LabTest::first() ?? LabTest::create([
        'name'      => 'Test CBC P8',
        'test_code' => 'CBC-P8-' . uniqid(),
        'price'     => 40.00,
        'cost'      => 40.00,
        'is_active' => true,
    ]);

    // Helper to create test operations
    $createOp = fn($name = 'Op') => Operation::create([
        'patient_id'       => $patient->id,
        'operation_number' => 'OT-P8-' . uniqid(),
        'operation_date'   => now(),
        'operation_type'   => 'General Surgery',
        'status'           => 'completed',
    ]);

    $createAmb = fn() => AmbulanceTrip::create([
        'patient_id'           => $patient->id,
        'trip_number'          => 'AT-P8-' . uniqid(),
        'ambulance_request_id' => $ambReqId,
        'ambulance_id'         => $ambId,
        'driver_id'            => $driverId,
        'charges'              => 80.00,
        'payment_status'       => 'unpaid',
    ]);

    echo "── 1. Stale Route-Bound Model Concurrent Payment Tests ──────────────\n";

    // 1A. Stale route-bound model transitions to 'paid' in DB before locked check
    $op1 = $createOp('Op1');
    $amb1 = $createAmb();

    $bill1 = Bill::create([
        'patient_id'     => $patient->id,
        'bill_number'    => Bill::generateBillNumber(),
        'bill_date'      => date('Y-m-d'),
        'amount'         => 180.00,
        'discount'       => 0,
        'tax'            => 0,
        'total'          => 180.00,
        'paid_amount'    => 0.00,
        'payment_status' => 'unpaid',
        'notes'          => json_encode([
            'raw_notes' => 'Original unpaid bill',
            'items'     => [
                ['type' => 'operation', 'id' => $op1->id, 'name' => 'Op1', 'amount' => 100.00],
                ['type' => 'ambulance', 'id' => $amb1->id, 'name' => 'Amb1', 'amount' => 80.00],
            ],
        ]),
    ]);
    $op1->update(['bill_id' => $bill1->id]);
    $amb1->update(['bill_id' => $bill1->id]);

    // Create a stale in-memory snapshot representing route model binding before concurrent payment
    $staleRouteBoundBill = clone $bill1;
    // Verify stale model state
    test_ok("Pre-condition: Stale in-memory model has paid_amount = 0",
        (float)$staleRouteBoundBill->paid_amount === 0.0);
    test_ok("Pre-condition: Stale in-memory model has payment_status = unpaid",
        $staleRouteBoundBill->payment_status === 'unpaid');

    // Simulate concurrent cashier payment directly in database
    // (This mimics a concurrent transaction committing between route binding and lockForUpdate)
    DB::table('bills')->where('id', $bill1->id)->update([
        'paid_amount'    => 180.00,
        'payment_status' => 'paid',
    ]);

    // Now submit update() using the stale route-bound model, attempting to remove amb1
    $updateReq = Request::create("/bills/{$bill1->id}", 'PUT', [
        'patient_id' => $patient->id,
        'amount'     => 180.00,
        'items_json' => json_encode([
            ['type' => 'operation', 'id' => $op1->id, 'name' => 'Op1', 'amount' => 100.00],
        ]),
    ]);

    $caught = false;
    $errorMsg = '';
    try {
        $ctrl->update($updateReq, $staleRouteBoundBill);
    } catch (ValidationException $e) {
        $caught = true;
        $errors = $e->errors();
        $errorMsg = $errors['items_json'][0] ?? json_encode($errors);
    } catch (\Throwable $e) {
        $errorMsg = 'Unexpected: ' . $e->getMessage();
    }

    test_ok("Phase 8 (1A): Stale route-bound model concurrently paid is rejected by locked-state guard",
        $caught, $errorMsg);
    test_ok("Phase 8 (1A): Error message explains settled bill restriction",
        str_contains($errorMsg, 'paid or partially paid bill cannot be changed'),
        $errorMsg);

    // Verify source records remain attached (NO unlinking occurred)
    test_ok("Phase 8 (1A): Ambulance trip was NOT unlinked after rejected edit",
        $amb1->fresh()->bill_id === $bill1->id);
    test_ok("Phase 8 (1A): Operation remains linked after rejected edit",
        $op1->fresh()->bill_id === $bill1->id);

    // Verify database financial records untouched
    $persistedBill1 = Bill::find($bill1->id);
    test_ok("Phase 8 (1A): Database paid_amount remains 180.00",
        (float)$persistedBill1->paid_amount === 180.00);
    test_ok("Phase 8 (1A): Database payment_status remains 'paid'",
        $persistedBill1->payment_status === 'paid');

    // 1B. Stale route-bound model transitions to 'partial' in DB before locked check
    $op2 = $createOp('Op2');
    $amb2 = $createAmb();

    $bill2 = Bill::create([
        'patient_id'     => $patient->id,
        'bill_number'    => Bill::generateBillNumber(),
        'bill_date'      => date('Y-m-d'),
        'amount'         => 180.00,
        'discount'       => 0,
        'tax'            => 0,
        'total'          => 180.00,
        'paid_amount'    => 0.00,
        'payment_status' => 'unpaid',
    ]);
    $op2->update(['bill_id' => $bill2->id]);
    $amb2->update(['bill_id' => $bill2->id]);

    $staleRouteBoundBill2 = clone $bill2;

    // Simulate concurrent partial payment in database
    DB::table('bills')->where('id', $bill2->id)->update([
        'paid_amount'    => 60.00,
        'payment_status' => 'partial',
    ]);

    $newOp = $createOp('NewOp');
    $updateReqPartial = Request::create("/bills/{$bill2->id}", 'PUT', [
        'patient_id' => $patient->id,
        'amount'     => 280.00,
        'items_json' => json_encode([
            ['type' => 'operation', 'id' => $op2->id, 'name' => 'Op2', 'amount' => 100.00],
            ['type' => 'ambulance', 'id' => $amb2->id, 'name' => 'Amb2', 'amount' => 80.00],
            ['type' => 'operation', 'id' => $newOp->id, 'name' => 'NewOp', 'amount' => 100.00],
        ]),
    ]);

    $caughtPartial = false;
    $errorMsgPartial = '';
    try {
        $ctrl->update($updateReqPartial, $staleRouteBoundBill2);
    } catch (ValidationException $e) {
        $caughtPartial = true;
        $errors = $e->errors();
        $errorMsgPartial = $errors['items_json'][0] ?? json_encode($errors);
    }

    test_ok("Phase 8 (1B): Stale route-bound model concurrently partial is rejected by locked-state guard",
        $caughtPartial, $errorMsgPartial);
    test_ok("Phase 8 (1B): Newly added operation was NOT linked to bill",
        $newOp->fresh()->bill_id === null);
    test_ok("Phase 8 (1B): Database paid_amount remains 60.00",
        (float)Bill::find($bill2->id)->paid_amount === 60.00);

    // 1C. Stale route-bound model with radiology_requests
    $radReq = RadiologyRequest::create([
        'patient_id'     => $patient->id,
        'request_date'   => date('Y-m-d'),
        'service_name'   => 'X-Ray P8',
        'request_number' => 'RAD-P8-' . uniqid(),
        'cost'           => 70.00,
        'bill_id'        => null,
        'status'         => 'completed',
    ]);
    $updateReqRad = Request::create("/bills/{$bill1->id}", 'PUT', [
        'patient_id' => $patient->id,
        'amount'     => 180.00,
        'radiology_requests' => [
            $radReq->id => ['cost' => 70.00],
        ],
    ]);
    $caughtRad = false;
    try {
        $ctrl->update($updateReqRad, $staleRouteBoundBill);
    } catch (ValidationException $e) {
        $caughtRad = true;
    }
    test_ok("Phase 8 (1C): Stale route-bound model rejects radiology_requests when concurrently settled",
        $caughtRad);

    // 1D. Stale route-bound model with lab_reports
    $labRep = LabReport::create([
        'patient_id'    => $patient->id,
        'test_date'     => date('Y-m-d'),
        'report_number' => 'LR-P8-' . uniqid(),
        'status'        => 'completed',
        'bill_id'       => null,
    ]);
    $labRep->labTests()->sync([$labTest->id]);
    $updateReqLab = Request::create("/bills/{$bill1->id}", 'PUT', [
        'patient_id' => $patient->id,
        'amount'     => 180.00,
        'lab_reports' => [
            $labRep->id => ['cost' => 40.00],
        ],
    ]);
    $caughtLab = false;
    try {
        $ctrl->update($updateReqLab, $staleRouteBoundBill);
    } catch (ValidationException $e) {
        $caughtLab = true;
    }
    test_ok("Phase 8 (1D): Stale route-bound model rejects lab_reports when concurrently settled",
        $caughtLab);

    // 1E. AJAX / JSON request with stale route-bound model receives 422 JSON response
    $updateReqJson = Request::create("/bills/{$bill1->id}", 'PUT', [
        'patient_id' => $patient->id,
        'amount'     => 180.00,
        'items_json' => json_encode([
            ['type' => 'operation', 'id' => $op1->id, 'name' => 'Op1', 'amount' => 100.00],
        ]),
    ], [], [], ['HTTP_ACCEPT' => 'application/json', 'HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest']);

    $jsonResp = $ctrl->update($updateReqJson, $staleRouteBoundBill);
    test_ok("Phase 8 (1E): AJAX request on stale route-bound model returns HTTP 422 status code",
        $jsonResp->getStatusCode() === 422, "status: " . $jsonResp->getStatusCode());
    $jsonContent = json_decode($jsonResp->getContent(), true);
    test_ok("Phase 8 (1E): AJAX response contains success = false",
        isset($jsonContent['success']) && $jsonContent['success'] === false);
    test_ok("Phase 8 (1E): AJAX response message explains settled bill restriction",
        str_contains($jsonContent['message'] ?? '', 'paid or partially paid bill cannot be changed'));

    echo "\n── 2. Permitted Workflows Preservation (Regression Checks) ──────────\n";

    // 2A. Metadata-only update on concurrently paid bill succeeds
    $updateReqMeta = Request::create("/bills/{$bill1->id}", 'PUT', [
        'patient_id'    => $patient->id,
        'amount'        => 180.00,
        'due_date'      => date('Y-m-d', strtotime('+14 days')),
        'notes'         => 'Phase 8 updated notes on paid bill',
        'serial_number' => 'SER-P8-' . uniqid(),
    ]);

    $metaResp = $ctrl->update($updateReqMeta, $staleRouteBoundBill);
    $freshBill1 = Bill::find($bill1->id);
    test_ok("Phase 8 (2A): Metadata update succeeds on concurrently paid bill",
        str_contains($freshBill1->notes, 'Phase 8 updated notes on paid bill'));
    test_ok("Phase 8 (2A): Database paid_amount remains 180.00 after metadata update",
        (float)$freshBill1->paid_amount === 180.00);

    // 2B. Genuinely unpaid bill allows normal service composition edit
    $unpaidOpA = $createOp('UnpaidA');
    $unpaidOpB = $createOp('UnpaidB');
    $unpaidBill = Bill::create([
        'patient_id'     => $patient->id,
        'bill_number'    => Bill::generateBillNumber(),
        'bill_date'      => date('Y-m-d'),
        'amount'         => 100.00,
        'discount'       => 0,
        'tax'            => 0,
        'total'          => 100.00,
        'paid_amount'    => 0.00,
        'payment_status' => 'unpaid',
    ]);
    $unpaidOpA->update(['bill_id' => $unpaidBill->id]);

    // Update unpaid bill: remove unpaidOpA, add unpaidOpB
    $updateReqUnpaid = Request::create("/bills/{$unpaidBill->id}", 'PUT', [
        'patient_id' => $patient->id,
        'amount'     => 100.00,
        'items_json' => json_encode([
            ['type' => 'operation', 'id' => $unpaidOpB->id, 'name' => 'UnpaidB', 'amount' => 100.00],
        ]),
    ]);

    $ctrl->update($updateReqUnpaid, $unpaidBill);
    test_ok("Phase 8 (2B): Genuinely unpaid bill unlinks removed item",
        $unpaidOpA->fresh()->bill_id === null);
    test_ok("Phase 8 (2B): Genuinely unpaid bill links newly added item",
        $unpaidOpB->fresh()->bill_id === $unpaidBill->id);

    echo "\n── 3. CONC-P5-01 Atomic Linking Preservation ────────────────────────\n";

    // Verify CONC-P5-01 atomic linking in store() remains intact
    $concOp = $createOp('ConcOp');
    $otherBill = Bill::create([
        'patient_id'     => $patient->id,
        'bill_number'    => Bill::generateBillNumber(),
        'bill_date'      => date('Y-m-d'),
        'amount'         => 50.00,
        'total'          => 50.00,
        'payment_status' => 'unpaid',
    ]);

    $listener = function () use ($concOp, $otherBill) {
        $concOp->update(['bill_id' => $otherBill->id]);
        Bill::flushEventListeners();
    };
    Bill::created($listener);

    $storeReqConc = Request::create('/bills', 'POST', [
        'patient_id' => $patient->id,
        'bill_date'  => date('Y-m-d'),
        'amount'     => 100.00,
        'items_json' => json_encode([
            ['type' => 'operation', 'id' => $concOp->id, 'name' => 'ConcOp', 'amount' => 100.00],
        ]),
    ]);

    $caughtConc = false;
    $errorMsgConc = '';
    try {
        $ctrl->store($storeReqConc);
    } catch (ValidationException $e) {
        $caughtConc = true;
        $errors = $e->errors();
        $errorMsgConc = $errors['items_json'][0] ?? json_encode($errors);
    } finally {
        Bill::flushEventListeners();
    }
    test_ok("Phase 8 (3): CONC-P5-01 atomic linking in store() remains intact",
        $caughtConc && str_contains($errorMsgConc, 'concurrently billed'), $errorMsgConc);

} catch (\Throwable $e) {
    echo "FATAL EXCEPTION: " . $e->getMessage() . "\n";
    echo $e->getTraceAsString() . "\n";
    $failed++;
} finally {
    DB::rollBack();
}

echo "\n========================================================================\n";
echo "Phase 8 Results: $passed Passed, $failed Failed\n";
echo "========================================================================\n";

exit($failed > 0 ? 1 : 0);
