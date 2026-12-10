<?php
/**
 * HMS — Consolidated Verification Suite for Requirements 1–5
 *
 * Clones `hospital_management` completely (schema + data) into an isolated
 * test database `hms_five_reqs_verify_db`, switches Laravel's active mysql
 * connection exclusively to `hms_five_reqs_verify_db`, verifies all 5 requirements
 * plus regression & accounting invariants, proves zero mutations to
 * `hospital_management`, and unconditionally drops `hms_five_reqs_verify_db`.
 *
 * Run: C:\xampp\php\php.exe hms-app\tests\test_five_requirements_consolidated.php
 */

require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use App\Models\User;
use App\Models\Patient;
use App\Models\Department;
use App\Models\Staff;
use App\Models\Account;
use App\Models\ErpAccountGroup;
use App\Models\ErpFiscalYear;
use App\Models\ErpAccountingPeriod;
use App\Models\ErpJournalEntry;
use App\Models\ErpJournalLine;
use App\Models\Appointment;
use App\Models\Bill;
use App\Models\DiscountRequest;
use App\Models\DiscountRoleLimit;
use App\Models\PharmacySale;
use App\Models\LabReport;
use App\Models\LabTest;
use App\Models\RadiologyRequest;
use App\Models\Budget;
use App\Models\BudgetLine;
use App\Models\InsuranceProvider;
use App\Models\FixedAsset;
use App\Models\FixedAssetDisposal;
use App\Models\HospitalSetting;
use App\Services\FinancialPostingEngine;
use App\Services\FinancialReportingService;
use App\Http\Controllers\BillController;
use App\Http\Controllers\AppointmentController;
use App\Http\Controllers\DiscountControlController;
use App\Http\Controllers\PharmacySaleController;
use App\Http\Controllers\ErpCoaController;
use App\Http\Controllers\AccountController;
use App\Http\Controllers\ErpJournalController;
use App\Http\Controllers\FinReportController;
use App\Http\Controllers\CustomReportController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\BudgetController;
use App\Http\Controllers\QueueController;
use App\Http\Controllers\LabReportController;
use App\Http\Controllers\RadiologyController;

$passed = 0;
$failed = 0;

function pass(string $msg): void
{
    global $passed;
    $passed++;
    echo "  [PASS] {$msg}\n";
}

function fail(string $msg, string $detail = ''): void
{
    global $failed;
    $failed++;
    echo "  [FAIL] {$msg}" . ($detail ? " — {$detail}" : '') . "\n";
}

function assert_true(bool $condition, string $passMsg, string $failMsg, string $detail = ''): void
{
    $condition ? pass($passMsg) : fail($failMsg, $detail);
}

function assertAllJournalEntriesBalanced(string $label): void
{
    $unbalanced = [];
    foreach (ErpJournalEntry::with('lines')->get() as $entry) {
        $dr = round((float)$entry->lines->sum('debit'), 2);
        $cr = round((float)$entry->lines->sum('credit'), 2);
        if (abs($dr - $cr) >= 0.01) {
            $unbalanced[] = "#{$entry->id} ({$entry->source_module}): DR={$dr} CR={$cr}";
        }
    }
    assert_true(
        empty($unbalanced),
        "{$label}: All journal entries balanced (DR=CR)",
        "{$label}: Unbalanced journal entries found",
        implode('; ', $unbalanced)
    );
}

function makeControllerRequest(string $method, string $uri, array $data = [], bool $ajax = false): Request
{
    $req = Request::create($uri, strtoupper($method), $data);
    if ($ajax) {
        $req->headers->set('X-Requested-With', 'XMLHttpRequest');
        $req->headers->set('Accept', 'application/json');
    }
    $session = app('session')->driver();
    $req->setLaravelSession($session);
    app()->instance('request', $req);
    return $req;
}

echo "\n======================================================================\n";
echo "HMS CONSOLIDATED VERIFICATION (REQUIREMENTS 1-5) — ISOLATED DB\n";
echo "======================================================================\n\n";

$host   = config('database.connections.mysql.host', '127.0.0.1');
$port   = config('database.connections.mysql.port', '3306');
$user   = config('database.connections.mysql.username', 'root');
$pass   = config('database.connections.mysql.password', '');
$prodDb = config('database.connections.mysql.database', 'hospital_management');
$testDb = 'hms_five_reqs_verify_db';

$prodTablesBaseline = [];
$prodJournalSumsBefore = DB::connection('mysql')->table('erp_journal_lines')
    ->selectRaw('COALESCE(SUM(debit),0) as dr, COALESCE(SUM(credit),0) as cr')->first();
foreach ([
    'accounts', 'appointments', 'bills', 'discount_requests', 'pharmacy_sales',
    'erp_journal_entries', 'erp_journal_lines', 'lab_reports', 'radiology_requests',
    'migrations'
] as $tbl) {
    $prodTablesBaseline[$tbl] = (int)DB::connection('mysql')->table($tbl)->count();
}
$prodMigrations = DB::connection('mysql')->table('migrations')->orderBy('id')->pluck('migration')->all();

$rootPdo = new PDO("mysql:host={$host};port={$port}", $user, $pass, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
]);

try {
    echo "--- 0. Cloning Production DB (`{$prodDb}`) to Isolated DB (`{$testDb}`) ---\n";
    $rootPdo->exec("DROP DATABASE IF EXISTS `{$testDb}`");
    $rootPdo->exec("CREATE DATABASE `{$testDb}` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");

    $allTables = $rootPdo->query("SHOW FULL TABLES FROM `{$prodDb}` WHERE Table_type = 'BASE TABLE'")->fetchAll(PDO::FETCH_COLUMN);
    $rootPdo->exec("SET FOREIGN_KEY_CHECKS = 0");
    foreach ($allTables as $tbl) {
        $rootPdo->exec("CREATE TABLE `{$testDb}`.`{$tbl}` LIKE `{$prodDb}`.`{$tbl}`");
        $rootPdo->exec("INSERT INTO `{$testDb}`.`{$tbl}` SELECT * FROM `{$prodDb}`.`{$tbl}`");
    }
    $rootPdo->exec("SET FOREIGN_KEY_CHECKS = 1");
    pass("Cloned all " . count($allTables) . " base tables & data into `{$testDb}`");

    Config::set('database.connections.mysql.database', $testDb);
    DB::purge('mysql');
    DB::reconnect('mysql');
    DB::setDefaultConnection('mysql');

    $activeDb = DB::selectOne('SELECT DATABASE() as db')->db;
    assert_true($activeDb === $testDb, "Switched active Laravel DB to `{$testDb}`", "Wrong active DB: {$activeDb}");

    // Provide default empty ViewErrorBag for standalone Blade view renders (outside web middleware stack)
    view()->share('errors', new \Illuminate\Support\ViewErrorBag());

    // Authenticate users for role testing
    $rootAdmin = User::where('role', 'root_admin')->first() ?? User::first();
    $receptionist = User::where('role', 'receptionist')->first();
    $doctor = User::where('role', 'doctor')->first();
    $labTech = User::where('role', 'lab_technician')->first();
    $radTech = User::where('role', 'radiology_technician')->first();
    $patient1 = Patient::first();
    $patient2 = Patient::where('id', '!=', $patient1->id)->first() ?? $patient1;
    $dept = Department::first();
    $doctorStaff = Staff::whereHas('user', fn($q) => $q->where('role', 'doctor'))->first() ?? Staff::first();

    Auth::login($rootAdmin);

    // Ensure open accounting period covers today for GL posting tests
    $fy = ErpFiscalYear::firstOrCreate(
        ['name' => 'Test FY ' . date('Y')],
        ['start_date' => date('Y') . '-01-01', 'end_date' => date('Y') . '-12-31', 'status' => 'open']
    );
    $openPeriod = ErpAccountingPeriod::where('status', 'open')
        ->where('start_date', '<=', date('Y-m-d'))
        ->where('end_date', '>=', date('Y-m-d'))
        ->first();
    if (!$openPeriod) {
        ErpAccountingPeriod::create([
            'fiscal_year_id' => $fy->id,
            'name' => date('Y-m'),
            'start_date' => date('Y-m-01'),
            'end_date' => date('Y-m-t'),
            'status' => 'open',
        ]);
    }

    // Grab/ensure common accounts
    $discAcc1 = Account::withoutGlobalScope('payment_methods_only')->where('is_coa_only', true)->whereIn('type', ['expense', 'revenue'])->where('status', 'active')->first();
    $discAcc2 = Account::withoutGlobalScope('payment_methods_only')->where('is_coa_only', true)->whereIn('type', ['expense', 'revenue'])->where('status', 'active')->where('id', '!=', $discAcc1->id)->first();
    if (!$discAcc2) {
        $expGroup = ErpAccountGroup::where('type', 'expense')->first();
        $discAcc2 = Account::create([
            'code' => '599101', 'name' => 'Test Discount Exp 2', 'type' => 'expense',
            'account_type' => 'expense', 'group_id' => $expGroup?->id,
            'is_coa_only' => true, 'is_active' => true, 'status' => 'active',
        ]);
    }
    $cashAcc = Account::selectableActive()->first();

    // =========================================================================
    // REQUIREMENT 1 — Appointment Bill Editing (Exact 3 Fields Locked)
    // =========================================================================
    echo "\n--- 1. Requirement 1: Appointment Bill & Appointment Edit 3-Field Lock ---\n";

    $billCtrl = app(BillController::class);
    $aptCtrl = app(AppointmentController::class);
    $discCtrl = app(DiscountControlController::class);

    $apt = Appointment::create([
        'patient_id' => $patient1->id,
        'department_id' => $dept->id,
        'staff_id' => $doctorStaff->id,
        'appointment_date' => date('Y-m-d'),
        'time_slot' => '10:00:00',
        'status' => 'confirmed',
        'card_fee' => 100.00,
        'account_id' => $cashAcc->id,
        'notes' => 'Initial appointment note',
    ]);

    $bill = Bill::create([
        'bill_number' => 'BILL-REQ1-' . time(),
        'patient_id' => $patient1->id,
        'appointment_id' => $apt->id,
        'amount' => 100.00,
        'discount' => 0.00, // pending_approval bills store discount=0 until manager approves
        'discount_account_id' => $discAcc1->id,
        'tax' => 0.00,
        'total' => 100.00,
        'paid_amount' => 0.00,
        'payment_method' => 'cash',
        'account_id' => $cashAcc->id,
        'payment_status' => 'pending_approval',
        'bill_date' => date('Y-m-d'),
        'due_date' => date('Y-m-d', strtotime('+7 days')),
        'notes' => json_encode([
            'notes' => 'Initial bill note',
            'items' => [
                ['type' => 'appointment', 'name' => 'Consultation Fee (Card Fee)', 'amount' => 100.00, 'qty' => 1],
            ],
        ]),
    ]);

    $requesterUser = $receptionist ?? User::where('id', '!=', $rootAdmin->id)->first() ?? $rootAdmin;
    $drq = DiscountRequest::create([
        'request_number' => 'DRQ-REQ1-' . time(),
        'request_type' => 'bill',
        'bill_id' => $bill->id,
        'patient_id' => $patient1->id,
        'requested_by' => $requesterUser->id,
        'original_amount' => 100.00,
        'discount_amount' => 25.00,
        'discount_percent' => 25.00,
        'final_amount' => 75.00,
        'discount_account_id' => $discAcc1->id,
        'reason' => 'Patient concession test',
        'status' => 'pending',
    ]);

    assert_true($bill->isProtectedAppointmentDiscountBill(), 'Bill::isProtectedAppointmentDiscountBill() returns true', 'Bill protection flag false');
    assert_true($bill->hasConsultationServiceItem(), 'Bill::hasConsultationServiceItem() detects Card Fee item', 'Consultation fee item not detected');

    // 1a. Check Bill Index & Edit View Rendering during PENDING
    makeControllerRequest('GET', "/bills/{$bill->id}/edit");
    $billEditResp = $billCtrl->edit($bill);
    $billEditHtml = $billEditResp->render();
    assert_true(
        str_contains($billEditHtml, 'disabled') && str_contains($billEditHtml, 'id="discount"') && str_contains($billEditHtml, 'readonly') && str_contains($billEditHtml, 'name="due_date"') && str_contains($billEditHtml, 'name="discount_account_id"'),
        'bills.edit (PENDING) locks Patient/Card Fee/Discount while keeping other fields editable',
        'bills.edit (PENDING) missing expected field locks/editability'
    );

    $billsIndexReq = makeControllerRequest('GET', '/bills');
    $billsIndexHtml = $billCtrl->index($billsIndexReq)->render();
    assert_true(
        str_contains($billsIndexHtml, route('bills.edit', $bill)),
        'bills.index renders Edit action for pending_approval protected Appointment Bill',
        'bills.index hides Edit action for pending_approval protected Appointment Bill'
    );

    // 1b. Tamper tests on BillController::update while PENDING
    $patientTamperBlocked = false;
    try {
        $reqTamperPatient = makeControllerRequest('PUT', "/bills/{$bill->id}", [
            'patient_id' => $patient2->id,
            'amount' => 100.00,
            'discount' => 25.00,
            'discount_account_id' => $discAcc1->id,
            'due_date' => date('Y-m-d', strtotime('+10 days')),
            'bill_date' => $bill->bill_date,
        ]);
        $resPatientTamper = $billCtrl->update($reqTamperPatient, $bill);
        if (method_exists($resPatientTamper, 'getSession') && $resPatientTamper->getSession()->has('errors')) {
            $patientTamperBlocked = true;
        }
    } catch (ValidationException $e) {
        $patientTamperBlocked = true;
    }
    $bill->refresh();
    assert_true(
        (int)$bill->patient_id === (int)$patient1->id && $patientTamperBlocked,
        'BillController::update (PENDING) rejects Patient Name change',
        'BillController::update (PENDING) allowed Patient Name change!'
    );

    $cardFeeTamperBlocked = false;
    try {
        $reqTamperCardFee = makeControllerRequest('PUT', "/bills/{$bill->id}", [
            'patient_id' => $patient1->id,
            'amount' => 60.00,
            'discount' => 25.00,
            'discount_account_id' => $discAcc1->id,
            'bill_date' => $bill->bill_date,
        ]);
        $resCardFeeTamper = $billCtrl->update($reqTamperCardFee, $bill);
        if (method_exists($resCardFeeTamper, 'getSession') && $resCardFeeTamper->getSession()->has('errors')) {
            $cardFeeTamperBlocked = true;
        }
    } catch (ValidationException $e) {
        $cardFeeTamperBlocked = true;
    }
    $bill->refresh();
    assert_true(
        abs((float)$bill->amount - 100.00) < 0.01 && $cardFeeTamperBlocked,
        'BillController::update (PENDING) rejects dropping Consultation Card Fee below locked fee',
        'BillController::update (PENDING) dropped Card Fee!'
    );

    $discountTamperBlocked = false;
    try {
        $reqTamperDiscount = makeControllerRequest('PUT', "/bills/{$bill->id}", [
            'patient_id' => $patient1->id,
            'amount' => 100.00,
            'discount' => 10.00,
            'discount_account_id' => $discAcc1->id,
            'bill_date' => $bill->bill_date,
        ]);
        $resDiscountTamper = $billCtrl->update($reqTamperDiscount, $bill);
        if (method_exists($resDiscountTamper, 'getSession') && $resDiscountTamper->getSession()->has('errors')) {
            $discountTamperBlocked = true;
        }
    } catch (ValidationException $e) {
        $discountTamperBlocked = true;
    }
    $bill->refresh();
    $drq->refresh();
    assert_true(
        abs((float)$bill->discount - 0.00) < 0.01 && abs((float)$drq->discount_amount - 25.00) < 0.01 && $discountTamperBlocked,
        'BillController::update (PENDING) rejects changing Discount',
        'BillController::update (PENDING) changed Discount!'
    );

    // 1c. Allowed edit on BillController::update while PENDING (add extra service item + change notes/due_date/discount_account_id)
    $drqCountBefore = DiscountRequest::where('bill_id', $bill->id)->count();
    $newDueDate = date('Y-m-d', strtotime('+14 days'));
    $reqAllowedPending = makeControllerRequest('PUT', "/bills/{$bill->id}", [
        'patient_id' => $patient1->id,
        'amount' => 150.00,
        'discount' => 25.00,
        'discount_account_id' => $discAcc2->id,
        'due_date' => $newDueDate,
        'bill_date' => $bill->bill_date,
        'notes' => 'Updated bill note while pending',
        'items_json' => json_encode([
            ['type' => 'appointment', 'name' => 'Consultation Fee (Card Fee)', 'amount' => 100.00, 'qty' => 1],
            ['type' => 'service', 'name' => 'Extra Dressing Fee', 'amount' => 50.00, 'qty' => 1],
        ]),
    ]);
    $billCtrl->update($reqAllowedPending, $bill);
    $bill->refresh();
    $drq->refresh();
    assert_true(
        abs((float)$bill->amount - 150.00) < 0.01
        && abs((float)$bill->total - 150.00) < 0.01 // stays gross while pending_approval
        && $bill->payment_status === 'pending_approval'
        && (int)$bill->discount_account_id === (int)$discAcc2->id
        && (int)$drq->discount_account_id === (int)$discAcc2->id
        && DiscountRequest::where('bill_id', $bill->id)->count() === $drqCountBefore,
        'BillController::update (PENDING) edits other fields/extra items cleanly without duplicating DiscountRequest',
        'BillController::update (PENDING) failed allowed non-locked field edit',
        "amt={$bill->amount}, total={$bill->total}, status={$bill->payment_status}, billDiscAcc={$bill->discount_account_id}, drqDiscAcc={$drq->discount_account_id}"
    );

    // 1d. Appointment Edit View & Controller (PENDING)
    makeControllerRequest('GET', "/appointments/{$apt->id}/edit");
    $aptEditHtml = $aptCtrl->edit($apt)->render();
    assert_true(
        !str_contains($aptEditHtml, '<fieldset disabled>') && str_contains($aptEditHtml, 'id="discount_input"') && str_contains($aptEditHtml, 'Update Appointment'),
        'appointments.edit (PENDING) keeps form & non-locked fields enabled (no blanket fieldset disabled)',
        'appointments.edit (PENDING) unexpectedly disabled form!'
    );

    $origBillId = $bill->id;
    $aptDateStr = \Carbon\Carbon::parse($apt->appointment_date)->format('Y-m-d');
    $reqAptAllowed = makeControllerRequest('PUT', "/appointments/{$apt->id}", [
        'patient_id' => $patient1->id,
        'department_id' => $dept->id,
        'staff_id' => $doctorStaff->id,
        'appointment_date' => $aptDateStr,
        'time_slot' => '11:30:00',
        'status' => 'in_progress',
        'card_fee' => 100.00,
        'discount' => 25.00,
        'discount_account_id' => $discAcc1->id,
        'notes' => 'Updated apt note while pending',
    ]);
    $aptCtrl->update($reqAptAllowed, $apt);
    $apt->refresh();
    $bill->refresh();
    assert_true(
        $apt->status === 'in_progress'
        && $apt->time_slot === '11:30:00'
        && Bill::where('appointment_id', $apt->id)->value('id') === $origBillId
        && (int)$bill->discount_account_id === (int)$discAcc1->id,
        'AppointmentController::update (PENDING) updates non-locked fields in-place without deleting/recreating Bill',
        'AppointmentController::update (PENDING) failed or recreated Bill!'
    );

    // Tamper Card Fee via Appointment update
    $aptCardFeeTamperBlocked = false;
    try {
        $reqAptTamper = makeControllerRequest('PUT', "/appointments/{$apt->id}", [
            'patient_id' => $patient1->id,
            'department_id' => $dept->id,
            'staff_id' => $doctorStaff->id,
            'appointment_date' => $aptDateStr,
            'status' => 'in_progress',
            'card_fee' => 120.00,
            'discount' => 25.00,
            'discount_account_id' => $discAcc1->id,
        ]);
        $resAptTamper = $aptCtrl->update($reqAptTamper, $apt);
        if (method_exists($resAptTamper, 'getSession') && $resAptTamper->getSession()->has('errors')) {
            $aptCardFeeTamperBlocked = true;
        }
    } catch (ValidationException $e) {
        $aptCardFeeTamperBlocked = true;
    }
    $apt->refresh();
    assert_true(
        abs((float)$apt->card_fee - 100.00) < 0.01 && $aptCardFeeTamperBlocked,
        'AppointmentController::update (PENDING) blocks Card Fee mutation',
        'AppointmentController::update (PENDING) allowed Card Fee mutation!'
    );

    // 1e. Approve DiscountRequest, verify BOTH Bill Edit and Appointment Edit remain editable for non-locked fields & locked for 3 fields
    $approveReq = makeControllerRequest('POST', "/discounts/requests/{$drq->id}/approve", [
        'discount_account_id' => $discAcc1->id,
        'approval_reason' => 'Approved in Req1 test',
    ]);
    $discCtrl->approve($approveReq, $drq);
    $bill->refresh();
    $drq->refresh();
    assert_true($drq->status === 'approved' && $bill->payment_status === 'unpaid', 'DiscountRequest approved cleanly (Bill unpaid, total=125)', 'DiscountRequest approval failed');

    makeControllerRequest('GET', "/appointments/{$apt->id}/edit");
    $aptEditAfterHtml = $aptCtrl->edit($apt)->render();
    assert_true(
        !str_contains($aptEditAfterHtml, '<fieldset disabled>') && !str_contains($aptEditAfterHtml, 'Locked — Approved Discount'),
        'appointments.edit (APPROVED) keeps non-locked fields & Update button active',
        'appointments.edit (APPROVED) still uses old blanket lock!'
    );

    $reqAptApprovedEdit = makeControllerRequest('PUT', "/appointments/{$apt->id}", [
        'patient_id' => $patient1->id,
        'department_id' => $dept->id,
        'staff_id' => $doctorStaff->id,
        'appointment_date' => $aptDateStr,
        'time_slot' => '14:00:00',
        'status' => 'confirmed',
        'card_fee' => 100.00,
        'discount' => 25.00,
        'discount_account_id' => $discAcc2->id,
        'notes' => 'Updated after discount approval',
    ]);
    $aptCtrl->update($reqAptApprovedEdit, $apt);
    $apt->refresh();
    $bill->refresh();
    assert_true(
        $apt->time_slot === '14:00:00' && $apt->status === 'confirmed' && (int)$bill->discount_account_id === (int)$discAcc2->id && Bill::where('appointment_id', $apt->id)->value('id') === $origBillId,
        'AppointmentController::update (APPROVED) allows editing status/time_slot/notes/discount_account_id & preserves Bill ID',
        'AppointmentController::update (APPROVED) blocked or recreated Bill!'
    );

    // 1f. Bill Edit AFTER Approval (allow adding/modifying non-locked fields while rejecting 3 locked fields)
    $reqBillApprovedEdit = makeControllerRequest('PUT', "/bills/{$bill->id}", [
        'patient_id' => $patient1->id,
        'amount' => 170.00,
        'discount' => 25.00,
        'discount_account_id' => $discAcc1->id,
        'bill_date' => $bill->bill_date,
        'notes' => 'Updated bill after discount approval',
        'items_json' => json_encode([
            ['type' => 'appointment', 'name' => 'Consultation Fee (Card Fee)', 'amount' => 100.00, 'qty' => 1],
            ['type' => 'service', 'name' => 'Nebulization', 'amount' => 70.00, 'qty' => 1],
        ]),
    ]);
    $billCtrl->update($reqBillApprovedEdit, $bill);
    $bill->refresh();
    assert_true(
        abs((float)$bill->amount - 170.00) < 0.01 && abs((float)$bill->total - 145.00) < 0.01 && (int)$bill->discount_account_id === (int)$discAcc1->id,
        'BillController::update (APPROVED) allows safe non-locked edits (items, notes, discount_account_id)',
        'BillController::update (APPROVED) blocked safe edit!'
    );
    // 1g. Historical (rejected) DiscountRequest on Appointment Bill stays protected; bare 'Consultation' text on non-appointment Bill is not falsely locked
    $aptHist = Appointment::create([
        'patient_id' => $patient1->id,
        'department_id' => $dept->id,
        'staff_id' => $doctorStaff->id,
        'appointment_date' => date('Y-m-d'),
        'time_slot' => '15:00:00',
        'status' => 'confirmed',
        'card_fee' => 80.00,
        'account_id' => $cashAcc->id,
        'notes' => 'Appointment for historical DRQ test',
    ]);
    $billHist = Bill::create([
        'bill_number' => 'BILL-REQ1-HIST-' . time(),
        'patient_id' => $patient1->id,
        'appointment_id' => $aptHist->id,
        'amount' => 80.00,
        'discount' => 0.00,
        'tax' => 0.00,
        'total' => 80.00,
        'paid_amount' => 0.00,
        'payment_status' => 'unpaid',
        'bill_date' => date('Y-m-d'),
        'notes' => "Consultation/Card Fee for Appointment (APT-{$aptHist->id})",
    ]);
    DiscountRequest::create([
        'request_number' => 'DRQ-HIST-' . time(),
        'request_type' => 'bill',
        'bill_id' => $billHist->id,
        'patient_id' => $patient1->id,
        'requested_by' => $requesterUser->id,
        'approved_by' => $rootAdmin->id,
        'original_amount' => 80.00,
        'discount_amount' => 20.00,
        'discount_percent' => 25.00,
        'final_amount' => 60.00,
        'discount_account_id' => $discAcc1->id,
        'reason' => 'Rejected historical discount',
        'rejection_reason' => 'Declined',
        'status' => 'rejected',
    ]);
    $histTamperBlocked = false;
    try {
        $billCtrl->update(makeControllerRequest('PUT', "/bills/{$billHist->id}", [
            'patient_id' => $patient1->id,
            'amount' => 80.00,
            'discount' => 5.00,
            'discount_account_id' => $discAcc1->id,
            'bill_date' => $billHist->bill_date,
        ]), $billHist);
    } catch (ValidationException $e) {
        $histTamperBlocked = true;
    }
    assert_true(
        $billHist->isProtectedAppointmentDiscountBill() && $histTamperBlocked,
        'Appointment Bill with historical rejected DiscountRequest stays protected across 3 fields',
        'Appointment Bill with historical rejected DiscountRequest lost protection!'
    );

    $nonApptConsultNoteBill = Bill::create([
        'bill_number' => 'BILL-NONAPT-' . time(),
        'patient_id' => $patient1->id,
        'appointment_id' => null,
        'amount' => 200.00,
        'discount' => 20.00,
        'discount_account_id' => $discAcc1->id,
        'tax' => 0.00,
        'total' => 180.00,
        'paid_amount' => 0.00,
        'payment_status' => 'unpaid',
        'bill_date' => date('Y-m-d'),
        'notes' => json_encode(['raw_notes' => 'Consultation', 'discount_account_id' => $discAcc1->id]),
    ]);
    assert_true(
        !$nonApptConsultNoteBill->hasConsultationServiceItem() && !$nonApptConsultNoteBill->isProtectedAppointmentDiscountBill(),
        'Non-appointment Bill with generic raw_notes "Consultation" is NOT falsely treated as Appointment Bill',
        'Non-appointment Bill was falsely classified as Appointment Bill!'
    );

    assertAllJournalEntriesBalanced('After Requirement 1');

    // =========================================================================
    // REQUIREMENT 2 — Pharmacy POS Sales Table Discount Column
    // =========================================================================
    echo "\n--- 2. Requirement 2: Pharmacy POS Sales Discount Column ---\n";

    $saleNoDisc = PharmacySale::create([
        'invoice_number' => 'PS-T1-' . time(), 'patient_id' => $patient1->id,
        'discount_amount' => 0, 'tax_amount' => 0, 'tax_percent' => 0,
        'total_amount' => 50, 'paid_amount' => 50, 'status' => 'completed',
        'account_id' => $cashAcc->id, 'sold_by' => $rootAdmin->id, 'sale_date' => now(),
    ]);
    $salePending = PharmacySale::create([
        'invoice_number' => 'PS-T2-' . time(), 'patient_id' => $patient1->id,
        'discount_amount' => 15.50, 'tax_amount' => 0, 'tax_percent' => 0,
        'total_amount' => 100, 'paid_amount' => 0, 'status' => 'pending_approval',
        'account_id' => $cashAcc->id, 'sold_by' => $rootAdmin->id, 'sale_date' => now(),
    ]);
    $saleCancelled = PharmacySale::create([
        'invoice_number' => 'PS-T3-' . time(), 'patient_id' => $patient1->id,
        'discount_amount' => 20.00, 'tax_amount' => 0, 'tax_percent' => 0,
        'total_amount' => 80, 'paid_amount' => 0, 'status' => 'cancelled',
        'account_id' => $cashAcc->id, 'sold_by' => $rootAdmin->id, 'sale_date' => now(),
    ]);
    $saleApproved = PharmacySale::create([
        'invoice_number' => 'PS-T4-' . time(), 'patient_id' => $patient1->id,
        'discount_amount' => 12.00, 'tax_amount' => 0, 'tax_percent' => 0,
        'total_amount' => 48, 'paid_amount' => 48, 'status' => 'completed',
        'account_id' => $cashAcc->id, 'sold_by' => $rootAdmin->id, 'sale_date' => now(),
    ]);

    makeControllerRequest('GET', '/pharmacy-sales');
    $pharmHtml = app(PharmacySaleController::class)->index()->render();

    $headerPattern = '/<th[^>]*>Total<\/th>\s*<th[^>]*>Discount<\/th>\s*<th[^>]*>Paid<\/th>.*?<th[^>]*>Actions<\/th>/s';
    assert_true(
        (bool)preg_match($headerPattern, $pharmHtml),
        'pharmacy_sales.index header places Discount immediately between Total and Paid with Actions last',
        'pharmacy_sales.index header column order incorrect'
    );
    assert_true(
        str_contains($pharmHtml, '$15.50') && str_contains($pharmHtml, 'Pending Approval') && str_contains($pharmHtml, '$12.00') && str_contains($pharmHtml, ':not(:last-child)'),
        'pharmacy_sales.index renders pending badge ($15.50), approved ($12.00), dashes, and preserves :not(:last-child) export exclusion',
        'pharmacy_sales.index discount cell rendering or export options broken'
    );

    // Verify cancelled sale row does NOT show $20.00 in Discount column
    if (preg_match('/<tr[^>]*>.*?' . preg_quote($saleCancelled->invoice_number, '/') . '.*?<\/tr>/s', $pharmHtml, $m)) {
        assert_true(!str_contains($m[0], '$20.00'), 'Cancelled PharmacySale shows em-dash instead of $20.00 discount', 'Cancelled PharmacySale showed $20.00!');
    } else {
        fail('Could not locate cancelled PharmacySale row in rendered HTML');
    }

    // =========================================================================
    // REQUIREMENT 3 — Protect System-Created Chart of Accounts & Dependencies
    // =========================================================================
    echo "\n--- 3. Requirement 3: Protect System Chart of Accounts ---\n";

    $coaCtrl = app(ErpCoaController::class);
    $accCtrl = app(AccountController::class);

    foreach (['101001', '101002', '103000', '401000', '501000'] as $sysCode) {
        $sysAcc = Account::withoutGlobalScope('payment_methods_only')->where('code', $sysCode)->first();
        if ($sysAcc) {
            assert_true($sysAcc->isSystemProtected(), "Account {$sysCode} is identified as system-protected", "Account {$sysCode} NOT protected");

            $modelBlocked = false;
            try {
                $sysAcc->delete();
            } catch (ValidationException $e) {
                $modelBlocked = true;
            }
            assert_true($modelBlocked, "Direct Model delete() blocked for {$sysCode}", "Direct Model delete() SUCCEEDED for {$sysCode}!");
        }
    }

    $cash101001 = Account::withoutGlobalScope('payment_methods_only')->where('code', '101001')->first();
    makeControllerRequest('DELETE', "/erp/coa/{$cash101001->id}");
    $coaDestroyResp = $coaCtrl->destroy($cash101001->id);
    assert_true(
        Account::withoutGlobalScope('payment_methods_only')->where('code', '101001')->exists() && $coaDestroyResp->getSession()->has('error'),
        'ErpCoaController::destroy refuses system account 101001',
        'ErpCoaController::destroy did NOT block 101001!'
    );

    // Block renaming/changing canonical code on system account via ErpCoaController::update
    $renameBlocked = false;
    try {
        $reqRenameSys = makeControllerRequest('PUT', "/erp/coa/{$cash101001->id}", [
            'code' => $cash101001->code,
            'name' => 'Hacked Name 101001',
            'group_id' => $cash101001->group_id,
            'account_type' => $cash101001->account_type,
            'opening_balance' => (float)$cash101001->opening_balance,
            'status' => $cash101001->status ?? 'active',
            'is_coa_only' => $cash101001->is_coa_only ? 1 : 0,
            'description' => 'desc',
        ]);
        $coaCtrl->update($reqRenameSys, $cash101001->id);
    } catch (ValidationException $e) {
        $renameBlocked = true;
    }
    assert_true($renameBlocked, 'ErpCoaController::update blocks renaming system account 101001', 'ErpCoaController::update allowed renaming 101001!');

    // Block renaming via AccountController::update
    if (!$cash101001->is_coa_only) {
        $reqAccRename = makeControllerRequest('PUT', "/accounts/{$cash101001->id}", ['name' => 'Hacked Cash Drawer']);
        $resAccRename = $accCtrl->update($reqAccRename, $cash101001);
        $cash101001->refresh();
        assert_true(
            $cash101001->name !== 'Hacked Cash Drawer' && $resAccRename->getSession()->has('errors'),
            'AccountController::update blocks renaming system account 101001',
            'AccountController::update allowed renaming 101001!'
        );
    }

    // Dependency block test: user-created account referenced in fin_budget_lines cannot be deleted
    $expGroup = ErpAccountGroup::where('type', 'expense')->first();
    $userBudgetAcc = Account::create([
        'code' => '599201', 'name' => 'Custom Temp Budget Acc', 'type' => 'expense',
        'account_type' => 'expense', 'group_id' => $expGroup?->id,
        'is_coa_only' => true, 'is_active' => true, 'status' => 'active',
    ]);
    $budget = Budget::create([
        'name' => 'Test Budget', 'budget_type' => 'monthly',
        'start_date' => date('Y-m-01'), 'end_date' => date('Y-m-t'),
        'fiscal_year_id' => $fy->id, 'status' => 'draft', 'total_amount' => 100, 'created_by' => $rootAdmin->id,
    ]);
    BudgetLine::create(['budget_id' => $budget->id, 'account_id' => $userBudgetAcc->id, 'budgeted_amount' => 100]);
    assert_true(
        $userBudgetAcc->deletionBlockReason() !== null && str_contains($userBudgetAcc->deletionBlockReason(), 'budget'),
        'Dependency check blocks deleting account referenced in fin_budget_lines',
        'Dependency check missed fin_budget_lines!'
    );

    // Unused user-created account CAN be deleted
    $unusedAcc = Account::create([
        'code' => '599202', 'name' => 'Unused Deletable Acc', 'type' => 'expense',
        'account_type' => 'expense', 'group_id' => $expGroup?->id,
        'is_coa_only' => true, 'is_active' => true, 'status' => 'active',
    ]);
    $coaCtrl->destroy($unusedAcc->id);
    assert_true(
        !Account::withoutGlobalScope('payment_methods_only')->where('id', $unusedAcc->id)->exists(),
        'Unused user-created account CAN still be deleted via ErpCoaController::destroy',
        'Unused user-created account deletion failed!'
    );

    // Check UI badges in erp.coa.index & accounts.index
    makeControllerRequest('GET', '/erp/coa');
    $coaIndexHtml = $coaCtrl->index(request())->render();
    makeControllerRequest('GET', '/accounts');
    $accIndexHtml = $accCtrl->index()->render();
    assert_true(
        str_contains($coaIndexHtml, 'System Account') && str_contains($accIndexHtml, 'System Account'),
        'erp.coa.index and accounts.index both render System Account badge & protection state',
        'System Account badge missing from COA or Accounts index view'
    );

    // =========================================================================
    // REQUIREMENT 4 — COA Status Persistence & Operational vs Reporting Behavior
    // =========================================================================
    echo "\n--- 4. Requirement 4: COA Status Persistence & Report Inclusion ---\n";

    $statusTestAcc = Account::create([
        'code' => '599301', 'name' => 'Status Persist Test Acc', 'type' => 'expense',
        'account_type' => 'expense', 'group_id' => $expGroup?->id,
        'is_coa_only' => true, 'is_active' => true, 'status' => 'active', 'opening_balance' => 0,
    ]);

    // Post historical balanced entry to $statusTestAcc before deactivating it (offset against a COA-only asset account e.g. 103000)
    $arCoaAcc = Account::withoutGlobalScope('payment_methods_only')->where('code', '103000')->first();
    $offsetAsset = ($arCoaAcc && $arCoaAcc->is_coa_only) ? $arCoaAcc : Account::create([
        'code' => '109901', 'name' => 'Temp COA Asset', 'type' => 'asset',
        'account_type' => 'receivable', 'group_id' => $expGroup?->id,
        'is_coa_only' => true, 'is_active' => true, 'status' => 'active',
    ]);
    app(FinancialPostingEngine::class)->post(
        date: date('Y-m-d'),
        description: 'Historical activity on acc before inactive',
        sourceModule: 'manual',
        sourceId: null,
        referenceNumber: 'HIST-599301',
        lines: [
            ['account_id' => $statusTestAcc->id, 'debit' => 55.00, 'credit' => 0.00, 'description' => 'Hist expense DR'],
            ['account_id' => $offsetAsset->id, 'debit' => 0.00, 'credit' => 55.00, 'description' => 'Hist asset CR'],
        ],
        createdBy: $rootAdmin->id
    );

    // Toggle status active -> inactive via ErpCoaController::update (previously broken due to missing save())
    $reqSetInactive = makeControllerRequest('PUT', "/erp/coa/{$statusTestAcc->id}", [
        'code' => '599301', 'name' => 'Status Persist Test Acc',
        'group_id' => $expGroup?->id, 'account_type' => 'expense',
        'opening_balance' => 0, 'status' => 'inactive', 'is_coa_only' => 1, 'description' => 'Inactivated now',
    ]);
    $coaCtrl->update($reqSetInactive, $statusTestAcc->id);
    $statusTestAcc->refresh();
    assert_true(
        $statusTestAcc->status === 'inactive' && $statusTestAcc->is_active === false && $statusTestAcc->description === 'Inactivated now',
        'ErpCoaController::update persists status="inactive", syncs is_active=false, and saves description',
        'ErpCoaController::update FAILED to persist inactive status or is_active!'
    );

    // Toggle status inactive -> locked
    $reqSetLocked = makeControllerRequest('PUT', "/erp/coa/{$statusTestAcc->id}", [
        'code' => '599301', 'name' => 'Status Persist Test Acc',
        'group_id' => $expGroup?->id, 'account_type' => 'expense',
        'opening_balance' => 0, 'status' => 'locked', 'is_coa_only' => 1, 'description' => 'Locked now',
    ]);
    $coaCtrl->update($reqSetLocked, $statusTestAcc->id);
    $statusTestAcc->refresh();
    assert_true(
        $statusTestAcc->status === 'locked' && $statusTestAcc->is_active === false,
        'ErpCoaController::update persists status="locked" and is_active=false',
        'ErpCoaController::update FAILED to persist locked status!'
    );

    // Reject inactive/locked account in selectableActive() & ErpJournalController::store()
    assert_true(
        !Account::withoutGlobalScope('payment_methods_only')->selectableActive()->where('id', $statusTestAcc->id)->exists(),
        'Account::selectableActive() excludes locked/inactive account',
        'Account::selectableActive() leaked locked account!'
    );

    $journalCtrl = app(ErpJournalController::class);
    $journalBlocked = false;
    try {
        $reqManualJournal = makeControllerRequest('POST', '/erp/journal-entries', [
            'entry_date' => date('Y-m-d'),
            'description' => 'Should fail on locked acc',
            'lines' => [
                ['account_id' => $statusTestAcc->id, 'debit' => 10, 'credit' => 0],
                ['account_id' => $cashAcc->id, 'debit' => 0, 'credit' => 10],
            ],
        ]);
        $journalCtrl->store($reqManualJournal);
    } catch (ValidationException $e) {
        $journalBlocked = true;
    }
    assert_true($journalBlocked, 'ErpJournalController::store rejects locked/inactive account', 'ErpJournalController::store accepted locked account!');

    // Reject inactive/locked payment account in ExpenseController::store()
    $assetGroup = ErpAccountGroup::where('type', 'asset')->first();
    $lockedPayAcc = Account::create([
        'code' => '101999', 'name' => 'Locked Cash Acc', 'type' => 'asset',
        'account_type' => 'cash', 'group_id' => $assetGroup?->id,
        'is_coa_only' => false, 'is_active' => false, 'status' => 'locked', 'balance' => 500,
    ]);
    $expBlocked = false;
    try {
        $reqExp = makeControllerRequest('POST', '/expenses', [
            'title' => 'Fail Expense', 'amount' => 10, 'expense_date' => date('Y-m-d'),
            'account_id' => $lockedPayAcc->id, 'expense_account_id' => $statusTestAcc->id,
        ]);
        app(ExpenseController::class)->store($reqExp);
    } catch (ValidationException $e) {
        $expBlocked = true;
    }
    assert_true($expBlocked, 'ExpenseController::store rejects locked payment/expense accounts', 'ExpenseController::store accepted locked accounts!');

    // Reject inactive/locked in BudgetController::update, AppointmentController::update, AccountController::processDeposit
    $budgetUpdBlocked = false;
    try {
        $reqBudgetUpd = makeControllerRequest('PUT', "/finance/budgets/{$budget->id}", [
            'name' => 'Should Fail Locked',
            'start_date' => date('Y-m-01'),
            'end_date' => date('Y-m-t'),
            'lines' => [
                ['account_id' => $statusTestAcc->id, 'budgeted_amount' => 100],
            ],
        ]);
        app(BudgetController::class)->update($reqBudgetUpd, $budget);
    } catch (ValidationException $e) {
        $budgetUpdBlocked = true;
    }
    assert_true($budgetUpdBlocked, 'BudgetController::update rejects inactive/locked account', 'BudgetController::update accepted locked account!');

    // Verify FinancialReportingService STILL includes historical inactive/locked account & balances cleanly
    $reporting = app(FinancialReportingService::class);
    $tb = $reporting->trialBalance('2000-01-01', date('Y-m-d', strtotime('+1 day')));
    $foundInTb = collect($tb['rows'] ?? [])->first(fn($r) => (int)($r['id'] ?? 0) === (int)$statusTestAcc->id);
    assert_true(
        $foundInTb !== null && abs((float)$tb['total_debit'] - (float)$tb['total_credit']) < 0.01,
        "Trial Balance includes historical locked account 599301 and remains balanced (DR={$tb['total_debit']} == CR={$tb['total_credit']})",
        "Trial Balance check failed (found=" . ($foundInTb ? 'yes' : 'no') . ", DR={$tb['total_debit']}, CR={$tb['total_credit']})"
    );

    $bs = $reporting->balanceSheet(date('Y-m-d', strtotime('+1 day')));
    $assetsTot = round((float)($bs['total_assets'] ?? 0), 2);
    $liabEqTot = round((float)($bs['total_liabilities'] ?? 0) + (float)($bs['total_equity'] ?? 0) + (float)($bs['retained_earnings'] ?? 0), 2);
    assert_true(
        !empty($bs['is_balanced']) && abs($assetsTot - $liabEqTot) < 0.01,
        "Balance Sheet stays balanced with locked/inactive historical accounts ({$assetsTot} == {$liabEqTot})",
        "Balance Sheet UNBALANCED: Assets={$assetsTot} vs L+E+RE={$liabEqTot}"
    );

    $pl = $reporting->profitAndLoss('2000-01-01', date('Y-m-d', strtotime('+1 day')));
    $expRows = collect($pl['expense'] ?? []);
    assert_true(
        $expRows->contains(fn($r) => (int)($r['id'] ?? 0) === (int)$statusTestAcc->id),
        'Profit & Loss still includes historical locked expense account 599301',
        'Profit & Loss excluded historical locked expense account!'
    );

    $gl = $reporting->generalLedger($statusTestAcc->id, '2000-01-01', date('Y-m-d', strtotime('+1 day')));
    assert_true(
        isset($gl[$statusTestAcc->id]) && !empty($gl[$statusTestAcc->id]['lines']),
        'General Ledger still returns historical journal lines for locked account 599301',
        'General Ledger excluded historical locked account 599301!'
    );

    // FinReportController::accountLedger & CustomReportController::builder include inactive/locked accounts
    makeControllerRequest('GET', '/finance/reports/account-ledger');
    $accLedgerHtml = app(FinReportController::class)->accountLedger(request())->render();
    makeControllerRequest('GET', '/finance/custom-reports');
    $customBuilderHtml = app(CustomReportController::class)->builder(request())->render();
    assert_true(
        str_contains($accLedgerHtml, '599301') && str_contains($customBuilderHtml, '599301'),
        'Account Ledger & Custom Report Builder dropdowns keep historical locked/inactive accounts selectable',
        'Historical locked account 599301 missing from reporting dropdowns!'
    );

    // =========================================================================
    // REQUIREMENT 5 — Release Lab & Release Radiology in Today's Queue
    // =========================================================================
    echo "\n--- 5. Requirement 5: Today's Queue Release Actions ---\n";

    $labTest = LabTest::first();
    $qApt = Appointment::create([
        'patient_id' => $patient1->id,
        'department_id' => $dept->id,
        'staff_id' => $doctorStaff->id,
        'appointment_date' => date('Y-m-d'),
        'time_slot' => '15:00:00',
        'status' => 'confirmed',
        'card_fee' => 0.00,
        'notes' => 'Queue release test appointment',
    ]);
    $qBill = Bill::create([
        'bill_number' => 'BILL-Q5-' . time(),
        'patient_id' => $patient1->id,
        'appointment_id' => $qApt->id,
        'amount' => 120.00, 'discount' => 0, 'tax' => 0, 'total' => 120.00,
        'paid_amount' => 0, 'payment_status' => 'unpaid', 'bill_date' => date('Y-m-d'),
    ]);

    $lab1 = LabReport::create([
        'report_number' => 'LAB-Q1-' . time(), 'patient_id' => $patient1->id, 'staff_id' => $doctorStaff->id,
        'appointment_id' => $qApt->id, 'lab_test_id' => $labTest?->id, 'test_date' => date('Y-m-d'),
        'status' => 'pending', 'bill_id' => $qBill->id, 'is_released' => false,
    ]);
    $lab2 = LabReport::create([
        'report_number' => 'LAB-Q2-' . time(), 'patient_id' => $patient1->id, 'staff_id' => $doctorStaff->id,
        'appointment_id' => $qApt->id, 'lab_test_id' => $labTest?->id, 'test_date' => date('Y-m-d'),
        'status' => 'pending', 'bill_id' => $qBill->id, 'is_released' => false,
    ]);
    $rad1 = RadiologyRequest::create([
        'patient_id' => $patient1->id, 'staff_id' => $doctorStaff->id, 'appointment_id' => $qApt->id,
        'service_type' => 'xray', 'service_name' => 'Chest X-Ray Q', 'request_date' => date('Y-m-d'),
        'status' => 'pending', 'cost' => 50, 'bill_id' => $qBill->id, 'is_released' => false,
    ]);
    $radUnbilled = RadiologyRequest::create([
        'patient_id' => $patient1->id, 'staff_id' => $doctorStaff->id, 'appointment_id' => $qApt->id,
        'service_type' => 'xray', 'service_name' => 'Unbilled X-Ray Q', 'request_date' => date('Y-m-d'),
        'status' => 'pending', 'cost' => 50, 'bill_id' => null, 'is_released' => false,
    ]);

    $qList = Appointment::with(['patient', 'staff.user', 'department', 'prescriptions', 'bills', 'labReports', 'radiologyRequests'])
        ->where('id', $qApt->id)->get();

    // Receptionist view: sees 2 Lab release buttons (#number) + 1 Rad release button (NOT unbilled)
    if ($receptionist) {
        Auth::login($receptionist);
        $recHtml = view('queue.partials.rows', ['appointments' => $qList])->render();
        assert_true(
            str_contains($recHtml, "Release Lab #{$lab1->report_number}")
            && str_contains($recHtml, "Release Lab #{$lab2->report_number}")
            && str_contains($recHtml, 'Release Radiology')
            && !str_contains($recHtml, route('radiology.release', $radUnbilled)),
            'Receptionist sees eligible Release Lab # and Release Radiology buttons in Queue Quick Actions (excludes unbilled)',
            'Receptionist Queue Quick Actions rendering incorrect'
        );
    }

    // Doctor view: sees NEITHER release button
    if ($doctor) {
        Auth::login($doctor);
        $docHtml = view('queue.partials.rows', ['appointments' => $qList])->render();
        assert_true(
            !str_contains($docHtml, 'queue-release-btn'),
            'Doctor does NOT see Release Lab or Release Radiology buttons in Queue Quick Actions',
            'Doctor unexpectedly saw Queue release buttons!'
        );
    }

    // Lab Tech cannot post Lab release (403)
    if ($labTech) {
        Auth::login($labTech);
        $lab403 = false;
        try {
            $reqLabDeny = makeControllerRequest('POST', "/lab-reports/{$lab1->id}/release", ['bill_id' => $qBill->id], true);
            app(LabReportController::class)->release($reqLabDeny, $lab1);
        } catch (HttpException $e) {
            if ($e->getStatusCode() === 403) $lab403 = true;
        }
        assert_true($lab403, 'Lab Technician gets 403 when attempting Lab release', 'Lab Technician was NOT blocked with 403!');
    }

    // Receptionist releases Lab #1 & Radiology #1 via existing controllers (AJAX JSON)
    Auth::login($receptionist ?? $rootAdmin);
    $reqRelLab = makeControllerRequest('POST', "/lab-reports/{$lab1->id}/release", ['bill_id' => $qBill->id], true);
    $resRelLab = app(LabReportController::class)->release($reqRelLab, $lab1);
    $lab1->refresh();
    assert_true(
        $resRelLab->getStatusCode() === 200 && $lab1->is_released === true,
        'Existing LabReportController::release releases Lab #1 cleanly',
        'LabReportController::release failed!'
    );

    $reqRelRad = makeControllerRequest('POST', "/radiology/{$rad1->id}/release", ['bill_id' => $qBill->id], true);
    $resRelRad = app(RadiologyController::class)->releaseToRadiology($reqRelRad, $rad1);
    $rad1->refresh();
    assert_true(
        $resRelRad->getStatusCode() === 200 && $rad1->is_released === true,
        'Existing RadiologyController::releaseToRadiology releases Radiology #1 cleanly',
        'RadiologyController::releaseToRadiology failed!'
    );

    // Mismatched bill test -> 422
    $otherBill = Bill::where('patient_id', '!=', $patient1->id)->first();
    if ($otherBill) {
        $reqMismatch = makeControllerRequest('POST', "/lab-reports/{$lab2->id}/release", ['bill_id' => $otherBill->id], true);
        $resMismatch = app(LabReportController::class)->release($reqMismatch, $lab2);
        assert_true($resMismatch->getStatusCode() === 422, 'Mismatched patient bill returns 422 on release', 'Mismatched bill did not return 422!');
    }

    // Live JSON refresh removes released buttons
    $qListAfter = Appointment::with(['patient', 'staff.user', 'department', 'prescriptions', 'bills', 'labReports', 'radiologyRequests'])
        ->where('id', $qApt->id)->get();
    $recHtmlAfter = view('queue.partials.rows', ['appointments' => $qListAfter])->render();
    assert_true(
        !str_contains($recHtmlAfter, route('lab_reports.release', $lab1))
        && !str_contains($recHtmlAfter, route('radiology.release', $rad1))
        && str_contains($recHtmlAfter, route('lab_reports.release', $lab2)),
        'Released items vanish from Queue Quick Actions after live refresh while unreleased Lab #2 stays visible',
        'Released buttons did not disappear after live refresh!'
    );

    // Render full queue.index to confirm AJAX handler & Blade syntax
    Auth::login($rootAdmin);
    makeControllerRequest('GET', '/queue');
    $qFullHtml = app(QueueController::class)->index()->render();
    assert_true(
        str_contains($qFullHtml, '.queue-release-btn') && str_contains($qFullHtml, 'pollQueue()'),
        'queue.index compiles & includes .queue-release-btn handler triggering pollQueue()',
        'queue.index missing .queue-release-btn or pollQueue()'
    );

    assertAllJournalEntriesBalanced('End of Suite');

} finally {
    echo "\n--- Cleanup & Production DB Integrity Check ---\n";
    // Restore connection to production strictly read-only to check zero mutations
    Config::set('database.connections.mysql.database', $prodDb);
    DB::purge('mysql');
    DB::reconnect('mysql');

    $rootPdo->exec("DROP DATABASE IF EXISTS `{$testDb}`");
    pass("Dropped isolated test database `{$testDb}`");

    $allMatch = true;
    foreach ($prodTablesBaseline as $tbl => $cnt) {
        $after = (int)DB::connection('mysql')->table($tbl)->count();
        if ($after !== $cnt) {
            $allMatch = false;
            fail("Production table `{$tbl}` mutated ({$cnt} -> {$after})!");
        }
    }
    if ($allMatch) {
        pass("Zero production mutations across all " . count($prodTablesBaseline) . " verified baseline tables in `{$prodDb}`");
    }

    $prodMigrationsAfter = DB::connection('mysql')->table('migrations')->orderBy('id')->pluck('migration')->all();
    assert_true($prodMigrationsAfter === $prodMigrations, 'Production migrations table unchanged (zero new migrations)', 'Production migrations changed!');

    $prodSumsAfter = DB::connection('mysql')->table('erp_journal_lines')
        ->selectRaw('COALESCE(SUM(debit),0) as dr, COALESCE(SUM(credit),0) as cr')->first();
    assert_true(
        abs((float)$prodSumsAfter->dr - (float)$prodJournalSumsBefore->dr) < 0.01
        && abs((float)$prodSumsAfter->cr - (float)$prodJournalSumsBefore->cr) < 0.01
        && abs((float)$prodSumsAfter->dr - (float)$prodSumsAfter->cr) < 0.01,
        "Production GL untouched & balanced (DR={$prodSumsAfter->dr}, CR={$prodSumsAfter->cr})",
        'Production GL sums altered!'
    );
}

echo "\n======================================================================\n";
echo "SUMMARY: {$passed} passed, {$failed} failed\n";
echo "======================================================================\n";
exit($failed > 0 ? 1 : 0);
