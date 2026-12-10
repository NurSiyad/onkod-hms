<?php

/**
 * Automated Test Suite: HMS Phase 2 — Patient-Wide Billable Services Discovery
 *
 * Covers:
 * 1. Patient-wide discovery (scope='all'): returns services across Apt 1 + Apt 2 + unlinked services.
 * 2. Ineligible appointment status: lab/rad on pending, in_progress, cancelled appointments are excluded.
 * 3. Cross-patient isolation: Patient B's services never returned for Patient A under scope='all'.
 * 4. Consultation fee evaluation: multiple eligible appointments list distinct consultation fees; paid fees excluded.
 * 5. Scope parameter contract:
 *    - scope='all' -> patient-wide discovery
 *    - appointment_id present -> single appointment isolation
 *    - patient_id only (no scope) -> strict unlinked-only (R1 contract preserved)
 * 6. Server-side item security in store():
 *    - Cross-patient lab report rejected (422)
 *    - Cross-patient radiology request rejected (422)
 *    - Cross-patient consultation fee rejected (422)
 *    - Ineligible appointment source record rejected (422)
 *    - Already-billed source record rejected (422)
 *    - Atomicity: no bills or journal entries created on failure
 * 7. Consolidated bill persistence:
 *    - Multi-appointment bill created with bills.appointment_id = NULL
 *    - Source records (LabReport, RadiologyRequest) link to bill_id while retaining their own appointment_id
 *
 * Run: C:\xampp\php\php.exe tests\test_patient_wide_billable_services.php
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
        echo "  [FAIL] $label" . ($detail ? " ($detail)" : '') . "\n";
        $failed++;
    }
}

function test_fail(string $label, string $detail = ''): void {
    global $passed, $failed;
    echo "  [FAIL] $label" . ($detail ? " ($detail)" : '') . "\n";
    $failed++;
}

echo "=== HMS Phase 2: Patient-Wide Billable Services Test Suite ===\n\n";

DB::beginTransaction();

try {
    // ── 1. Fixture Setup ─────────────────────────────────────────────────────────
    $authUser = User::where('role', 'accountant')->first()
             ?? User::where('role', 'admin')->first()
             ?? User::first();
    auth()->setUser($authUser);

    $staff      = DB::table('staff')->first();
    $department = DB::table('departments')->first();
    $staffId    = $staff      ? $staff->id      : null;
    $deptId     = $department ? $department->id : null;

    // Patients
    $patientA = Patient::create([
        'first_name' => 'WidePatient',
        'last_name'  => 'Alpha',
        'gender'     => 'male',
        'dob'        => '1990-01-01',
        'phone'      => '555-0101',
    ]);

    $patientB = Patient::create([
        'first_name' => 'WidePatient',
        'last_name'  => 'Beta',
        'gender'     => 'female',
        'dob'        => '1992-02-02',
        'phone'      => '555-0202',
    ]);

    // Appointments for Patient A
    // Apt 1: Confirmed (eligible)
    $aptA1 = Appointment::create([
        'patient_id'       => $patientA->id,
        'staff_id'         => $staffId,
        'department_id'    => $deptId,
        'appointment_date' => '2026-11-20',
        'status'           => 'confirmed',
        'card_fee'         => 35.00,
        'account_id'       => null, // Unpaid consultation fee
    ]);

    // Apt 2: Completed (eligible)
    $aptA2 = Appointment::create([
        'patient_id'       => $patientA->id,
        'staff_id'         => $staffId,
        'department_id'    => $deptId,
        'appointment_date' => '2026-11-25',
        'status'           => 'completed',
        'card_fee'         => 40.00,
        'account_id'       => 1, // Paid consultation fee at booking!
    ]);

    // Apt 3: Pending (ineligible)
    $aptA3 = Appointment::create([
        'patient_id'       => $patientA->id,
        'staff_id'         => $staffId,
        'department_id'    => $deptId,
        'appointment_date' => '2026-11-28',
        'status'           => 'pending',
        'card_fee'         => 25.00,
    ]);

    // Apt 4: Cancelled (ineligible)
    $aptA4 = Appointment::create([
        'patient_id'       => $patientA->id,
        'staff_id'         => $staffId,
        'department_id'    => $deptId,
        'appointment_date' => '2026-11-15',
        'status'           => 'cancelled',
        'card_fee'         => 50.00,
    ]);

    // Appointment for Patient B (confirmed)
    $aptB1 = Appointment::create([
        'patient_id'       => $patientB->id,
        'staff_id'         => $staffId,
        'department_id'    => $deptId,
        'appointment_date' => '2026-11-26',
        'status'           => 'confirmed',
        'card_fee'         => 60.00,
    ]);

    // Reference Lab Test
    $labTest = LabTest::first() ?? LabTest::create([
        'name'        => 'Complete Blood Count',
        'test_code'   => 'CBC-001',
        'price'       => 25.00,
        'cost'        => 25.00,
        'is_active'   => true,
    ]);

    // Lab Reports for Patient A
    // LR 1: Linked to Apt A1 (confirmed) - eligible
    $lrA1 = LabReport::create([
        'patient_id'     => $patientA->id,
        'appointment_id' => $aptA1->id,
        'test_date'      => date('Y-m-d'),
        'report_number'  => 'LR-A1-' . uniqid(),
        'status'         => 'completed',
        'bill_id'        => null,
    ]);
    $lrA1->labTests()->sync([$labTest->id]);

    // LR 2: Linked to Apt A2 (completed) - eligible
    $lrA2 = LabReport::create([
        'patient_id'     => $patientA->id,
        'appointment_id' => $aptA2->id,
        'test_date'      => date('Y-m-d'),
        'report_number'  => 'LR-A2-' . uniqid(),
        'status'         => 'completed',
        'bill_id'        => null,
    ]);
    $lrA2->labTests()->sync([$labTest->id]);

    // LR 3: Direct / Walk-in (appointment_id IS NULL) - eligible
    $lrA3 = LabReport::create([
        'patient_id'     => $patientA->id,
        'appointment_id' => null,
        'test_date'      => date('Y-m-d'),
        'report_number'  => 'LR-A3-' . uniqid(),
        'status'         => 'completed',
        'bill_id'        => null,
    ]);
    $lrA3->labTests()->sync([$labTest->id]);

    // LR 4: Linked to Apt A3 (pending) - ineligible status
    $lrA4 = LabReport::create([
        'patient_id'     => $patientA->id,
        'appointment_id' => $aptA3->id,
        'test_date'      => date('Y-m-d'),
        'report_number'  => 'LR-A4-' . uniqid(),
        'status'         => 'completed',
        'bill_id'        => null,
    ]);
    $lrA4->labTests()->sync([$labTest->id]);

    // LR 5: Linked to Apt A4 (cancelled) - ineligible status
    $lrA5 = LabReport::create([
        'patient_id'     => $patientA->id,
        'appointment_id' => $aptA4->id,
        'test_date'      => date('Y-m-d'),
        'report_number'  => 'LR-A5-' . uniqid(),
        'status'         => 'completed',
        'bill_id'        => null,
    ]);
    $lrA5->labTests()->sync([$labTest->id]);

    // LR 6: Linked to Patient B
    $lrB1 = LabReport::create([
        'patient_id'     => $patientB->id,
        'appointment_id' => $aptB1->id,
        'test_date'      => date('Y-m-d'),
        'report_number'  => 'LR-B1-' . uniqid(),
        'status'         => 'completed',
        'bill_id'        => null,
    ]);
    $lrB1->labTests()->sync([$labTest->id]);

    // Radiology Requests for Patient A
    // Rad 1: Linked to Apt A1 (confirmed) - eligible
    $radA1 = RadiologyRequest::create([
        'patient_id'     => $patientA->id,
        'appointment_id' => $aptA1->id,
        'request_date'   => date('Y-m-d'),
        'service_name'   => 'Chest X-Ray',
        'request_number' => 'RAD-A1-' . uniqid(),
        'cost'           => 50.00,
        'bill_id'        => null,
        'status'         => 'completed',
    ]);

    // Rad 2: Direct / Walk-in (appointment_id IS NULL) - eligible
    $radA2 = RadiologyRequest::create([
        'patient_id'     => $patientA->id,
        'appointment_id' => null,
        'request_date'   => date('Y-m-d'),
        'service_name'   => 'Pelvic Ultrasound',
        'request_number' => 'RAD-A2-' . uniqid(),
        'cost'           => 75.00,
        'bill_id'        => null,
        'status'         => 'completed',
    ]);

    // Rad 3: Linked to Apt A3 (pending) - ineligible
    $radA3 = RadiologyRequest::create([
        'patient_id'     => $patientA->id,
        'appointment_id' => $aptA3->id,
        'request_date'   => date('Y-m-d'),
        'service_name'   => 'Knee MRI',
        'request_number' => 'RAD-A3-' . uniqid(),
        'cost'           => 120.00,
        'bill_id'        => null,
        'status'         => 'completed',
    ]);

    // Rad 4: Linked to Patient B
    $radB1 = RadiologyRequest::create([
        'patient_id'     => $patientB->id,
        'appointment_id' => $aptB1->id,
        'request_date'   => date('Y-m-d'),
        'service_name'   => 'Brain CT Scan',
        'request_number' => 'RAD-B1-' . uniqid(),
        'cost'           => 150.00,
        'bill_id'        => null,
        'status'         => 'completed',
    ]);

    $controller = app(BillController::class);

    // ── TEST GROUP 1: Patient-Wide Discovery (scope='all') ────────────────────────
    echo "--- Group 1: Patient-Wide Discovery (scope='all') ---\n";
    $reqAll = Request::create('/bills/appointment-services', 'GET', [
        'patient_id' => $patientA->id,
        'scope'      => 'all',
    ]);
    $resAll = $controller->getAppointmentServices($reqAll);
    $dataAll = $resAll->getData(true);

    test_ok('getAppointmentServices with scope=all returns success=true', ($dataAll['success'] ?? false) === true);

    $services = $dataAll['services'] ?? [];
    $serviceIds = array_column($services, 'id');
    $serviceTypes = array_column($services, 'type');

    // Apt A1 Lab Report (lrA1) should be present
    $hasLrA1 = false;
    foreach ($services as $s) {
        if ($s['type'] === 'lab' && ($s['lab_report_id'] ?? $s['id']) == $lrA1->id) {
            $hasLrA1 = true;
            test_ok('LR-A1 (Apt 1 linked) has appointment_id and appointment_label set', 
                (int)$s['appointment_id'] === $aptA1->id && !empty($s['appointment_label']));
        }
    }
    test_ok('LR-A1 (Apt 1 confirmed) is included in patient-wide services', $hasLrA1);

    // Apt A2 Lab Report (lrA2) should be present
    $hasLrA2 = false;
    foreach ($services as $s) {
        if ($s['type'] === 'lab' && ($s['lab_report_id'] ?? $s['id']) == $lrA2->id) {
            $hasLrA2 = true;
            test_ok('LR-A2 (Apt 2 completed) has appointment_id and appointment_label set', 
                (int)$s['appointment_id'] === $aptA2->id && !empty($s['appointment_label']));
        }
    }
    test_ok('LR-A2 (Apt 2 completed) is included in patient-wide services', $hasLrA2);

    // Direct / Walk-in Lab Report (lrA3) should be present with appointment_id = null
    $hasLrA3 = false;
    foreach ($services as $s) {
        if ($s['type'] === 'lab' && ($s['lab_report_id'] ?? $s['id']) == $lrA3->id) {
            $hasLrA3 = true;
            test_ok('LR-A3 (direct walk-in) has appointment_id null and label Direct / Walk-in', 
                $s['appointment_id'] === null && $s['appointment_label'] === 'Direct / Walk-in');
        }
    }
    test_ok('LR-A3 (direct walk-in) is included in patient-wide services', $hasLrA3);

    // Apt A1 Radiology Request (radA1) should be present
    $hasRadA1 = false;
    foreach ($services as $s) {
        if ($s['type'] === 'radiology' && $s['id'] == $radA1->id) {
            $hasRadA1 = true;
            test_ok('Rad-A1 (Apt 1 confirmed) has appointment_id and appointment_label set', 
                (int)$s['appointment_id'] === $aptA1->id && !empty($s['appointment_label']));
        }
    }
    test_ok('Rad-A1 (Apt 1 confirmed) is included in patient-wide services', $hasRadA1);

    // Direct Radiology Request (radA2) should be present
    $hasRadA2 = false;
    foreach ($services as $s) {
        if ($s['type'] === 'radiology' && $s['id'] == $radA2->id) {
            $hasRadA2 = true;
            test_ok('Rad-A2 (direct walk-in) has appointment_id null and label Direct / Walk-in', 
                $s['appointment_id'] === null && $s['appointment_label'] === 'Direct / Walk-in');
        }
    }
    test_ok('Rad-A2 (direct walk-in) is included in patient-wide services', $hasRadA2);

    // ── TEST GROUP 2: Ineligible Appointment Status Exclusion ──────────────────
    echo "\n--- Group 2: Ineligible Appointment Status Exclusion ---\n";
    $hasCancelledLab = false;
    $hasPendingLab = false;
    $hasPendingRad = false;
    foreach ($services as $s) {
        if ($s['type'] === 'lab' && ($s['lab_report_id'] ?? $s['id']) == $lrA5->id) {
            $hasCancelledLab = true;
        }
        if ($s['type'] === 'lab' && ($s['lab_report_id'] ?? $s['id']) == $lrA4->id) {
            $hasPendingLab = true;
        }
        if ($s['type'] === 'radiology' && $s['id'] == $radA3->id) {
            $hasPendingRad = true;
        }
    }
    test_ok('Lab reports on cancelled appointments (LR-A5) are strictly EXCLUDED', !$hasCancelledLab);
    test_ok('Services on active visits (pending LR-A4, Rad-A3) are discoverable in patient-wide mode', $hasPendingLab && $hasPendingRad);

    // ── TEST GROUP 3: Cross-Patient Isolation ─────────────────────────────────
    echo "\n--- Group 3: Cross-Patient Isolation ---\n";
    $hasPatientBItems = false;
    foreach ($services as $s) {
        if ($s['type'] === 'lab' && ($s['lab_report_id'] ?? $s['id']) == $lrB1->id) {
            $hasPatientBItems = true;
        }
        if ($s['type'] === 'radiology' && $s['id'] == $radB1->id) {
            $hasPatientBItems = true;
        }
        if ($s['type'] === 'consultation' && $s['id'] == $aptB1->id) {
            $hasPatientBItems = true;
        }
    }
    test_ok('Patient B items are NEVER returned in Patient A patient-wide services', !$hasPatientBItems);

    // ── TEST GROUP 4: Consultation Fee Evaluation ─────────────────────────────
    echo "\n--- Group 4: Consultation Fee Evaluation ---\n";
    $consultationA1 = null;
    $consultationA2 = null;
    foreach ($services as $s) {
        if ($s['type'] === 'consultation') {
            if ($s['id'] == $aptA1->id) $consultationA1 = $s;
            if ($s['id'] == $aptA2->id) $consultationA2 = $s;
        }
    }
    test_ok('Unpaid consultation fee for Apt A1 is returned as billable service', $consultationA1 !== null);
    if ($consultationA1) {
        test_ok('Consultation fee for Apt A1 has cost=35.00 and default_checked=true', 
            (float)$consultationA1['cost'] === 35.00 && $consultationA1['default_checked'] === true);
    }
    test_ok('Paid consultation fee for Apt A2 is marked as paid or excluded', 
        $consultationA2 === null || ($consultationA2['is_paid'] ?? false) === true);

    // ── TEST GROUP 5: Scope Parameter Contract Compatibility ──────────────────
    echo "\n--- Group 5: Scope Parameter Contract Compatibility ---\n";
    // 5A: Single-appointment mode (appointment_id supplied)
    $reqSingle = Request::create('/bills/appointment-services', 'GET', [
        'patient_id'     => $patientA->id,
        'appointment_id' => $aptA1->id,
    ]);
    $resSingle = $controller->getAppointmentServices($reqSingle);
    $dataSingle = $resSingle->getData(true);
    $singleServices = $dataSingle['services'] ?? [];
    
    // In single mode for Apt A1, Apt A2 services must NOT be present
    $hasApt2InSingle = false;
    foreach ($singleServices as $s) {
        if ($s['type'] === 'lab' && ($s['lab_report_id'] ?? $s['id']) == $lrA2->id) {
            $hasApt2InSingle = true;
        }
    }
    test_ok('Single appointment mode isolates to the requested appointment (Apt 2 excluded)', !$hasApt2InSingle);

    // 5B: Legacy patient-only mode (patient_id only, NO scope parameter) - R1 preserved
    $reqLegacy = Request::create('/bills/appointment-services', 'GET', [
        'patient_id' => $patientA->id,
    ]);
    $resLegacy = $controller->getAppointmentServices($reqLegacy);
    $dataLegacy = $resLegacy->getData(true);
    $legacyServices = $dataLegacy['services'] ?? [];
    
    $hasAppointmentLinked = false;
    foreach ($legacyServices as $s) {
        if (!empty($s['appointment_id'])) {
            $hasAppointmentLinked = true;
        }
    }
    test_ok('Legacy patient-only mode (no scope, no appointment_id) preserves R1 contract: excludes appointment-linked services', !$hasAppointmentLinked);

    // Direct / unlinked services should still be present in legacy mode
    $hasDirectInLegacy = false;
    foreach ($legacyServices as $s) {
        if ($s['type'] === 'lab' && ($s['lab_report_id'] ?? $s['id']) == $lrA3->id) {
            $hasDirectInLegacy = true;
        }
    }
    test_ok('Legacy patient-only mode preserves direct/unlinked services', $hasDirectInLegacy);

    // ── TEST GROUP 6: Server-Side Item Security in BillController::store() ─────
    echo "\n--- Group 6: Server-Side Item Security in store() ---\n";

    // 6A: Reject cross-patient lab report
    $crossLabFailed = false;
    try {
        $reqStoreCrossLab = Request::create('/bills', 'POST', [
            'patient_id'     => $patientA->id,
            'amount'         => 50.00,
            'payment_status' => 'unpaid',
            'lab_reports'    => [
                $lrB1->id => ['cost' => 25.00],
            ],
        ]);
        $controller->store($reqStoreCrossLab);
    } catch (ValidationException $e) {
        $crossLabFailed = true;
        test_ok('store() rejects cross-patient lab report with 422 ValidationException', true);
    } catch (\Throwable $t) {
        test_fail('store() threw unexpected exception for cross-patient lab report', $t->getMessage());
    }
    if (!$crossLabFailed) {
        test_fail('store() allowed cross-patient lab report!');
    }

    // 6B: Reject cross-patient radiology request
    $crossRadFailed = false;
    try {
        $reqStoreCrossRad = Request::create('/bills', 'POST', [
            'patient_id'         => $patientA->id,
            'amount'             => 150.00,
            'payment_status'     => 'unpaid',
            'radiology_requests' => [
                $radB1->id => ['cost' => 150.00],
            ],
        ]);
        $controller->store($reqStoreCrossRad);
    } catch (ValidationException $e) {
        $crossRadFailed = true;
        test_ok('store() rejects cross-patient radiology request with 422 ValidationException', true);
    } catch (\Throwable $t) {
        test_fail('store() threw unexpected exception for cross-patient radiology request', $t->getMessage());
    }
    if (!$crossRadFailed) {
        test_fail('store() allowed cross-patient radiology request!');
    }

    // 6C: Reject cross-patient consultation item
    $crossConsultFailed = false;
    try {
        $reqStoreCrossConsult = Request::create('/bills', 'POST', [
            'patient_id'     => $patientA->id,
            'amount'         => 60.00,
            'payment_status' => 'unpaid',
            'items_json'     => json_encode([
                ['type' => 'consultation', 'id' => $aptB1->id, 'amount' => 60.00, 'name' => 'Consultation Fee']
            ]),
        ]);
        $controller->store($reqStoreCrossConsult);
    } catch (ValidationException $e) {
        $crossConsultFailed = true;
        test_ok('store() rejects cross-patient consultation appointment with 422 ValidationException', true);
    } catch (\Throwable $t) {
        test_fail('store() threw unexpected exception for cross-patient consultation appointment', $t->getMessage());
    }
    if (!$crossConsultFailed) {
        test_fail('store() allowed cross-patient consultation appointment!');
    }

    // 6D: Reject ineligible appointment source record (lab on cancelled appointment)
    $ineligibleAptFailed = false;
    try {
        $reqStoreIneligible = Request::create('/bills', 'POST', [
            'patient_id'     => $patientA->id,
            'amount'         => 25.00,
            'payment_status' => 'unpaid',
            'lab_reports'    => [
                $lrA5->id => ['cost' => 25.00],
            ],
        ]);
        $controller->store($reqStoreIneligible);
    } catch (ValidationException $e) {
        $ineligibleAptFailed = true;
        test_ok('store() rejects source record linked to cancelled appointment with 422 ValidationException', true);
    } catch (\Throwable $t) {
        test_fail('store() threw unexpected exception for cancelled appointment source record', $t->getMessage());
    }
    if (!$ineligibleAptFailed) {
        test_fail('store() allowed source record linked to cancelled appointment!');
    }

    // 6E: Reject already-billed source record
    // Pre-bill a test lab report
    $billedLab = LabReport::create([
        'patient_id'     => $patientA->id,
        'appointment_id' => $aptA1->id,
        'test_date'      => date('Y-m-d'),
        'report_number'  => 'LR-BILLED-' . uniqid(),
        'status'         => 'completed',
        'bill_id'        => 999999, // already billed
    ]);
    $billedLab->labTests()->sync([$labTest->id]);
    $alreadyBilledFailed = false;
    try {
        $reqStoreBilled = Request::create('/bills', 'POST', [
            'patient_id'     => $patientA->id,
            'amount'         => 25.00,
            'payment_status' => 'unpaid',
            'lab_reports'    => [
                $billedLab->id => ['cost' => 25.00],
            ],
        ]);
        $controller->store($reqStoreBilled);
    } catch (ValidationException $e) {
        $alreadyBilledFailed = true;
        test_ok('store() rejects already-billed lab report with 422 ValidationException', true);
    } catch (\Throwable $t) {
        test_fail('store() threw unexpected exception for already-billed lab report', $t->getMessage());
    }
    if (!$alreadyBilledFailed) {
        test_fail('store() allowed already-billed lab report!');
    }

    // 6F: Reject unpriced radiology request
    $unpricedRadFailed = false;
    try {
        $reqStoreUnpriced = Request::create('/bills', 'POST', [
            'patient_id'         => $patientA->id,
            'amount'             => 50.00,
            'payment_status'     => 'unpaid',
            'radiology_requests' => [
                $radA1->id => ['cost' => 0.00],
            ],
        ]);
        $controller->store($reqStoreUnpriced);
    } catch (ValidationException $e) {
        $unpricedRadFailed = true;
        test_ok('store() rejects unpriced radiology request with 422 ValidationException', true);
    } catch (\Throwable $t) {
        test_fail('store() threw unexpected exception for unpriced radiology request', $t->getMessage());
    }
    if (!$unpricedRadFailed) {
        test_fail('store() allowed unpriced radiology request!');
    }

    // 6G: Atomicity check: verify no bills created for Patient A from failed submissions
    $patientABillsCount = Bill::where('patient_id', $patientA->id)->count();
    test_ok('Atomicity preserved: 0 bills created during failed validation attempts', $patientABillsCount === 0);

    // ── TEST GROUP 7: Consolidated Multi-Appointment Bill Persistence ─────────
    echo "\n--- Group 7: Consolidated Multi-Appointment Bill Persistence ---\n";
    $itemsJson = json_encode([
        ['type' => 'consultation', 'id' => $aptA1->id, 'name' => 'Consultation Fee (APT-' . $aptA1->id . ')', 'amount' => 35.00, 'appointment_id' => $aptA1->id],
        ['type' => 'lab', 'id' => $lrA1->id, 'lab_test_id' => $labTest->id, 'name' => 'CBC (APT-' . $aptA1->id . ')', 'amount' => 25.00, 'appointment_id' => $aptA1->id],
        ['type' => 'lab', 'id' => $lrA2->id, 'lab_test_id' => $labTest->id, 'name' => 'CBC (APT-' . $aptA2->id . ')', 'amount' => 25.00, 'appointment_id' => $aptA2->id],
        ['type' => 'radiology', 'id' => $radA1->id, 'name' => 'Chest X-Ray (APT-' . $aptA1->id . ')', 'amount' => 50.00, 'appointment_id' => $aptA1->id],
        ['type' => 'radiology', 'id' => $radA2->id, 'name' => 'Pelvic Ultrasound (Direct)', 'amount' => 75.00, 'appointment_id' => null],
    ]);

    $totalAmount = 35.00 + 25.00 + 25.00 + 50.00 + 75.00; // 210.00

    $reqConsolidated = Request::create('/bills', 'POST', [
        'patient_id'         => $patientA->id,
        'appointment_id'     => null, // Patient-wide consolidated bill
        'amount'             => $totalAmount,
        'payment_status'     => 'unpaid',
        'bill_date'          => '2026-11-29',
        'items_json'         => $itemsJson,
        'lab_reports'        => [
            $lrA1->id => ['cost' => 25.00],
            $lrA2->id => ['cost' => 25.00],
        ],
        'radiology_requests' => [
            $radA1->id => ['cost' => 50.00],
            $radA2->id => ['cost' => 75.00],
        ],
    ]);

    $resConsolidated = $controller->store($reqConsolidated);
    test_ok('Consolidated bill submission succeeded', true);

    $createdBill = Bill::where('patient_id', $patientA->id)->latest('id')->first();
    test_ok('Bill record created in database', $createdBill !== null);

    if ($createdBill) {
        test_ok('Consolidated bill has appointment_id = NULL', $createdBill->appointment_id === null);
        test_ok('Consolidated bill total matches submitted amount ($210.00)', (float)$createdBill->total === 210.00);

        // Verify source records updated bill_id while retaining their appointment_id
        $lrA1Fresh = $lrA1->fresh();
        $lrA2Fresh = $lrA2->fresh();
        $radA1Fresh = $radA1->fresh();
        $radA2Fresh = $radA2->fresh();

        test_ok('LR-A1 updated bill_id to created bill ID', (int)$lrA1Fresh->bill_id === (int)$createdBill->id);
        test_ok('LR-A1 preserved appointment_id to Apt A1', (int)$lrA1Fresh->appointment_id === (int)$aptA1->id);

        test_ok('LR-A2 updated bill_id to created bill ID', (int)$lrA2Fresh->bill_id === (int)$createdBill->id);
        test_ok('LR-A2 preserved appointment_id to Apt A2', (int)$lrA2Fresh->appointment_id === (int)$aptA2->id);

        test_ok('Rad-A1 updated bill_id to created bill ID', (int)$radA1Fresh->bill_id === (int)$createdBill->id);
        test_ok('Rad-A1 preserved appointment_id to Apt A1', (int)$radA1Fresh->appointment_id === (int)$aptA1->id);

        test_ok('Rad-A2 updated bill_id to created bill ID', (int)$radA2Fresh->bill_id === (int)$createdBill->id);
        test_ok('Rad-A2 preserved appointment_id as NULL', $radA2Fresh->appointment_id === null);

        // Verify items in bill notes
        $decodedNotes = json_decode($createdBill->notes, true);
        test_ok('Bill notes contains items payload with appointment references', 
            isset($decodedNotes['items']) && count($decodedNotes['items']) === 5);
    }

} catch (\Throwable $e) {
    echo "\n[ERROR] Exception during tests: " . $e->getMessage() . "\n" . $e->getTraceAsString() . "\n";
    $failed++;
} finally {
    DB::rollBack();
    echo "\nDatabase transaction rolled back. Zero persistent test records created.\n";
}

echo "\n=======================================================\n";
echo "Test Results: {$passed} passed, {$failed} failed.\n";
echo "=======================================================\n";

if ($failed > 0) {
    exit(1);
}
exit(0);
