<?php

/**
 * Focused Automated Test Suite: HMS Phase 4 — Targeted Security & Duplicate-Billing Corrections
 * SEC-P3-01 & FIN-P3-02 Verification
 *
 * Covers:
 * 1. SEC-P3-01: Ownership and existence validation across all 6 categories:
 *    - operation (Operation)
 *    - ambulance (AmbulanceTrip)
 *    - blood_bank (BloodIssue)
 *    - emergency (EmergencyCase)
 *    - anc_visit (MaternityAncVisit)
 *    - delivery (MaternityDelivery)
 * 2. SEC-P3-01: Already-billed rejection in store() and update().
 * 3. SEC-P3-01: update() permits records already attached to current bill.
 * 4. FIN-P3-02: bill_id persistence on successful store().
 * 5. FIN-P3-02: bill_id persistence on newly added records in update().
 * 6. FIN-P3-02: Safe unlinking (bill_id = null) when item is removed in update().
 * 7. FIN-P3-02: Deduplication verified in patient-wide unbilled discovery.
 * 8. Category-specific restrictions: cancelled operation rejected, paid items rejected.
 * 9. Transactional atomicity: 0 partial changes on validation failure.
 *
 * Run: C:\xampp\php\php.exe tests\test_phase4_sec_p3_01_fin_p3_02.php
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
use App\Models\Operation;
use App\Models\AmbulanceTrip;
use App\Models\BloodIssue;
use App\Models\EmergencyCase;
use App\Models\MaternityAncVisit;
use App\Models\MaternityDelivery;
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
echo "HMS Phase 4: Targeted Security (SEC-P3-01) & Duplicate Billing (FIN-P3-02)\n";
echo "========================================================================\n\n";

DB::beginTransaction();

try {
    $authUser = User::first() ?? User::factory()->create();
    auth()->setUser($authUser);

    $ctrl = new BillController();

    // Setup Patients
    $patientA = Patient::create([
        'first_name' => 'Phase 4 Patient A',
        'gender'     => 'Male',
        'phone'      => '1111111111',
    ]);

    $patientB = Patient::create([
        'first_name' => 'Phase 4 Patient B',
        'gender'     => 'Female',
        'phone'      => '2222222222',
    ]);

    // Reference records for foreign keys
    $ambId = DB::table('ambulances')->insertGetId([
        'vehicle_number' => 'AMB-' . uniqid(),
        'vehicle_type'   => 'Basic Life Support',
        'model'          => 'Transit',
        'brand'          => 'Ford',
        'fuel_type'      => 'Diesel',
        'created_at'     => now(),
        'updated_at'     => now(),
    ]);

    $driverId = DB::table('ambulance_drivers')->insertGetId([
        'name'           => 'Test Driver',
        'license_number' => 'LIC-' . uniqid(),
        'license_expiry' => '2030-01-01',
        'phone'          => '5555555555',
        'created_at'     => now(),
        'updated_at'     => now(),
    ]);

    $ambReqId = DB::table('ambulance_requests')->insertGetId([
        'request_number'  => 'AR-' . uniqid(),
        'pickup_location' => 'Residence A',
        'destination'     => 'Hospital Main',
        'request_date'    => date('Y-m-d'),
        'request_time'    => '09:00:00',
        'created_at'      => now(),
        'updated_at'      => now(),
    ]);

    $matAId = DB::table('maternities')->insertGetId([
        'maternity_number' => 'MAT-A-' . uniqid(),
        'patient_id'       => $patientA->id,
        'created_at'       => now(),
        'updated_at'       => now(),
    ]);

    $matBId = DB::table('maternities')->insertGetId([
        'maternity_number' => 'MAT-B-' . uniqid(),
        'patient_id'       => $patientB->id,
        'created_at'       => now(),
        'updated_at'       => now(),
    ]);

    $existingOtherBill = Bill::create([
        'patient_id'     => $patientA->id,
        'bill_number'    => Bill::generateBillNumber(),
        'bill_date'      => date('Y-m-d'),
        'amount'         => 100.00,
        'discount'       => 0,
        'tax'            => 0,
        'total'          => 100.00,
        'payment_status' => 'unpaid',
    ]);

    echo "── 1. SEC-P3-01: Ownership & Existence Validation in store() ─────────────\n";

    $categories = [
        'operation' => [
            'model' => Operation::class,
            'factory' => fn($pId, $extra = []) => Operation::create(array_merge([
                'patient_id'       => $pId,
                'operation_number' => 'OT-' . uniqid(),
                'operation_date'   => now(),
                'operation_type'   => 'General Surgery',
                'status'           => 'completed',
            ], $extra)),
        ],
        'ambulance' => [
            'model' => AmbulanceTrip::class,
            'factory' => fn($pId, $extra = []) => AmbulanceTrip::create(array_merge([
                'patient_id'           => $pId,
                'trip_number'          => 'AT-' . uniqid(),
                'ambulance_request_id' => $ambReqId,
                'ambulance_id'         => $ambId,
                'driver_id'            => $driverId,
                'charges'              => 75.00,
                'payment_status'       => 'unpaid',
            ], $extra)),
        ],
        'blood_bank' => [
            'model' => BloodIssue::class,
            'factory' => fn($pId, $extra = []) => BloodIssue::create(array_merge([
                'patient_id'     => $pId,
                'issue_number'   => 'BSI-' . uniqid(),
                'blood_group'    => 'O+',
                'units_issued'   => 1,
                'issue_date'     => date('Y-m-d'),
                'billing_status' => 'unbilled',
            ], $extra)),
        ],
        'emergency' => [
            'model' => EmergencyCase::class,
            'factory' => fn($pId, $extra = []) => EmergencyCase::create(array_merge([
                'patient_id'   => $pId,
                'case_number'  => 'ER-' . uniqid(),
                'arrival_at'   => now(),
                'status'       => 'admitted',
                'triage_level' => 'moderate',
            ], $extra)),
        ],
        'anc_visit' => [
            'model' => MaternityAncVisit::class,
            'factory' => fn($pId, $extra = []) => MaternityAncVisit::create(array_merge([
                'patient_id'     => $pId,
                'maternity_id'   => ($pId === $patientA->id ? $matAId : $matBId),
                'visit_number'   => 'ANC-' . uniqid(),
                'visit_date'     => date('Y-m-d'),
                'charges'        => 50.00,
                'payment_status' => 'unpaid',
            ], $extra)),
        ],
        'delivery' => [
            'model' => MaternityDelivery::class,
            'factory' => fn($pId, $extra = []) => MaternityDelivery::create(array_merge([
                'patient_id'      => $pId,
                'maternity_id'    => ($pId === $patientA->id ? $matAId : $matBId),
                'delivery_number' => 'DEL-' . uniqid(),
                'delivery_date'   => now(),
                'delivery_type'   => 'Normal',
                'charges'         => 200.00,
                'delivery_status' => 'successful',
            ], $extra)),
        ],
    ];

    foreach ($categories as $type => $info) {
        $factory = $info['factory'];

        // Case A: Valid record belonging to patient A accepted
        $recA = $factory($patientA->id);
        $reqData = [
            'patient_id'     => $patientA->id,
            'bill_date'      => date('Y-m-d'),
            'amount'         => 100.00,
            'payment_status' => 'unpaid',
            'items_json'     => json_encode([['type' => $type, 'id' => $recA->id, 'amount' => 100]]),
        ];
        try {
            $req = Request::create('/bills', 'POST', $reqData);
            $app->instance('request', $req);
            $resp = $ctrl->store($req);
            test_ok("store() accepts valid {$type} belonging to patient", $resp->getStatusCode() === 302 || $resp->getStatusCode() === 200);
        } catch (\Throwable $e) {
            test_ok("store() accepts valid {$type} belonging to patient", false, $e->getMessage());
        }

        // Case B: Cross-patient record (Patient B's record submitted for Patient A) -> rejected 422
        $recB = $factory($patientB->id);
        $reqDataCross = [
            'patient_id'     => $patientA->id,
            'bill_date'      => date('Y-m-d'),
            'amount'         => 100.00,
            'payment_status' => 'unpaid',
            'items_json'     => json_encode([['type' => $type, 'id' => $recB->id, 'amount' => 100]]),
        ];
        try {
            $req = Request::create('/bills', 'POST', $reqDataCross);
            $app->instance('request', $req);
            $ctrl->store($req);
            test_ok("store() rejects cross-patient {$type}", false, 'Expected ValidationException');
        } catch (ValidationException $e) {
            $msg = implode(' ', array_merge(...array_values($e->errors())));
            test_ok("store() rejects cross-patient {$type}", str_contains($msg, 'does not belong'), $msg);
        } catch (\Throwable $e) {
            test_ok("store() rejects cross-patient {$type}", false, 'Wrong exception: ' . get_class($e));
        }

        // Case C: Nonexistent ID -> rejected 422
        $reqDataNonexistent = [
            'patient_id'     => $patientA->id,
            'bill_date'      => date('Y-m-d'),
            'amount'         => 100.00,
            'payment_status' => 'unpaid',
            'items_json'     => json_encode([['type' => $type, 'id' => 999999, 'amount' => 100]]),
        ];
        try {
            $req = Request::create('/bills', 'POST', $reqDataNonexistent);
            $app->instance('request', $req);
            $ctrl->store($req);
            test_ok("store() rejects nonexistent {$type} ID", false, 'Expected ValidationException');
        } catch (ValidationException $e) {
            $msg = implode(' ', array_merge(...array_values($e->errors())));
            test_ok("store() rejects nonexistent {$type} ID", str_contains($msg, 'does not exist'), $msg);
        } catch (\Throwable $e) {
            test_ok("store() rejects nonexistent {$type} ID", false, 'Wrong exception: ' . get_class($e));
        }

        // Case D: Already-billed record (bill_id already set to other bill) -> rejected 422
        $recBilled = $factory($patientA->id, ['bill_id' => $existingOtherBill->id]);
        $reqDataBilled = [
            'patient_id'     => $patientA->id,
            'bill_date'      => date('Y-m-d'),
            'amount'         => 100.00,
            'payment_status' => 'unpaid',
            'items_json'     => json_encode([['type' => $type, 'id' => $recBilled->id, 'amount' => 100]]),
        ];
        try {
            $req = Request::create('/bills', 'POST', $reqDataBilled);
            $app->instance('request', $req);
            $ctrl->store($req);
            test_ok("store() rejects already-billed {$type}", false, 'Expected ValidationException');
        } catch (ValidationException $e) {
            $msg = implode(' ', array_merge(...array_values($e->errors())));
            test_ok("store() rejects already-billed {$type}", str_contains($msg, 'already been billed'), $msg);
        } catch (\Throwable $e) {
            test_ok("store() rejects already-billed {$type}", false, 'Wrong exception: ' . get_class($e));
        }
    }

    echo "\n── 2. FIN-P3-02: Persistence of bill_id on Successful store() ───────────\n";

    // Create fresh unbilled records for each category
    $freshRecords = [];
    $itemsJsonPayload = [];
    foreach ($categories as $type => $info) {
        $rec = $info['factory']($patientA->id);
        $freshRecords[$type] = $rec;
        $itemsJsonPayload[] = [
            'type'   => $type,
            'id'     => $rec->id,
            'amount' => 50.00,
        ];
    }

    $multiReqData = [
        'patient_id'     => $patientA->id,
        'bill_date'      => date('Y-m-d'),
        'amount'         => 300.00,
        'payment_status' => 'unpaid',
        'items_json'     => json_encode($itemsJsonPayload),
    ];
    $req = Request::create('/bills', 'POST', $multiReqData);
    $app->instance('request', $req);
    $resp = $ctrl->store($req);
    test_ok("Consolidated bill created successfully with all 6 categories", $resp->getStatusCode() === 302 || $resp->getStatusCode() === 200);

    $createdBill = Bill::where('patient_id', $patientA->id)->latest('id')->first();
    test_ok("Created bill retrieved from database", $createdBill !== null);

    foreach ($freshRecords as $type => $rec) {
        $rec->refresh();
        test_ok("FIN-P3-02: {$type} record #{$rec->id} persisted bill_id = {$createdBill->id}", (int)$rec->bill_id === (int)$createdBill->id);
    }

    echo "\n── 3. FIN-P3-02: Discovery Excludes Billed Records ─────────────────────\n";

    $discoveryReq = Request::create('/bills/appointment-services', 'GET', [
        'patient_id' => $patientA->id,
        'scope'      => 'all',
    ]);
    $app->instance('request', $discoveryReq);
    $discResp = $ctrl->getAppointmentServices($discoveryReq);
    $discData = json_decode($discResp->getContent(), true);
    $returnedServices = $discData['services'] ?? [];

    foreach ($freshRecords as $type => $rec) {
        $isFound = false;
        foreach ($returnedServices as $svc) {
            if ($svc['type'] === $type && (int)$svc['id'] === (int)$rec->id) {
                $isFound = true;
                break;
            }
        }
        test_ok("Discovery excludes already-billed {$type} record #{$rec->id}", !$isFound);
    }

    echo "\n── 4. SEC-P3-01 & FIN-P3-02: update() Behavior (Retain, Add, Unlink, Reject) ─\n";

    $newAnc = $categories['anc_visit']['factory']($patientA->id);
    $newDelivery = $categories['delivery']['factory']($patientA->id);
    $otherBillRecord = $categories['operation']['factory']($patientA->id, ['bill_id' => $existingOtherBill->id]);

    // Test rejection of other bill's record in update()
    $badUpdatePayload = [
        ['type' => 'operation', 'id' => $otherBillRecord->id, 'amount' => 50],
    ];
    $updateReqBad = Request::create("/bills/{$createdBill->id}", 'PUT', [
        'patient_id'     => $patientA->id,
        'bill_date'      => date('Y-m-d'),
        'amount'         => 300.00,
        'payment_status' => 'unpaid',
        'items_json'     => json_encode($badUpdatePayload),
    ]);
    try {
        $app->instance('request', $updateReqBad);
        $ctrl->update($updateReqBad, $createdBill);
        test_ok("update() rejects item belonging to another bill", false, 'Expected ValidationException');
    } catch (ValidationException $e) {
        $msg = implode(' ', array_merge(...array_values($e->errors())));
        test_ok("update() rejects item belonging to another bill", str_contains($msg, 'already been billed'), $msg);
    } catch (\Throwable $e) {
        test_ok("update() rejects item belonging to another bill", false, 'Wrong exception: ' . get_class($e));
    }

    // Now perform valid update:
    // Retain: operation, ambulance
    // Removed: blood_bank, emergency, old anc_visit, old delivery
    // Added: $newAnc, $newDelivery
    $validUpdatePayload = [
        ['type' => 'operation',  'id' => $freshRecords['operation']->id, 'amount' => 50],
        ['type' => 'ambulance',  'id' => $freshRecords['ambulance']->id, 'amount' => 50],
        ['type' => 'anc_visit',  'id' => $newAnc->id,                    'amount' => 50],
        ['type' => 'delivery',   'id' => $newDelivery->id,               'amount' => 50],
    ];
    $updateReqValid = Request::create("/bills/{$createdBill->id}", 'PUT', [
        'patient_id'     => $patientA->id,
        'bill_date'      => date('Y-m-d'),
        'amount'         => 200.00,
        'payment_status' => 'unpaid',
        'items_json'     => json_encode($validUpdatePayload),
    ]);
    $app->instance('request', $updateReqValid);
    $updateResp = $ctrl->update($updateReqValid, $createdBill);
    test_ok("update() succeeds with retained, added, and removed items", $updateResp->getStatusCode() === 302 || $updateResp->getStatusCode() === 200);

    // Verify retained items: still have bill_id = $createdBill->id
    $freshRecords['operation']->refresh();
    test_ok("update() retains Operation #{$freshRecords['operation']->id} with bill_id", (int)$freshRecords['operation']->bill_id === (int)$createdBill->id);
    $freshRecords['ambulance']->refresh();
    test_ok("update() retains AmbulanceTrip #{$freshRecords['ambulance']->id} with bill_id", (int)$freshRecords['ambulance']->bill_id === (int)$createdBill->id);

    // Verify removed items: safely unlinked (bill_id IS NULL)
    $freshRecords['blood_bank']->refresh();
    test_ok("update() unlinks removed BloodIssue #{$freshRecords['blood_bank']->id} (bill_id is NULL)", $freshRecords['blood_bank']->bill_id === null);
    $freshRecords['emergency']->refresh();
    test_ok("update() unlinks removed EmergencyCase #{$freshRecords['emergency']->id} (bill_id is NULL)", $freshRecords['emergency']->bill_id === null);

    // Verify newly added items: linked to bill_id = $createdBill->id
    $newAnc->refresh();
    test_ok("update() links newly added MaternityAncVisit #{$newAnc->id} to bill_id", (int)$newAnc->bill_id === (int)$createdBill->id);
    $newDelivery->refresh();
    test_ok("update() links newly added MaternityDelivery #{$newDelivery->id} to bill_id", (int)$newDelivery->bill_id === (int)$createdBill->id);

    echo "\n── 5. Category-Specific Eligibility & Restrictions ───────────────────\n";

    // Cancelled operation cannot be billed
    $cancelledOp = $categories['operation']['factory']($patientA->id, ['status' => 'cancelled']);
    $cancelReq = Request::create('/bills', 'POST', [
        'patient_id'     => $patientA->id,
        'bill_date'      => date('Y-m-d'),
        'amount'         => 100.00,
        'payment_status' => 'unpaid',
        'items_json'     => json_encode([['type' => 'operation', 'id' => $cancelledOp->id, 'amount' => 100]]),
    ]);
    try {
        $app->instance('request', $cancelReq);
        $ctrl->store($cancelReq);
        test_ok("store() rejects cancelled operation", false, 'Expected ValidationException');
    } catch (ValidationException $e) {
        $msg = implode(' ', array_merge(...array_values($e->errors())));
        test_ok("store() rejects cancelled operation", str_contains($msg, 'cancelled'), $msg);
    } catch (\Throwable $e) {
        test_ok("store() rejects cancelled operation", false, 'Wrong exception: ' . get_class($e));
    }

    // Paid ambulance trip cannot be billed
    $paidTrip = $categories['ambulance']['factory']($patientA->id, ['payment_status' => 'paid']);
    $paidTripReq = Request::create('/bills', 'POST', [
        'patient_id'     => $patientA->id,
        'bill_date'      => date('Y-m-d'),
        'amount'         => 100.00,
        'payment_status' => 'unpaid',
        'items_json'     => json_encode([['type' => 'ambulance', 'id' => $paidTrip->id, 'amount' => 100]]),
    ]);
    try {
        $app->instance('request', $paidTripReq);
        $ctrl->store($paidTripReq);
        test_ok("store() rejects already-paid ambulance trip", false, 'Expected ValidationException');
    } catch (ValidationException $e) {
        $msg = implode(' ', array_merge(...array_values($e->errors())));
        test_ok("store() rejects already-paid ambulance trip", str_contains($msg, 'already been paid'), $msg);
    } catch (\Throwable $e) {
        test_ok("store() rejects already-paid ambulance trip", false, 'Wrong exception: ' . get_class($e));
    }

    echo "\n── 6. Transactional Atomicity: Validation Failure Leaves 0 Partial Changes ─\n";

    $billCountBefore = Bill::count();
    $validOp = $categories['operation']['factory']($patientA->id);
    $invalidRecB = $categories['delivery']['factory']($patientB->id); // Cross-patient!

    $atomicReq = Request::create('/bills', 'POST', [
        'patient_id'     => $patientA->id,
        'bill_date'      => date('Y-m-d'),
        'amount'         => 200.00,
        'payment_status' => 'unpaid',
        'items_json'     => json_encode([
            ['type' => 'operation', 'id' => $validOp->id, 'amount' => 100],
            ['type' => 'delivery',  'id' => $invalidRecB->id, 'amount' => 100],
        ]),
    ]);
    try {
        $app->instance('request', $atomicReq);
        $ctrl->store($atomicReq);
        test_ok("Atomic failure: rejection expected", false);
    } catch (ValidationException $e) {
        test_ok("Atomic failure: rejection occurred on cross-patient item in mixed payload", true);
    }

    $billCountAfter = Bill::count();
    test_ok("Atomic integrity: exactly 0 bills created on validation failure", $billCountBefore === $billCountAfter);

    $validOp->refresh();
    test_ok("Atomic integrity: valid item's bill_id remains NULL after sibling failure", $validOp->bill_id === null);

} finally {
    DB::rollBack();
    echo "\nDatabase transaction cleanly rolled back. Zero test records leaked.\n";
}

echo "\n========================================================================\n";
echo "Phase 4 Focused Test Suite Results: {$passed} Passed, {$failed} Failed\n";
echo "========================================================================\n";

if ($failed > 0) {
    exit(1);
}
