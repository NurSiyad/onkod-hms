<?php

/**
 * Focused Automated Test Suite: HMS Phase 6 — Targeted Corrections
 * CONC-P5-01 & FIN-P5-02 Verification
 *
 * Covers:
 * 1. CONC-P5-01: Atomic concurrency protection in BillController::store()
 *    - Radiology requests (whereNull('bill_id') with affected == 0 check)
 *    - Lab reports (whereNull('bill_id') with affected == 0 check)
 *    - Operation (whereNull('bill_id') with affected == 0 check)
 *    - AmbulanceTrip (whereNull('bill_id') with affected == 0 check)
 *    - BloodIssue (whereNull('bill_id') with affected == 0 check)
 *    - EmergencyCase (whereNull('bill_id') with affected == 0 check)
 *    - MaternityAncVisit (whereNull('bill_id') with affected == 0 check)
 *    - MaternityDelivery (whereNull('bill_id') with affected == 0 check)
 *    - Transactional rollback on concurrency failure (0 bills, 0 partial changes)
 *    - Happy path: atomic linking succeeds when records are unbilled
 *
 * 2. FIN-P5-02: Prevent service composition changes on financially settled bills in update()
 *    - Paid bill (payment_status = 'paid') rejects items_json modification
 *    - Paid bill rejects radiology_requests modification
 *    - Paid bill rejects lab_reports modification
 *    - Partial bill (payment_status = 'partial') rejects items_json modification
 *    - Bill with paid_amount > 0 rejects items_json modification
 *    - JSON / AJAX requests receive 422 JSON response
 *    - Non-service metadata updates (notes, due_date, serial_number) succeed on paid bill
 *    - Source records remain attached after rejected update attempts
 *    - Unpaid bill allows service composition updates (regression protection)
 *
 * Run: C:\xampp\php\php.exe tests\test_phase6_conc_p5_01_fin_p5_02.php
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
echo "HMS Phase 6: CONC-P5-01 (Atomic Linking) & FIN-P5-02 (Settled Bill Edit)\n";
echo "========================================================================\n\n";

DB::beginTransaction();

try {
    $authUser = User::first() ?? User::factory()->create();
    auth()->setUser($authUser);

    $ctrl = new BillController();

    // ── Setup Patients ───────────────────────────────────────────────────────
    $patientA = Patient::create([
        'first_name' => 'Phase6 Patient A',
        'gender'     => 'Male',
        'phone'      => '6661111111',
    ]);

    $patientB = Patient::create([
        'first_name' => 'Phase6 Patient B',
        'gender'     => 'Female',
        'phone'      => '6662222222',
    ]);

    // ── Pre-existing conflicting bill to simulate concurrent session ─────────
    $otherBill = Bill::create([
        'patient_id'     => $patientA->id,
        'bill_number'    => Bill::generateBillNumber(),
        'bill_date'      => date('Y-m-d'),
        'amount'         => 100.00,
        'discount'       => 0,
        'tax'            => 0,
        'total'          => 100.00,
        'payment_status' => 'unpaid',
    ]);

    // ── Setup Reference Records for foreign keys ─────────────────────────────
    $ambId = DB::table('ambulances')->insertGetId([
        'vehicle_number' => 'AMB-P6-' . uniqid(),
        'vehicle_type'   => 'Basic Life Support',
        'model'          => 'Transit',
        'brand'          => 'Ford',
        'fuel_type'      => 'Diesel',
        'created_at'     => now(),
        'updated_at'     => now(),
    ]);

    $driverId = DB::table('ambulance_drivers')->insertGetId([
        'name'           => 'Driver P6',
        'license_number' => 'LIC-P6-' . uniqid(),
        'license_expiry' => '2030-01-01',
        'phone'          => '6665555555',
        'created_at'     => now(),
        'updated_at'     => now(),
    ]);

    $ambReqId = DB::table('ambulance_requests')->insertGetId([
        'request_number'  => 'AR-P6-' . uniqid(),
        'pickup_location' => 'Residence P6',
        'destination'     => 'Hospital Main',
        'request_date'    => date('Y-m-d'),
        'request_time'    => '10:00:00',
        'created_at'      => now(),
        'updated_at'      => now(),
    ]);

    $matAId = DB::table('maternities')->insertGetId([
        'maternity_number' => 'MAT-P6-A-' . uniqid(),
        'patient_id'       => $patientA->id,
        'created_at'       => now(),
        'updated_at'       => now(),
    ]);

    $labTest = LabTest::first() ?? LabTest::create([
        'name'      => 'Test CBC P6',
        'test_code' => 'CBC-P6-' . uniqid(),
        'price'     => 30.00,
        'cost'      => 30.00,
        'is_active' => true,
    ]);

    // Factories for non-lab/radiology categories
    $factories = [
        'operation' => fn($extra = []) => Operation::create(array_merge([
            'patient_id'       => $patientA->id,
            'operation_number' => 'OT-P6-' . uniqid(),
            'operation_date'   => now(),
            'operation_type'   => 'General Surgery',
            'status'           => 'completed',
        ], $extra)),
        'ambulance' => fn($extra = []) => AmbulanceTrip::create(array_merge([
            'patient_id'           => $patientA->id,
            'trip_number'          => 'AT-P6-' . uniqid(),
            'ambulance_request_id' => $ambReqId,
            'ambulance_id'         => $ambId,
            'driver_id'            => $driverId,
            'charges'              => 80.00,
            'payment_status'       => 'unpaid',
        ], $extra)),
        'blood_bank' => fn($extra = []) => BloodIssue::create(array_merge([
            'patient_id'     => $patientA->id,
            'issue_number'   => 'BSI-P6-' . uniqid(),
            'blood_group'    => 'A+',
            'units_issued'   => 1,
            'issue_date'     => date('Y-m-d'),
            'billing_status' => 'unbilled',
        ], $extra)),
        'emergency' => fn($extra = []) => EmergencyCase::create(array_merge([
            'patient_id'   => $patientA->id,
            'case_number'  => 'ER-P6-' . uniqid(),
            'arrival_at'   => now(),
            'status'       => 'admitted',
            'triage_level' => 'moderate',
        ], $extra)),
        'anc_visit' => fn($extra = []) => MaternityAncVisit::create(array_merge([
            'patient_id'     => $patientA->id,
            'maternity_id'   => $matAId,
            'visit_number'   => 'ANC-P6-' . uniqid(),
            'visit_date'     => date('Y-m-d'),
            'charges'        => 55.00,
            'payment_status' => 'unpaid',
        ], $extra)),
        'delivery' => fn($extra = []) => MaternityDelivery::create(array_merge([
            'patient_id'      => $patientA->id,
            'maternity_id'    => $matAId,
            'delivery_number' => 'DEL-P6-' . uniqid(),
            'delivery_date'   => now(),
            'delivery_type'   => 'Normal',
            'charges'         => 220.00,
            'delivery_status' => 'successful',
        ], $extra)),
    ];

    echo "── 1. CONC-P5-01: Atomic Concurrency Protection in store() ─────────────\n";

    // 1A. Test each of the 6 non-lab/radiology categories
    // We simulate a race condition: the record passes validateItemsJson() with bill_id == null.
    // Right after Bill::create() succeeds (via Bill::created event) but BEFORE linking updates run,
    // another transaction concurrently claims the record (bill_id set to otherBill->id).
    // The atomic whereNull('bill_id') check detects affected == 0 and throws "concurrently billed".
    foreach ($factories as $type => $factory) {
        $rec = $factory();
        $recId = $rec->id;

        // Register a one-time callback on Bill::created to simulate concurrent billing
        $listener = function () use ($rec, $otherBill, &$listener) {
            $rec->update(['bill_id' => $otherBill->id]);
            Bill::flushEventListeners(); // prevent affecting subsequent tests
        };
        Bill::created($listener);

        $storeReq = Request::create('/bills', 'POST', [
            'patient_id' => $patientA->id,
            'bill_date'  => date('Y-m-d'),
            'amount'     => 100.00,
            'items_json' => json_encode([
                ['type' => $type, 'id' => $recId, 'name' => ucfirst($type), 'amount' => 100.00],
            ]),
        ]);

        $caught = false;
        $errorMsg = '';
        try {
            $ctrl->store($storeReq);
        } catch (ValidationException $e) {
            $caught = true;
            $errors = $e->errors();
            $errorMsg = $errors['items_json'][0] ?? json_encode($errors);
        } catch (\Exception $e) {
            $errorMsg = 'Unexpected: ' . $e->getMessage();
        } finally {
            Bill::flushEventListeners();
        }

        test_ok("CONC-P5-01 ($type): Rejects concurrent duplicate billing with ValidationException",
            $caught, $errorMsg);
        test_ok("CONC-P5-01 ($type): Error message mentions 'concurrently billed'",
            str_contains($errorMsg, 'concurrently billed'), $errorMsg);
    }

    // 1B. Radiology Request concurrency protection
    $radReq = RadiologyRequest::create([
        'patient_id'     => $patientA->id,
        'request_date'   => date('Y-m-d'),
        'service_name'   => 'X-Ray Chest P6',
        'request_number' => 'RAD-P6-' . uniqid(),
        'cost'           => 60.00,
        'bill_id'        => null,
        'status'         => 'completed',
    ]);

    // Simulate concurrent worker claiming radiology request after validation
    $radListener = function () use ($radReq, $otherBill) {
        $radReq->update(['bill_id' => $otherBill->id]);
        Bill::flushEventListeners();
    };
    Bill::created($radListener);

    $storeReqRad = Request::create('/bills', 'POST', [
        'patient_id' => $patientA->id,
        'bill_date'  => date('Y-m-d'),
        'amount'     => 60.00,
        'radiology_requests' => [
            $radReq->id => ['cost' => 60.00],
        ],
    ]);

    $caughtRad = false;
    $errorMsgRad = '';
    try {
        $ctrl->store($storeReqRad);
    } catch (ValidationException $e) {
        $caughtRad = true;
        $errors = $e->errors();
        $errorMsgRad = $errors['radiology_requests'][0] ?? json_encode($errors);
    } finally {
        Bill::flushEventListeners();
    }
    test_ok("CONC-P5-01 (radiology): Rejects concurrent duplicate billing",
        $caughtRad, $errorMsgRad);
    test_ok("CONC-P5-01 (radiology): Error mentions 'concurrently billed'",
        str_contains($errorMsgRad, 'concurrently billed'), $errorMsgRad);

    // 1C. Lab Report concurrency protection
    $labRep = LabReport::create([
        'patient_id'    => $patientA->id,
        'test_date'     => date('Y-m-d'),
        'report_number' => 'LR-P6-' . uniqid(),
        'status'        => 'completed',
        'bill_id'       => null,
    ]);
    $labRep->labTests()->sync([$labTest->id]);

    // Simulate concurrent worker claiming lab report after validation
    $labListener = function () use ($labRep, $otherBill) {
        $labRep->update(['bill_id' => $otherBill->id]);
        Bill::flushEventListeners();
    };
    Bill::created($labListener);

    $storeReqLab = Request::create('/bills', 'POST', [
        'patient_id' => $patientA->id,
        'bill_date'  => date('Y-m-d'),
        'amount'     => 30.00,
        'lab_reports' => [
            $labRep->id => ['cost' => 30.00],
        ],
    ]);

    $caughtLab = false;
    $errorMsgLab = '';
    try {
        $ctrl->store($storeReqLab);
    } catch (ValidationException $e) {
        $caughtLab = true;
        $errors = $e->errors();
        $errorMsgLab = $errors['lab_reports'][0] ?? json_encode($errors);
    } finally {
        Bill::flushEventListeners();
    }
    test_ok("CONC-P5-01 (lab): Rejects concurrent duplicate billing",
        $caughtLab, $errorMsgLab);
    test_ok("CONC-P5-01 (lab): Error mentions 'concurrently billed'",
        str_contains($errorMsgLab, 'concurrently billed'), $errorMsgLab);

    // 1D. Atomicity: verify that on concurrency failure, no new bill was committed
    $billsCountForPatientA = Bill::where('patient_id', $patientA->id)
        ->where('id', '!=', $otherBill->id)
        ->count();
    test_ok("CONC-P5-01 (atomicity): 0 partial bills created on concurrency rollback",
        $billsCountForPatientA === 0, "found: $billsCountForPatientA");

    // 1E. Happy path: unbilled records link cleanly with zero concurrency error
    $happyOp = $factories['operation']();
    $happyAmb = $factories['ambulance']();
    $happyStoreReq = Request::create('/bills', 'POST', [
        'patient_id' => $patientA->id,
        'bill_date'  => date('Y-m-d'),
        'amount'     => 180.00,
        'items_json' => json_encode([
            ['type' => 'operation', 'id' => $happyOp->id, 'name' => 'Operation P6', 'amount' => 100.00],
            ['type' => 'ambulance', 'id' => $happyAmb->id, 'name' => 'Ambulance P6', 'amount' => 80.00],
        ]),
    ]);

    $happyResp = $ctrl->store($happyStoreReq);
    $happyBill = Bill::where('patient_id', $patientA->id)
        ->where('id', '!=', $otherBill->id)
        ->latest('id')
        ->first();

    test_ok("CONC-P5-01 (happy path): Bill created successfully when no concurrency conflict",
        $happyBill !== null && $happyBill->exists);
    test_ok("CONC-P5-01 (happy path): Operation bill_id linked to new bill",
        $happyOp->fresh()->bill_id === $happyBill->id);
    test_ok("CONC-P5-01 (happy path): Ambulance trip bill_id linked to new bill",
        $happyAmb->fresh()->bill_id === $happyBill->id);

    echo "\n── 2. FIN-P5-02: Paid / Settled Bill Composition Protection in update() ──\n";

    // Setup a Paid Bill with linked source records
    $paidOp = $factories['operation']();
    $paidAmb = $factories['ambulance']();

    $paidBill = Bill::create([
        'patient_id'     => $patientA->id,
        'bill_number'    => Bill::generateBillNumber(),
        'bill_date'      => date('Y-m-d'),
        'amount'         => 180.00,
        'discount'       => 0,
        'tax'            => 0,
        'total'          => 180.00,
        'paid_amount'    => 180.00,
        'payment_status' => 'paid',
        'notes'          => json_encode([
            'raw_notes' => 'Original paid bill',
            'items'     => [
                ['type' => 'operation', 'id' => $paidOp->id, 'name' => 'Op', 'amount' => 100.00],
                ['type' => 'ambulance', 'id' => $paidAmb->id, 'name' => 'Amb', 'amount' => 80.00],
            ],
        ]),
    ]);
    $paidOp->update(['bill_id' => $paidBill->id]);
    $paidAmb->update(['bill_id' => $paidBill->id]);

    // 2A. Attempt to modify items_json on a PAID bill (remove ambulance item)
    $updateReqItemRemove = Request::create("/bills/{$paidBill->id}", 'PUT', [
        'patient_id' => $patientA->id,
        'amount'     => 180.00,
        'items_json' => json_encode([
            ['type' => 'operation', 'id' => $paidOp->id, 'name' => 'Op', 'amount' => 100.00],
        ]),
    ]);

    $caughtPaidItem = false;
    $errorMsgPaidItem = '';
    try {
        $ctrl->update($updateReqItemRemove, $paidBill);
    } catch (ValidationException $e) {
        $caughtPaidItem = true;
        $errors = $e->errors();
        $errorMsgPaidItem = $errors['items_json'][0] ?? json_encode($errors);
    }
    test_ok("FIN-P5-02: Paid bill rejects items_json removal",
        $caughtPaidItem, $errorMsgPaidItem);
    test_ok("FIN-P5-02: Error message explains settled bill restriction",
        str_contains($errorMsgPaidItem, 'paid or partially paid bill cannot be changed'),
        $errorMsgPaidItem);

    // Verify source records were NOT unlinked
    test_ok("FIN-P5-02: Operation bill_id remains attached after rejected edit",
        $paidOp->fresh()->bill_id === $paidBill->id);
    test_ok("FIN-P5-02: Ambulance bill_id remains attached after rejected edit",
        $paidAmb->fresh()->bill_id === $paidBill->id);

    // 2B. Attempt to submit items_json adding a new item to paid bill
    $newOp = $factories['operation']();
    $updateReqItemAdd = Request::create("/bills/{$paidBill->id}", 'PUT', [
        'patient_id' => $patientA->id,
        'amount'     => 280.00,
        'items_json' => json_encode([
            ['type' => 'operation', 'id' => $paidOp->id, 'name' => 'Op', 'amount' => 100.00],
            ['type' => 'ambulance', 'id' => $paidAmb->id, 'name' => 'Amb', 'amount' => 80.00],
            ['type' => 'operation', 'id' => $newOp->id, 'name' => 'New Op', 'amount' => 100.00],
        ]),
    ]);

    $caughtPaidAdd = false;
    try {
        $ctrl->update($updateReqItemAdd, $paidBill);
    } catch (ValidationException $e) {
        $caughtPaidAdd = true;
    }
    test_ok("FIN-P5-02: Paid bill rejects items_json addition", $caughtPaidAdd);
    test_ok("FIN-P5-02: Newly added operation was not linked to paid bill",
        $newOp->fresh()->bill_id === null);

    // 2C. Attempt to submit radiology_requests on paid bill
    $paidRadReq = RadiologyRequest::create([
        'patient_id'     => $patientA->id,
        'request_date'   => date('Y-m-d'),
        'service_name'   => 'Ultrasound P6',
        'request_number' => 'RAD-P6-2-' . uniqid(),
        'cost'           => 50.00,
        'bill_id'        => null,
        'status'         => 'completed',
    ]);
    $updateReqRad = Request::create("/bills/{$paidBill->id}", 'PUT', [
        'patient_id' => $patientA->id,
        'amount'     => 180.00,
        'radiology_requests' => [
            $paidRadReq->id => ['cost' => 50.00],
        ],
    ]);
    $caughtPaidRad = false;
    try {
        $ctrl->update($updateReqRad, $paidBill);
    } catch (ValidationException $e) {
        $caughtPaidRad = true;
    }
    test_ok("FIN-P5-02: Paid bill rejects radiology_requests modification", $caughtPaidRad);

    // 2D. Attempt to submit lab_reports on paid bill
    $paidLabRep = LabReport::create([
        'patient_id'    => $patientA->id,
        'test_date'     => date('Y-m-d'),
        'report_number' => 'LR-P6-2-' . uniqid(),
        'status'        => 'completed',
        'bill_id'       => null,
    ]);
    $paidLabRep->labTests()->sync([$labTest->id]);
    $updateReqLab = Request::create("/bills/{$paidBill->id}", 'PUT', [
        'patient_id' => $patientA->id,
        'amount'     => 180.00,
        'lab_reports' => [
            $paidLabRep->id => ['cost' => 30.00],
        ],
    ]);
    $caughtPaidLab = false;
    try {
        $ctrl->update($updateReqLab, $paidBill);
    } catch (ValidationException $e) {
        $caughtPaidLab = true;
    }
    test_ok("FIN-P5-02: Paid bill rejects lab_reports modification", $caughtPaidLab);

    // 2E. Partially Paid bill (payment_status = 'partial') rejects items_json
    $partialBill = Bill::create([
        'patient_id'     => $patientA->id,
        'bill_number'    => Bill::generateBillNumber(),
        'bill_date'      => date('Y-m-d'),
        'amount'         => 200.00,
        'discount'       => 0,
        'tax'            => 0,
        'total'          => 200.00,
        'paid_amount'    => 50.00,
        'payment_status' => 'partial',
    ]);
    $updateReqPartial = Request::create("/bills/{$partialBill->id}", 'PUT', [
        'patient_id' => $patientA->id,
        'amount'     => 200.00,
        'items_json' => json_encode([
            ['type' => 'operation', 'id' => $newOp->id, 'name' => 'New Op', 'amount' => 100.00],
        ]),
    ]);
    $caughtPartial = false;
    try {
        $ctrl->update($updateReqPartial, $partialBill);
    } catch (ValidationException $e) {
        $caughtPartial = true;
    }
    test_ok("FIN-P5-02: Partially paid bill rejects items_json modification", $caughtPartial);

    // 2F. Bill with paid_amount > 0 (even if payment_status is 'unpaid' due to edge case) rejects items_json
    $edgeBill = Bill::create([
        'patient_id'     => $patientA->id,
        'bill_number'    => Bill::generateBillNumber(),
        'bill_date'      => date('Y-m-d'),
        'amount'         => 150.00,
        'discount'       => 0,
        'tax'            => 0,
        'total'          => 150.00,
        'paid_amount'    => 10.00, // Non-zero receipts recorded
        'payment_status' => 'unpaid',
    ]);
    $updateReqEdge = Request::create("/bills/{$edgeBill->id}", 'PUT', [
        'patient_id' => $patientA->id,
        'amount'     => 150.00,
        'items_json' => json_encode([
            ['type' => 'operation', 'id' => $newOp->id, 'name' => 'New Op', 'amount' => 100.00],
        ]),
    ]);
    $caughtEdge = false;
    try {
        $ctrl->update($updateReqEdge, $edgeBill);
    } catch (ValidationException $e) {
        $caughtEdge = true;
    }
    test_ok("FIN-P5-02: Bill with paid_amount > 0 rejects items_json modification", $caughtEdge);

    // 2G. AJAX / JSON request receives 422 JSON response
    $updateReqJson = Request::create("/bills/{$paidBill->id}", 'PUT', [
        'patient_id' => $patientA->id,
        'amount'     => 180.00,
        'items_json' => json_encode([]),
    ], [], [], ['HTTP_ACCEPT' => 'application/json', 'HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest']);

    $jsonResp = $ctrl->update($updateReqJson, $paidBill);
    test_ok("FIN-P5-02: AJAX request returns 422 status code",
        $jsonResp->getStatusCode() === 422, "status: " . $jsonResp->getStatusCode());
    $jsonContent = json_decode($jsonResp->getContent(), true);
    test_ok("FIN-P5-02: AJAX response contains success = false",
        isset($jsonContent['success']) && $jsonContent['success'] === false);

    // 2H. Metadata-only update (no items_json / radiology / lab) SUCCEEDS on paid bill
    $updateReqMeta = Request::create("/bills/{$paidBill->id}", 'PUT', [
        'patient_id'    => $patientA->id,
        'amount'        => 180.00,
        'due_date'      => date('Y-m-d', strtotime('+7 days')),
        'notes'         => 'Updated metadata notes on paid bill',
        'serial_number' => 'SER-P6-' . uniqid(),
    ]);

    $metaResp = $ctrl->update($updateReqMeta, $paidBill);
    $freshPaidBill = $paidBill->fresh();
    test_ok("FIN-P5-02: Metadata update succeeds on paid bill",
        str_contains($freshPaidBill->notes, 'Updated metadata notes on paid bill'));
    test_ok("FIN-P5-02: Paid bill payment_status remains 'paid'",
        $freshPaidBill->payment_status === 'paid');
    test_ok("FIN-P5-02: Paid bill paid_amount remains unchanged",
        (float)$freshPaidBill->paid_amount === 180.00);

    // 2I. Unpaid bill allows service-item changes (regression check)
    $unpaidOp1 = $factories['operation']();
    $unpaidOp2 = $factories['operation']();
    $unpaidBill = Bill::create([
        'patient_id'     => $patientA->id,
        'bill_number'    => Bill::generateBillNumber(),
        'bill_date'      => date('Y-m-d'),
        'amount'         => 100.00,
        'discount'       => 0,
        'tax'            => 0,
        'total'          => 100.00,
        'paid_amount'    => 0.00,
        'payment_status' => 'unpaid',
    ]);
    $unpaidOp1->update(['bill_id' => $unpaidBill->id]);

    // Edit unpaid bill: remove unpaidOp1, add unpaidOp2
    $updateReqUnpaid = Request::create("/bills/{$unpaidBill->id}", 'PUT', [
        'patient_id' => $patientA->id,
        'amount'     => 100.00,
        'items_json' => json_encode([
            ['type' => 'operation', 'id' => $unpaidOp2->id, 'name' => 'Op2', 'amount' => 100.00],
        ]),
    ]);

    $ctrl->update($updateReqUnpaid, $unpaidBill);
    test_ok("FIN-P5-02 (regression): Unpaid bill allows service composition edit",
        $unpaidOp1->fresh()->bill_id === null, "unpaidOp1 bill_id: " . $unpaidOp1->fresh()->bill_id);
    test_ok("FIN-P5-02 (regression): Newly linked service item on unpaid bill receives bill_id",
        $unpaidOp2->fresh()->bill_id === $unpaidBill->id, "unpaidOp2 bill_id: " . $unpaidOp2->fresh()->bill_id);

} catch (\Throwable $e) {
    echo "FATAL EXCEPTION: " . $e->getMessage() . "\n";
    echo $e->getTraceAsString() . "\n";
    $failed++;
} finally {
    DB::rollBack();
}

echo "\n========================================================================\n";
echo "Phase 6 Results: $passed Passed, $failed Failed\n";
echo "========================================================================\n";

exit($failed > 0 ? 1 : 0);
