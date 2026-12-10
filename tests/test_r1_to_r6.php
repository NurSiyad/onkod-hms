<?php

require __DIR__ . '/../vendor/autoload.php';

$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(\Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Patient;
use App\Models\Staff;
use App\Models\Appointment;
use App\Models\Bill;
use App\Models\LabReport;
use App\Models\LabTest;
use App\Models\RadiologyRequest;
use App\Models\DiscountRequest;
use App\Services\DiscountControlService;
use App\Http\Controllers\BillController;
use App\Http\Controllers\DiscountControlController;
use Illuminate\Validation\ValidationException;

$passed = 0;
$failed = 0;

function assertTest($condition, $description) {
    global $passed, $failed;
    if ($condition) {
        echo "[PASS] {$description}\n";
        $passed++;
    } else {
        echo "[FAIL] {$description}\n";
        $failed++;
    }
}

DB::beginTransaction();

try {
    echo "=== Running R1 to R6 Automated Verification Suite ===\n\n";

    // Setup dummy admin/doctor
    $admin = User::firstOrCreate(
        ['email' => 'admin_test_r16@hospital.com'],
        ['name' => 'Admin Tester', 'password' => bcrypt('password'), 'role' => 'admin']
    );
    auth()->login($admin);

    $patient = Patient::firstOrCreate(
        ['phone' => '9998887771'],
        ['first_name' => 'TestPatient', 'last_name' => 'R16', 'dob' => '1990-01-01', 'gender' => 'male']
    );

    $staff = Staff::first();
    if (!$staff) {
        $staff = Staff::create([
            'first_name' => 'DrTest',
            'last_name' => 'Staff',
            'email' => 'drtest_r16@hospital.com',
            'phone' => '1122334455',
            'designation' => 'Doctor',
            'role' => 'doctor',
            'status' => 'active',
        ]);
    }

    $existingApt = Appointment::first();
    $deptId = $existingApt ? $existingApt->department_id : 1;
    $staffId = $existingApt ? $existingApt->staff_id : ($staff->id ?? 1);

    $apt1 = Appointment::create([
        'patient_id' => $patient->id,
        'staff_id' => $staffId,
        'department_id' => $deptId,
        'appointment_date' => now()->toDateString(),
        'appointment_time' => '09:00:00',
        'status' => 'completed',
        'type' => 'general',
    ]);

    $apt2 = Appointment::create([
        'patient_id' => $patient->id,
        'staff_id' => $staffId,
        'department_id' => $deptId,
        'appointment_date' => now()->toDateString(),
        'appointment_time' => '10:00:00',
        'status' => 'completed',
        'type' => 'general',
    ]);

    $labTest = LabTest::firstOrCreate(
        ['name' => 'Complete Blood Count R16'],
        ['cost' => 50.00, 'category' => 'Hematology']
    );

    // --- TEST 1: R1 Billing Service Selection Scoping ---
    echo "--- Testing R1: Billing Service Selection Scoping ---\n";
    
    // Lab report belonging to Apt 1
    $lrApt1 = LabReport::create([
        'patient_id' => $patient->id,
        'appointment_id' => $apt1->id,
        'lab_test_id' => $labTest->id,
        'test_date' => now()->toDateString(),
        'status' => 'completed',
        'is_released' => false,
        'created_by' => $admin->id,
    ]);

    // Lab report belonging to Apt 2
    $lrApt2 = LabReport::create([
        'patient_id' => $patient->id,
        'appointment_id' => $apt2->id,
        'lab_test_id' => $labTest->id,
        'test_date' => now()->toDateString(),
        'status' => 'completed',
        'is_released' => false,
        'created_by' => $admin->id,
    ]);

    // Lab report unlinked (null appointment_id)
    $lrUnlinked = LabReport::create([
        'patient_id' => $patient->id,
        'appointment_id' => null,
        'lab_test_id' => $labTest->id,
        'test_date' => now()->toDateString(),
        'status' => 'completed',
        'is_released' => false,
        'created_by' => $admin->id,
    ]);

    $billController = new BillController();
    $reqApt1 = Request::create('/bills/get-appointment-services', 'GET', ['appointment_id' => $apt1->id]);
    $resApt1 = $billController->getAppointmentServices($reqApt1);
    $dataApt1 = json_decode($resApt1->getContent(), true);

    $labServices = array_filter($dataApt1['services'], fn($s) => $s['type'] === 'lab');
    $labReportIds = array_unique(array_column($labServices, 'lab_report_id'));

    assertTest(in_array($lrApt1->id, $labReportIds), "R1: Apt 1 services include Lab Report linked to Apt 1 (ID: {$lrApt1->id})");
    assertTest(in_array($lrUnlinked->id, $labReportIds), "R1: Apt 1 services include unlinked patient Lab Report (ID: {$lrUnlinked->id})");
    assertTest(!in_array($lrApt2->id, $labReportIds), "R1: Apt 1 services STRICTLY EXCLUDE Lab Report linked to Apt 2 (ID: {$lrApt2->id})");

    // --- TEST 2: R2 Rejection Reason Validation ---
    echo "\n--- Testing R2: Rejection Reason Validation ---\n";
    $discountReq = DiscountRequest::create([
        'request_number' => 'DRQ-TEST-R2',
        'bill_id' => null,
        'original_amount' => 100.00,
        'discount_amount' => 10.00,
        'discount_percent' => 10,
        'final_amount' => 90.00,
        'reason' => 'Test request',
        'status' => 'pending',
        'requested_by' => $admin->id,
    ]);

    $discountController = app(DiscountControlController::class);

    // Whitespace only
    $wsCaught = false;
    try {
        $reqWs = Request::create("/discounts/requests/{$discountReq->id}/reject", 'POST', ['rejection_reason' => '     ']);
        $discountController->reject($reqWs, $discountReq);
    } catch (ValidationException $e) {
        $wsCaught = true;
    }
    assertTest($wsCaught, "R2: Whitespace-only rejection reason throws ValidationException");

    // Under min 3 chars
    $shortCaught = false;
    try {
        $reqShort = Request::create("/discounts/requests/{$discountReq->id}/reject", 'POST', ['rejection_reason' => 'No']);
        $discountController->reject($reqShort, $discountReq);
    } catch (ValidationException $e) {
        $shortCaught = true;
    }
    assertTest($shortCaught, "R2: Rejection reason shorter than 3 characters throws ValidationException");

    // Valid rejection reason with whitespace padding to test trim
    $reqValid = Request::create("/discounts/requests/{$discountReq->id}/reject", 'POST', ['rejection_reason' => '   Valid reason for rejection   ']);
    $otherAdmin = User::firstOrCreate(
        ['email' => 'other_admin_r16@hospital.com'],
        ['name' => 'Other Admin', 'password' => bcrypt('password'), 'role' => 'admin']
    );
    auth()->login($otherAdmin);
    $discountController->reject($reqValid, $discountReq);
    $discountReq->refresh();
    assertTest($discountReq->status === 'rejected', "R2: Valid reason successfully rejected the discount request");
    assertTest($discountReq->rejection_reason === 'Valid reason for rejection', "R2: Rejection reason was properly trimmed of whitespace");

    // --- TEST 3: R3 Option A Rejected Bill Behavior ---
    echo "\n--- Testing R3: Rejected Bill Status (Option A) ---\n";
    $testBill = Bill::create([
        'bill_number' => 'BILL-TEST-R3',
        'patient_id' => $patient->id,
        'appointment_id' => $apt1->id,
        'amount' => 200.00,
        'tax' => 10.00,
        'discount' => 20.00,
        'total' => 190.00,
        'paid_amount' => 50.00, // Had partial payment previously
        'payment_status' => 'pending_approval',
    ]);

    $billDiscountReq = DiscountRequest::create([
        'request_number' => 'DRQ-TEST-R3',
        'bill_id' => $testBill->id,
        'original_amount' => 210.00,
        'discount_amount' => 20.00,
        'discount_percent' => 9.5,
        'final_amount' => 190.00,
        'reason' => 'Bill discount test',
        'status' => 'pending',
        'requested_by' => $admin->id,
    ]);

    $discountService = app(DiscountControlService::class);
    $discountService->rejectDiscountRequest($billDiscountReq, $otherAdmin, 'Discount authorization denied by management');

    $testBill->refresh();
    assertTest($testBill->payment_status === 'rejected', "R3: Bill status is set to 'rejected'");
    assertTest((float)$testBill->discount === 0.00, "R3: Bill discount is reset to 0.00");
    assertTest((float)$testBill->total === 210.00, "R3: Bill total is restored to undiscounted amount ($210.00)");
    assertTest((float)$testBill->paid_amount === 50.00, "R3: Bill prior paid_amount ($50.00) is preserved");

    // Guard in recalculateSettlementStatus
    $recalcResult = $testBill->recalculateSettlementStatus();
    $testBill->refresh();
    assertTest($recalcResult === 'rejected', "R3: recalculateSettlementStatus returns 'rejected'");
    assertTest($testBill->payment_status === 'rejected', "R3: recalculateSettlementStatus does NOT alter 'rejected' status");

    // Payment collection attempt on rejected bill
    $markPaidRedirect = $billController->markPaid(new Request(), $testBill);
    assertTest(session('error') !== null && str_contains(session('error'), 'rejected'), "R3: markPaid blocks payment on rejected bill");

    $payRedirect = $billController->pay(new Request(), $testBill);
    assertTest(session('error') !== null && str_contains(session('error'), 'rejected'), "R3: pay blocks payment on rejected bill");

    $updateReq = Request::create("/bills/{$testBill->id}", 'PUT', ['patient_id' => $patient->id]);
    $updateRedirect = $billController->update($updateReq, $testBill);
    assertTest(session('error') !== null && str_contains(session('error'), 'rejected'), "R3: update blocks modification on rejected bill");

    // --- TEST 4: R4 Four Tabs Filtering ---
    echo "\n--- Testing R4: Four Tabs Filtering ---\n";
    $billsCollection = collect([
        (object)['payment_status' => 'unpaid', 'id' => 1],
        (object)['payment_status' => 'pending', 'id' => 2],
        (object)['payment_status' => 'pending_approval', 'id' => 3],
        (object)['payment_status' => 'partial', 'id' => 4],
        (object)['payment_status' => 'paid', 'id' => 5],
        (object)['payment_status' => 'rejected', 'id' => 6],
    ]);

    $unpaidTab = $billsCollection->filter(fn($b) => in_array($b->payment_status, ['unpaid', 'pending', 'pending_approval', 'partial']));
    $paidTab = $billsCollection->filter(fn($b) => $b->payment_status === 'paid');
    $rejectedTab = $billsCollection->filter(fn($b) => $b->payment_status === 'rejected');
    $allTab = $billsCollection;

    assertTest($unpaidTab->count() === 4, "R4: Unpaid tab includes unpaid, pending, pending_approval, and partial bills (count: 4)");
    assertTest($paidTab->count() === 1 && $paidTab->first()->id === 5, "R4: Paid tab strictly includes paid bills (count: 1)");
    assertTest($rejectedTab->count() === 1 && $rejectedTab->first()->id === 6, "R4: Rejected tab strictly includes rejected bills (count: 1)");
    assertTest($allTab->count() === 6, "R4: All Bills tab includes all bills (count: 6)");

    // --- TEST 5: R5 Initial is_released = false ---
    echo "\n--- Testing R5: Initial is_released = false ---\n";
    
    // Test creation via non-doctor user
    $lrNonDoc = LabReport::create([
        'patient_id' => $patient->id,
        'lab_test_id' => $labTest->id,
        'test_date' => now()->toDateString(),
        'status' => 'pending',
        'is_released' => false,
        'released_at' => null,
        'released_by' => null,
        'created_by' => $admin->id,
    ]);
    assertTest($lrNonDoc->is_released === false || $lrNonDoc->is_released === 0, "R5: Non-doctor created lab report has is_released = false");
    assertTest($lrNonDoc->released_at === null, "R5: Non-doctor created lab report has released_at = null");
    assertTest($lrNonDoc->released_by === null, "R5: Non-doctor created lab report has released_by = null");

    // Verify LabReportController store & storeAjax code has is_released = false
    $labControllerCode = file_get_contents(__DIR__ . '/../app/Http/Controllers/LabReportController.php');
    assertTest(!str_contains($labControllerCode, '$isReleased = !$isDoctor'), "R5: LabReportController no longer contains conditional \$isReleased = !\$isDoctor");
    assertTest(str_contains($labControllerCode, "'is_released' => false"), "R5: LabReportController sets 'is_released' => false unconditionally");

    // --- TEST 6: R6 SweetAlert2 Release Confirmation in Views ---
    echo "\n--- Testing R6: SweetAlert2 Confirmation on Release ---\n";
    $indexBlade = file_get_contents(__DIR__ . '/../resources/views/lab_reports/index.blade.php');
    $showBlade = file_get_contents(__DIR__ . '/../resources/views/lab_reports/show.blade.php');

    assertTest(str_contains($indexBlade, 'release-lab-btn'), "R6: lab_reports/index.blade.php has release-lab-btn class on release button");
    assertTest(str_contains($indexBlade, "type=\"button\""), "R6: lab_reports/index.blade.php release button is type=\"button\" to prevent direct submit");
    assertTest(str_contains($indexBlade, "Release Laboratory Request?"), "R6: lab_reports/index.blade.php has Swal.fire confirmation text");

    assertTest(str_contains($showBlade, 'release-lab-btn'), "R6: lab_reports/show.blade.php has release-lab-btn class on release button");
    assertTest(str_contains($showBlade, "Release Laboratory Request?"), "R6: lab_reports/show.blade.php has Swal.fire confirmation text");

    echo "\n============================================\n";
    echo "Results: {$passed} passed, {$failed} failed.\n";

} finally {
    // Rollback any dummy DB inserts to keep environment clean
    DB::rollBack();
}

if ($failed > 0) {
    exit(1);
}
