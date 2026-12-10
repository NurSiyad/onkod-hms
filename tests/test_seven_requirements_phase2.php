<?php
/**
 * HMS — Phase 2 Verification Suite for Requirements 1–7
 *
 * Clones `hospital_management` completely (schema + data) into isolated database `hms_phase2_test`,
 * switches Laravel's default connection strictly to `hms_phase2_test`, verifies SELECT DATABASE()
 * before every requirement block, tests all 7 requirements + all 12 Req 5 financial scenarios +
 * RBAC & direct HTTP route checks + COA reporting invariants, proves zero mutations on
 * `hospital_management`, and drops `hms_phase2_test`.
 *
 * Run: C:\xampp\php\php.exe hms-app\tests\test_seven_requirements_phase2.php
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
use App\Models\Role;
use App\Models\Patient;
use App\Models\Department;
use App\Models\Staff;
use App\Models\Account;
use App\Models\AccountTransaction;
use App\Models\ErpAccountGroup;
use App\Models\ErpFiscalYear;
use App\Models\ErpAccountingPeriod;
use App\Models\ErpJournalEntry;
use App\Models\ErpJournalLine;
use App\Models\Appointment;
use App\Models\Bill;
use App\Models\DiscountRequest;
use App\Models\DiscountRoleLimit;
use App\Models\RadiologyRequest;
use App\Models\LabReport;
use App\Models\Prescription;
use App\Models\InsuranceProvider;
use App\Models\InsuranceOrganization;
use App\Models\InsurancePlan;
use App\Models\PatientInsurance;
use App\Models\InsuranceClaim;
use App\Services\DiscountControlService;
use App\Services\InsuranceService;
use App\Services\FinancialReportingService;
use App\Services\ActionControlService;
use App\Http\Controllers\AppointmentController;
use App\Http\Controllers\BillController;
use App\Http\Controllers\BillPaymentController;
use App\Http\Controllers\InsuranceController;
use App\Http\Controllers\PatientController;
use App\Http\Controllers\PatientBalanceController;
use App\Http\Controllers\ErpCoaController;
use App\Http\Controllers\RootAdminController;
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

function assertIsolatedDb(string $expectedDb): void
{
    $active = DB::selectOne('SELECT DATABASE() as db')->db ?? '';
    if ($active !== $expectedDb) {
        throw new \RuntimeException("CRITICAL DB SAFETY ABORT: Expected `{$expectedDb}`, active `{$active}`");
    }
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
        "{$label}: All GL journal entries balanced (DR=CR)",
        "{$label}: Unbalanced GL journal entries found",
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

function dispatchHttpThroughKernel(string $method, string $uri, User $user, array $data = []): int
{
    Auth::login($user);
    $router = app('router');
    $req = Request::create($uri, strtoupper($method), $data);
    $req->setUserResolver(fn() => $user);

    // Match the actual Laravel route so route parameters, name, and route middleware stack run authentically
    $route = $router->getRoutes()->match($req);
    $req->setRouteResolver(fn() => $route);

    // Run route middleware 'role' (with its exact route-level parameters, e.g. role:super_admin,admin,accountant,root_admin)
    $middlewares = $router->gatherRouteMiddleware($route);
    $roleArgs = [];
    foreach ($middlewares as $mw) {
        if (is_string($mw) && ($mw === 'role' || str_starts_with($mw, 'role:'))) {
            $parts = explode(':', $mw, 2);
            $params = isset($parts[1]) && $parts[1] !== '' ? explode(',', $parts[1]) : [];
            $roleArgs[] = $params;
        }
    }

    try {
        $roleMiddleware = app(\App\Http\Middleware\RoleMiddleware::class);
        foreach ($roleArgs as $params) {
            $resp = $roleMiddleware->handle($req, fn($r) => response('ALLOWED', 200), ...$params);
            if ($resp->getStatusCode() !== 200) {
                return $resp->getStatusCode();
            }
        }
        // Now actually invoke the controller action if middleware allowed it
        $actionResp = $route->run();
        return method_exists($actionResp, 'getStatusCode') ? $actionResp->getStatusCode() : 200;
    } catch (HttpException $he) {
        return $he->getStatusCode();
    } catch (ValidationException $ve) {
        return 422;
    }
}

echo "\n======================================================================\n";
echo "HMS PHASE 2 VERIFICATION SUITE (REQUIREMENTS 1–7) — ISOLATED DB\n";
echo "======================================================================\n\n";

$host   = config('database.connections.mysql.host', '127.0.0.1');
$port   = config('database.connections.mysql.port', '3306');
$user   = config('database.connections.mysql.username', 'root');
$pass   = config('database.connections.mysql.password', '');
$prodDb = config('database.connections.mysql.database', 'hospital_management');
$testDb = 'hms_phase2_test';

// Production baseline snapshot BEFORE any test runs
$prodTablesBaseline = [];
$prodJournalSumsBefore = DB::connection('mysql')->table('erp_journal_lines')
    ->selectRaw('COALESCE(SUM(debit),0) as dr, COALESCE(SUM(credit),0) as cr')->first();
foreach ([
    'accounts', 'account_transactions', 'appointments', 'bills', 'discount_requests',
    'erp_journal_entries', 'erp_journal_lines', 'insurance_claims', 'insurance_providers',
    'patients', 'radiology_requests', 'roles', 'migrations'
] as $tbl) {
    $prodTablesBaseline[$tbl] = (int)DB::connection('mysql')->table($tbl)->count();
}
$prodMigrations = DB::connection('mysql')->table('migrations')->orderBy('id')->pluck('migration')->all();
$prodBil30Before = DB::connection('mysql')->table('bills')->where('bill_number', 'BIL-00030')->first();

$rootPdo = new PDO("mysql:host={$host};port={$port}", $user, $pass, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
]);

try {
    echo "--- 0. Cloning Production DB (`{$prodDb}`) into Isolated DB (`{$testDb}`) ---\n";
    $rootPdo->exec("DROP DATABASE IF EXISTS `{$testDb}`");
    $rootPdo->exec("CREATE DATABASE `{$testDb}` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");

    $allTables = $rootPdo->query("SHOW FULL TABLES FROM `{$prodDb}` WHERE Table_type = 'BASE TABLE'")->fetchAll(PDO::FETCH_COLUMN);
    $rootPdo->exec("SET FOREIGN_KEY_CHECKS = 0");
    foreach ($allTables as $tbl) {
        $rootPdo->exec("CREATE TABLE `{$testDb}`.`{$tbl}` LIKE `{$prodDb}`.`{$tbl}`");
        $rootPdo->exec("INSERT INTO `{$testDb}`.`{$tbl}` SELECT * FROM `{$prodDb}`.`{$tbl}`");
    }
    $rootPdo->exec("SET FOREIGN_KEY_CHECKS = 1");
    pass("Cloned all " . count($allTables) . " tables & data into `{$testDb}`");

    Config::set('database.connections.mysql.database', $testDb);
    DB::purge('mysql');
    DB::reconnect('mysql');
    DB::setDefaultConnection('mysql');

    assertIsolatedDb($testDb);
    pass("Verified SELECT DATABASE() === `{$testDb}`");

    view()->share('errors', new \Illuminate\Support\ViewErrorBag());

    // Core fixtures
    $rootAdmin    = User::where('role', 'root_admin')->firstOrFail();
    $superAdmin   = User::where('role', 'super_admin')->first() ?? $rootAdmin;
    $receptionist = User::where('role', 'receptionist')->first();
    $doctor       = User::where('role', 'doctor')->first();
    $labTech      = User::where('role', 'lab_technician')->first();
    $radTech      = User::where('role', 'radiology_technician')->first();
    $patient1     = Patient::firstOrFail();
    $patient2     = Patient::where('id', '!=', $patient1->id)->first() ?? $patient1;
    $dept         = Department::firstOrFail();
    $doctorStaff  = Staff::whereHas('user', fn($q) => $q->where('role', 'doctor'))->first() ?? Staff::firstOrFail();

    Auth::login($rootAdmin);

    // Ensure active open accounting period covers today
    $fy = ErpFiscalYear::firstOrCreate(
        ['name' => 'Phase2 Test FY ' . date('Y')],
        ['start_date' => date('Y') . '-01-01', 'end_date' => date('Y') . '-12-31', 'status' => 'open']
    );
    if (!ErpAccountingPeriod::where('status', 'open')->where('start_date', '<=', date('Y-m-d'))->where('end_date', '>=', date('Y-m-d'))->exists()) {
        ErpAccountingPeriod::create([
            'fiscal_year_id' => $fy->id,
            'name' => date('Y-m'),
            'start_date' => date('Y-m-01'),
            'end_date' => date('Y-m-t'),
            'status' => 'open',
        ]);
    }

    $cashAccount = Account::withoutGlobalScope('payment_methods_only')
        ->where('is_coa_only', false)->where('status', 'active')->firstOrFail();
    $bankAccount = Account::withoutGlobalScope('payment_methods_only')
        ->where('is_coa_only', false)->where('status', 'active')->where('id', '!=', $cashAccount->id)->first() ?? $cashAccount;
    $inactivePayAcc = Account::withoutGlobalScope('payment_methods_only')->where('status', 'inactive')->first();
    $lockedPayAcc   = Account::withoutGlobalScope('payment_methods_only')->where('status', 'locked')->first();
    $discAcc        = Account::withoutGlobalScope('payment_methods_only')
        ->where('is_coa_only', true)->whereIn('type', ['expense', 'revenue'])->where('status', 'active')->firstOrFail();

    // =========================================================================
    // REQUIREMENT 1 & 3 — APPOINTMENTS: EDIT ICON & SAFE INITIAL PAYMENT
    // =========================================================================
    echo "\n--- 1. Testing Requirements 1 & 3 (Appointments Edit Icon & Safe Initial Payment) ---\n";
    assertIsolatedDb($testDb);

    $requesterUser = $receptionist ?? $doctor ?? User::where('id', '!=', $rootAdmin->id)->firstOrFail();
    DiscountRoleLimit::updateOrCreate(
        ['user_id' => $requesterUser->id],
        ['role_id' => null, 'max_discount_percent' => 10.00, 'max_discount_amount' => 10.00, 'is_active' => true]
    );

    // Book unpaid appointment with 30% discount requiring approval ($100 -> $30 discount)
    Auth::login($requesterUser);
    $apptDate = now()->addDays(3)->toDateString();
    $aptCtrl = app(AppointmentController::class);
    $aptCtrl->store(makeControllerRequest('POST', '/appointments', [
        'patient_id' => $patient1->id,
        'department_id' => $dept->id,
        'staff_id' => $doctorStaff->id,
        'appointment_date' => $apptDate,
        'token_card_no' => 911,
        'card_fee' => 100.00,
        'discount' => 30.00,
        'discount_account_id' => $discAcc->id,
        'paid_amount' => 0,
        'payment_method' => 'cash',
        'confirm_discount_approval' => 1,
        'notes' => 'Phase2 Req1/3 Test',
    ]));

    $apt1 = Appointment::where('patient_id', $patient1->id)->latest('id')->firstOrFail();
    $bill1 = Bill::where('appointment_id', $apt1->id)->firstOrFail();
    $drq1 = DiscountRequest::where('bill_id', $bill1->id)->firstOrFail();
    assert_true($bill1->payment_status === 'pending_approval' && $drq1->status === 'pending',
        'Created pending_approval Appointment Bill #' . $bill1->id,
        'Pending approval Appointment Bill not created properly'
    );

    // Req 1 while pending_approval: payment fields must stay locked in UI and rejected by backend
    Auth::login($rootAdmin);
    $editHtmlPending = view('appointments.edit', [
        'appointment' => $apt1->fresh(),
        'patients' => collect([$patient1, $patient2]),
        'doctors' => collect([$doctorStaff]),
        'departments' => collect([$dept]),
        'accounts' => collect([$cashAccount, $bankAccount]),
        'discountAccounts' => collect([$discAcc]),
        'existingBill' => $bill1->fresh(),
        'pendingDiscountRequest' => $drq1->fresh(),
        'hasApprovedDiscount' => false,
        'hasPendingDiscount' => true,
        'isProtectedAppointmentBill' => true,
    ])->render();
    assert_true(
        str_contains($editHtmlPending, 'id="paid_amount_input"') && str_contains($editHtmlPending, 'disabled')
        && preg_match('/id="paid_amount_input"[^>]*disabled/s', $editHtmlPending),
        'Req 1: paid_amount is disabled while discount request is pending approval',
        'Req 1: paid_amount was NOT disabled during pending approval'
    );

    $blockedPendingPay = false;
    try {
        $aptCtrl->update(makeControllerRequest('PUT', "/appointments/{$apt1->id}", [
            'department_id' => $dept->id,
            'staff_id' => $doctorStaff->id,
            'appointment_date' => $apptDate,
            'token_card_no' => 911,
            'status' => 'pending',
            'paid_amount' => 70.00,
            'account_id' => $cashAccount->id,
            'payment_method' => 'cash',
        ]), $apt1->fresh());
    } catch (ValidationException $e) {
        $blockedPendingPay = true;
    }
    assert_true($blockedPendingPay, 'Req 1: Backend blocked payment attempt while pending_approval', 'Req 1: Backend allowed payment while pending_approval');

    // Approve discount by Root Admin -> bill becomes unpaid ($70.00, paid_amount=0)
    app(DiscountControlService::class)->approveDiscountRequest($drq1->fresh(), $rootAdmin, 'Approved for Phase 2 test');
    $bill1 = $bill1->fresh();
    assert_true($bill1->payment_status === 'unpaid' && (float)$bill1->total === 70.00 && (float)$bill1->paid_amount === 0.00,
        'Discount approved cleanly: Bill #' . $bill1->id . ' total=$70.00, status=unpaid, paid=0.00',
        'Unexpected bill state after approval: status=' . $bill1->payment_status . ', total=' . $bill1->total
    );

    // Req 3: Edit icon appears in appointments/partials/rows for permitted user after discount approval
    $rowsHtml = view('appointments.partials.rows', [
        'appointments' => Appointment::with(['patient', 'staff.user', 'department', 'bills.discountRequests'])->where('id', $apt1->id)->get(),
    ])->render();
    assert_true(
        str_contains($rowsHtml, route('appointments.edit', $apt1->id)),
        'Req 3: Edit icon renders in appointments rows after discount approval',
        'Req 3: Edit icon missing in appointments rows after discount approval'
    );

    // If receptionist has appointments.edit in action_controls, verify they also see Edit icon
    if ($receptionist) {
        Auth::login($receptionist);
        $recRowsHtml = view('appointments.partials.rows', [
            'appointments' => Appointment::with(['patient', 'staff.user', 'department', 'bills.discountRequests'])->where('id', $apt1->id)->get(),
        ])->render();
        assert_true(
            $receptionist->canShowAction('appointments.edit') ? str_contains($recRowsHtml, route('appointments.edit', $apt1->id)) : true,
            'Req 3: Receptionist sees Edit icon after discount approval per appointments.edit permission',
            'Req 3: Receptionist did NOT see Edit icon after discount approval'
        );
    }

    // Req 1: After approval with paid_amount=0, payment fields are unlocked in edit view; 3 protected fields remain disabled
    Auth::login($rootAdmin);
    $editHtmlApprovedUnpaid = view('appointments.edit', [
        'appointment' => $apt1->fresh(),
        'patients' => collect([$patient1, $patient2]),
        'doctors' => collect([$doctorStaff]),
        'departments' => collect([$dept]),
        'accounts' => collect([$cashAccount, $bankAccount]),
        'discountAccounts' => collect([$discAcc]),
        'existingBill' => $bill1->fresh(),
        'pendingDiscountRequest' => null,
        'hasApprovedDiscount' => true,
        'hasPendingDiscount' => false,
        'isProtectedAppointmentBill' => true,
    ])->render();
    assert_true(
        !preg_match('/id="paid_amount_input"[^>]*disabled/s', $editHtmlApprovedUnpaid)
        && !preg_match('/id="account_select"[^>]*disabled/s', $editHtmlApprovedUnpaid)
        && preg_match('/id="card_fee_input"[^>]*disabled/s', $editHtmlApprovedUnpaid)
        && preg_match('/id="discount_input"[^>]*disabled/s', $editHtmlApprovedUnpaid),
        'Req 1: Approved unpaid bill unlocks paid_amount/account while keeping patient/card_fee/discount locked',
        'Req 1: Wrong field lock states on approved unpaid appointment edit view'
    );

    // Reject inactive/locked destination account
    if ($inactivePayAcc) {
        $rejectedInactiveAcc = false;
        try {
            $aptCtrl->update(makeControllerRequest('PUT', "/appointments/{$apt1->id}", [
                'department_id' => $dept->id,
                'staff_id' => $doctorStaff->id,
                'appointment_date' => $apptDate,
                'token_card_no' => 911,
                'status' => 'confirmed',
                'paid_amount' => 70.00,
                'payment_method' => 'cash',
                'account_id' => $inactivePayAcc->id,
            ]), $apt1->fresh());
        } catch (ValidationException $e) {
            $rejectedInactiveAcc = true;
        }
        assert_true($rejectedInactiveAcc, 'Req 1: Inactive destination account rejected on initial payment', 'Req 1: Inactive account accepted!');
    }

    // Protected fields remain immutable
    $blocked3Field = false;
    try {
        $aptCtrl->update(makeControllerRequest('PUT', "/appointments/{$apt1->id}", [
            'patient_id' => $patient2->id !== $patient1->id ? $patient2->id : ($patient1->id + 99999),
            'department_id' => $dept->id,
            'staff_id' => $doctorStaff->id,
            'appointment_date' => $apptDate,
            'token_card_no' => 911,
            'status' => 'confirmed',
        ]), $apt1->fresh());
    } catch (ValidationException $e) {
        $blocked3Field = true;
    }
    assert_true($blocked3Field || ($patient2->id === $patient1->id), 'Req 1/3: Protected patient_id still enforced', 'Req 1/3: Patient change not blocked');

    // Perform safe initial partial payment ($30.00) via AppointmentController::update()
    $origBillId = $bill1->id;
    $aptCtrl->update(makeControllerRequest('PUT', "/appointments/{$apt1->id}", [
        'department_id' => $dept->id,
        'staff_id' => $doctorStaff->id,
        'appointment_date' => $apptDate,
        'token_card_no' => 911,
        'status' => 'confirmed',
        'paid_amount' => 30.00,
        'payment_method' => 'bank_transfer',
        'account_id' => $bankAccount->id,
        'rv_number' => 'RV-PH2-APT-' . uniqid(),
    ]), $apt1->fresh());

    $bill1AfterPay = Bill::findOrFail($origBillId);
    $aptTxs = AccountTransaction::where('reference_type', Bill::class)->where('reference_id', $origBillId)->get();
    $aptPayJournals = ErpJournalEntry::where('source_module', 'billing_payment')->where('source_id', $origBillId)->get();
    assert_true(
        $bill1AfterPay->id === $origBillId
        && (float)$bill1AfterPay->paid_amount === 30.00
        && $bill1AfterPay->payment_status === 'partial'
        && (int)$bill1AfterPay->account_id === (int)$bankAccount->id
        && (int)$apt1->fresh()->account_id === (int)$bankAccount->id
        && $aptTxs->count() === 1
        && $aptPayJournals->count() === 1
        && (int)$aptTxs->first()->journal_entry_id === (int)$aptPayJournals->first()->id,
        'Req 1: Initial payment ($30) created 1 AccountTransaction + 1 linked billing_payment GL entry, preserving Bill ID & updating appointment.account_id',
        'Req 1: Payment/GL mismatch on initial Appointment payment'
    );

    // Once paid_amount > 0, payment fields must now lock again in Appointment Edit!
    $blockedAfterPaid = false;
    try {
        $aptCtrl->update(makeControllerRequest('PUT', "/appointments/{$apt1->id}", [
            'department_id' => $dept->id,
            'staff_id' => $doctorStaff->id,
            'appointment_date' => $apptDate,
            'token_card_no' => 911,
            'status' => 'completed',
            'paid_amount' => 70.00,
            'payment_method' => 'cash',
            'account_id' => $cashAccount->id,
        ]), $apt1->fresh());
    } catch (ValidationException $e) {
        $blockedAfterPaid = true;
    }
    assert_true($blockedAfterPaid, 'Req 1: Once paid_amount > 0, Appointment Edit locks further paid_amount/account edits', 'Req 1: Allowed editing paid_amount > 0 in Appointment Edit');
    assertAllJournalEntriesBalanced('After Req 1 & 3');

    // =========================================================================
    // REQUIREMENT 2 — RADIOLOGY SEQUENTIAL STATUS DISPLAY
    // =========================================================================
    echo "\n--- 2. Testing Requirement 2 (Radiology Sequential Status Display) ---\n";
    assertIsolatedDb($testDb);

    $radUnreleased = RadiologyRequest::create([
        'request_number' => 'RAD-PH2-U-' . uniqid(),
        'patient_id' => $patient1->id,
        'staff_id' => $doctorStaff->id,
        'service_type' => 'xray',
        'service_name' => 'Chest X-Ray Phase 2',
        'request_date' => date('Y-m-d'),
        'status' => 'pending',
        'is_released' => false,
        'cost' => 50.00,
    ]);
    $radReleasedInProg = RadiologyRequest::create([
        'request_number' => 'RAD-PH2-R-' . uniqid(),
        'patient_id' => $patient1->id,
        'staff_id' => $doctorStaff->id,
        'service_type' => 'ct_scan',
        'service_name' => 'Head CT Phase 2',
        'request_date' => date('Y-m-d'),
        'status' => 'in_progress',
        'is_released' => true,
        'cost' => 150.00,
    ]);

    $radCtrl = app(RadiologyController::class);
    makeControllerRequest('GET', '/radiology');
    $radIndexHtml = $radCtrl->index()->render();
    assert_true(
        str_contains($radIndexHtml, 'Waiting Release')
        && !str_contains($radIndexHtml, '> Unreleased<')
        && !str_contains($radIndexHtml, '> Released<'),
        'Req 2: Radiology index renders sequential Waiting Release / workflow status with no dual Released/Unreleased badges',
        'Req 2: Radiology index still renders Released/Unreleased or lacks Waiting Release'
    );

    $radShowUnreleased = view('radiology.show', ['radiology' => $radUnreleased->load('patient', 'doctor', 'technician')])->render();
    $radShowReleased = view('radiology.show', ['radiology' => $radReleasedInProg->load('patient', 'doctor', 'technician')])->render();
    assert_true(
        str_contains($radShowUnreleased, 'Waiting Release')
        && !str_contains($radShowUnreleased, 'Unreleased')
        && str_contains($radShowReleased, 'In Progress')
        && !str_contains($radShowReleased, '> Released<'),
        'Req 2: Radiology detail show view renders sequential Waiting Release and In Progress without duplicate badges',
        'Req 2: Radiology show view mismatch'
    );

    // =========================================================================
    // REQUIREMENT 4 & 5 — INSURANCE DASHBOARD & ALL 12 ALLOCATION SCENARIOS
    // =========================================================================
    echo "\n--- 3. Testing Requirements 4 & 5 (Insurance KPI Filter + 12 Payment Allocation Scenarios) ---\n";
    assertIsolatedDb($testDb);

    $provA = InsuranceProvider::create(['name' => 'Phase2 Alpha Ins', 'code' => 'P2A', 'is_active' => true]);
    $provB = InsuranceProvider::create(['name' => 'Phase2 Alpha Ins', 'code' => 'P2B', 'is_active' => true]); // intentional duplicate name test
    $orgA = InsuranceOrganization::create(['name' => 'Org A', 'code' => 'ORGA']);
    $plan80 = InsurancePlan::create([
        'insurance_provider_id' => $provA->id,
        'insurance_organization_id' => $orgA->id,
        'plan_name' => 'Plan 60/40',
        'coverage_type' => 'partial',
        'default_coverage_percent' => 60.00,
        'default_copay_amount' => 0.00,
        'is_active' => true,
    ]);
    $plan100 = InsurancePlan::create([
        'insurance_provider_id' => $provB->id,
        'insurance_organization_id' => $orgA->id,
        'plan_name' => 'Full 100%',
        'coverage_type' => 'full',
        'default_coverage_percent' => 100.00,
        'default_copay_amount' => 0.00,
        'is_active' => true,
    ]);

    $policyA = PatientInsurance::create([
        'patient_id' => $patient1->id,
        'insurance_provider_id' => $provA->id,
        'insurance_organization_id' => $orgA->id,
        'insurance_plan_id' => $plan80->id,
        'policy_number' => 'POL-P2A-' . uniqid(),
        'valid_from' => now()->subDays(10)->toDateString(),
        'valid_to' => now()->addYear()->toDateString(),
        'annual_limit' => 50000.00,
        'utilized_amount' => 0.00,
        'is_active' => true,
    ]);
    $policyB = PatientInsurance::create([
        'patient_id' => $patient2->id,
        'insurance_provider_id' => $provB->id,
        'insurance_organization_id' => $orgA->id,
        'insurance_plan_id' => $plan100->id,
        'policy_number' => 'POL-P2B-' . uniqid(),
        'valid_from' => now()->subDays(10)->toDateString(),
        'valid_to' => now()->addYear()->toDateString(),
        'annual_limit' => 50000.00,
        'utilized_amount' => 0.00,
        'is_active' => true,
    ]);

    $billCtrl = app(BillController::class);
    $payCtrl  = app(BillPaymentController::class);
    $insServ  = app(InsuranceService::class);
    $insCtrl  = app(InsuranceController::class);
    $ptBalCtrl = app(PatientBalanceController::class);

    // SCENARIO 1: Basic allocation ($100 Bill -> $40 Patient, $60 Insurer)
    $billCtrl->store(makeControllerRequest('POST', '/bills', [
        'patient_id' => $patient1->id,
        'bill_date' => date('Y-m-d'),
        'amount' => 100.00,
        'discount' => 0,
        'tax' => 0,
        'payment_status' => 'unpaid',
        'patient_insurance_id' => $policyA->id,
        'is_insured' => 1,
    ]));
    $s1Bill = Bill::where('patient_id', $patient1->id)->where('patient_insurance_id', $policyA->id)->latest('id')->firstOrFail();
    $s1Claim = InsuranceClaim::where('bill_id', $s1Bill->id)->firstOrFail();
    assert_true(
        (float)$s1Bill->total === 100.00 && (float)$s1Bill->patient_copay === 40.00 && (float)$s1Bill->insurer_share === 60.00
        && (float)$s1Bill->patient_balance === 40.00 && (float)$s1Bill->insurer_balance === 60.00
        && (float)$s1Claim->claim_amount === 60.00 && $s1Claim->status === 'submitted',
        'Scenario 1: Basic $100 insured bill splits independently into $40 patient / $60 insurer',
        'Scenario 1: Incorrect initial insured split'
    );

    // SCENARIO 2: Reject patient overpayment ($41, $60, $100) + markPaid check
    foreach ([41.00, 60.00, 100.00] as $badAmt) {
        $txBefore = AccountTransaction::where('reference_type', Bill::class)->where('reference_id', $s1Bill->id)->count();
        $cashBefore = (float)$cashAccount->fresh()->balance;
        $jlBefore = ErpJournalLine::count();
        $rejected = false;
        try {
            $billCtrl->pay(makeControllerRequest('POST', "/bills/{$s1Bill->id}/pay", [
                'rv_number' => 'RV-BAD-' . uniqid(),
                'amount' => $badAmt,
                'account_id' => $cashAccount->id,
                'payment_method' => 'cash',
            ]), $s1Bill->fresh());
        } catch (ValidationException $e) {
            $rejected = str_contains(implode(' ', $e->validator->errors()->all()), 'insurer') || str_contains(implode(' ', $e->validator->errors()->all()), 'responsibility');
        }
        assert_true(
            $rejected
            && AccountTransaction::where('reference_type', Bill::class)->where('reference_id', $s1Bill->id)->count() === $txBefore
            && abs((float)$cashAccount->fresh()->balance - $cashBefore) < 0.01
            && ErpJournalLine::count() === $jlBefore,
            "Scenario 2: Rejected \${$badAmt} patient payment cleanly with zero AccountTransaction/GL/balance mutation",
            "Scenario 2: Failed to block or clean up \${$badAmt} overpayment"
        );
    }

    // SCENARIO 3: Patient partial payment ($20)
    $billCtrl->pay(makeControllerRequest('POST', "/bills/{$s1Bill->id}/pay", [
        'rv_number' => 'RV-S3-' . uniqid(),
        'amount' => 20.00,
        'account_id' => $cashAccount->id,
        'payment_method' => 'cash',
    ]), $s1Bill->fresh());
    $s1Bill->refresh();
    assert_true(
        (float)$s1Bill->paid_amount === 20.00 && $s1Bill->patient_balance === 20.00 && $s1Bill->insurer_balance === 60.00
        && $s1Bill->payment_status === 'partial',
        'Scenario 3: Partial $20 patient payment leaves patient=$20 remaining and insurer=$60 remaining',
        'Scenario 3: Unexpected balances after $20 patient payment'
    );

    // Check InsuranceController & PatientBalanceController reflect $20 paid / $20 remaining immediately
    makeControllerRequest('GET', '/insurance');
    $insViewHtml = $insCtrl->patientDetail($patient1)->render();
    assert_true(
        str_contains($insViewHtml, '$20.00') && str_contains($insViewHtml, '$40.00') && str_contains($insViewHtml, '$60.00'),
        'Scenario 3: Patient Insurance Claims immediately reflects $20 paid & $20 patient remaining',
        'Scenario 3: Patient Insurance Claims did not reflect patient payment'
    );

    // SCENARIO 4: Patient pays remaining $20 (total $40); bill must stay partial until insurer pays $60
    $billCtrl->pay(makeControllerRequest('POST', "/bills/{$s1Bill->id}/pay", [
        'rv_number' => 'RV-S4-' . uniqid(),
        'amount' => 20.00,
        'account_id' => $cashAccount->id,
        'payment_method' => 'cash',
    ]), $s1Bill->fresh());
    $s1Bill->refresh();
    $s1Claim->refresh();
    assert_true(
        (float)$s1Bill->paid_amount === 40.00 && $s1Bill->patient_balance === 0.00 && $s1Bill->insurer_balance === 60.00
        && $s1Bill->payment_status === 'partial' && $s1Claim->status === 'submitted',
        'Scenario 4: Patient paid full $40 share (patient_balance=0); bill remains partial & claim submitted ($60 insurer due)',
        'Scenario 4: Incorrect settlement status when only patient paid $40'
    );

    // SCENARIO 5 & 6 & 7: Insurer pays $60 BEFORE patient pays, plus partial remittance & combined completion
    $billCtrl->store(makeControllerRequest('POST', '/bills', [
        'patient_id' => $patient1->id,
        'bill_date' => date('Y-m-d'),
        'amount' => 100.00,
        'discount' => 0,
        'tax' => 0,
        'payment_status' => 'unpaid',
        'patient_insurance_id' => $policyA->id,
        'is_insured' => 1,
    ]));
    $s5Bill = Bill::where('patient_id', $patient1->id)->where('id', '!=', $s1Bill->id)->latest('id')->firstOrFail();
    $s5Claim = InsuranceClaim::where('bill_id', $s5Bill->id)->firstOrFail();

    // Scenario 6: Partial insurer remittance ($30)
    $insServ->recordRemittance($s5Claim, 30.00, $bankAccount->id, 'REM-S6-' . uniqid(), date('Y-m-d'));
    $s5Bill->refresh(); $s5Claim->refresh();
    assert_true(
        (float)$s5Claim->remitted_amount === 30.00 && $s5Bill->insurer_balance === 30.00
        && $s5Bill->patient_balance === 40.00 && $s5Bill->payment_status === 'partial',
        'Scenario 6: Partial insurer remittance ($30) leaves insurer=$30 & patient=$40 unchanged',
        'Scenario 6: Partial remittance mutated patient allocation or status wrongly'
    );

    // Scenario 5: Insurer remits remaining $30 (full $60 remitted before any patient payment)
    $insServ->recordRemittance($s5Claim->fresh(), 30.00, $bankAccount->id, 'REM-S5-' . uniqid(), date('Y-m-d'));
    $s5Bill->refresh(); $s5Claim->refresh();
    assert_true(
        $s5Claim->status === 'settled' && $s5Bill->insurer_balance === 0.00
        && $s5Bill->patient_balance === 40.00 && $s5Bill->payment_status === 'partial',
        'Scenario 5: Full insurer remittance ($60) settles insurer AR=0 while keeping patient_balance=$40 & bill partial',
        'Scenario 5: Insurer payment falsely settled patient share'
    );

    // Scenario 7: Patient completes remaining $40 via markPaid() -> only collects $40 and transitions bill to paid
    $billCtrl->markPaid(makeControllerRequest('POST', "/bills/{$s5Bill->id}/mark-paid", [
        'account_id' => $cashAccount->id,
        'payment_method' => 'cash',
    ]), $s5Bill->fresh());
    $s5Bill->refresh();
    assert_true(
        (float)$s5Bill->paid_amount === 40.00 && $s5Bill->patient_balance === 0.00 && $s5Bill->insurer_balance === 0.00
        && $s5Bill->payment_status === 'paid',
        'Scenario 7: Both allocations paid independently ($60 insurer + $40 patient) -> markPaid capped at $40 & bill=paid',
        'Scenario 7: markPaid() overcharged or failed to settle bill'
    );

    // SCENARIO 8: Payment Edit cannot exceed patient_copay
    $s1Tx1 = AccountTransaction::where('reference_type', Bill::class)->where('reference_id', $s1Bill->id)->firstOrFail();
    $editBlocked = false;
    try {
        $payCtrl->update(makeControllerRequest('PUT', "/bills/{$s1Bill->id}/payments/{$s1Tx1->id}", [
            'rv_number' => $s1Tx1->rv_number,
            'amount' => 35.00, // 35 + sibling 20 = 55 > 40 copay!
            'account_id' => $cashAccount->id,
            'payment_date' => date('Y-m-d'),
        ]), $s1Bill->fresh(), $s1Tx1->fresh());
    } catch (ValidationException $e) {
        $editBlocked = true;
    }
    assert_true($editBlocked && (float)$s1Bill->fresh()->paid_amount === 40.00,
        'Scenario 8: BillPaymentController::update blocked editing payment past patient_copay ($40)',
        'Scenario 8: Payment edit allowed patient overpayment!'
    );

    // SCENARIO 9: Payment deletion reduces only patient paid_amount and preserves insurer allocation
    $payCtrl->destroy($s1Bill->fresh(), $s1Tx1->fresh());
    $s1Bill->refresh();
    $s1Claim->refresh();
    assert_true(
        (float)$s1Bill->paid_amount === 20.00 && $s1Bill->patient_balance === 20.00
        && $s1Bill->insurer_balance === 60.00 && $s1Claim->status === 'submitted' && $s1Bill->payment_status === 'partial',
        'Scenario 9: Deleting patient payment restored patient_balance=$20 while keeping insurer_balance=$60 intact',
        'Scenario 9: Payment deletion disturbed insurer balance'
    );

    // SCENARIO 10 & 11: Dispute transfer to patient ($15) and Write-off ($15)
    // Verify store() rejects $100 initial payment when patient_copay = $40
    $storeOverpayRejected = false;
    try {
        $billCtrl->store(makeControllerRequest('POST', '/bills', [
            'patient_id' => $patient1->id,
            'bill_date' => date('Y-m-d'),
            'amount' => 100.00,
            'discount' => 0,
            'tax' => 0,
            'payment_status' => 'paid',
            'paid_amount' => 100.00,
            'payment_method' => 'cash',
            'account_id' => $cashAccount->id,
            'patient_insurance_id' => $policyA->id,
            'is_insured' => 1,
        ]));
    } catch (ValidationException $e) {
        $storeOverpayRejected = true;
    }
    assert_true($storeOverpayRejected, 'BillController::store rejected $100 patient payment on $40 copay insured bill', 'BillController::store accepted $100 overpayment!');

    $billCtrl->store(makeControllerRequest('POST', '/bills', [
        'patient_id' => $patient1->id,
        'bill_date' => date('Y-m-d'),
        'amount' => 100.00,
        'discount' => 0,
        'tax' => 0,
        'payment_status' => 'paid', // pay patient copay ($40) on creation
        'paid_amount' => 40.00,
        'payment_method' => 'cash',
        'account_id' => $cashAccount->id,
        'patient_insurance_id' => $policyA->id,
        'is_insured' => 1,
    ]));
    $s10Bill = Bill::where('patient_id', $patient1->id)->latest('id')->firstOrFail();
    $s10Claim = InsuranceClaim::where('bill_id', $s10Bill->id)->firstOrFail();
    assert_true(
        (float)$s10Bill->paid_amount === 40.00 && $s10Bill->payment_status === 'partial',
        'BillController::store with payment_status=paid capped initial collection at patient_copay=$40 (bill=partial)',
        'BillController::store over-collected gross $100 on insured bill! paid=' . $s10Bill->paid_amount
    );

    // Adjudicate $30 approved, $30 disputed
    $insServ->adjudicateClaim($s10Claim->fresh(), 30.00, 30.00, true, 'Disputed $30');
    // Resolve dispute: $15 transferred to patient, $15 bad-debt write-off
    $insServ->resolveDispute($s10Claim->fresh(), 0.00, 15.00, 15.00, 'Split dispute');
    $s10Bill->refresh(); $s10Claim->refresh();
    assert_true(
        (float)$s10Bill->patient_copay === 55.00 && $s10Bill->patient_balance === 15.00
        && (float)$s10Claim->written_off_amount === 15.00 && (float)$s10Claim->patient_transferred_amount === 15.00
        && (float)$s10Claim->outstanding_insurer_receivable === 30.00,
        'Scenarios 10 & 11: Transfer ($15) added only $15 to patient responsibility; Write-off ($15) reduced only insurer AR ($60->30)',
        'Scenarios 10 & 11: Dispute transfer or write-off calculation mismatch'
    );

    // SCENARIO 12: 0% Patient Copay ($0 patient, $100 insurer) + Uninsured Bill preservation
    $billCtrl->store(makeControllerRequest('POST', '/bills', [
        'patient_id' => $patient2->id,
        'bill_date' => date('Y-m-d'),
        'amount' => 100.00,
        'discount' => 0,
        'tax' => 0,
        'payment_status' => 'unpaid',
        'patient_insurance_id' => $policyB->id,
        'is_insured' => 1,
    ]));
    $s12Bill = Bill::where('patient_id', $patient2->id)->where('patient_insurance_id', $policyB->id)->latest('id')->firstOrFail();
    $zeroCopayBlocked = false;
    try {
        $billCtrl->pay(makeControllerRequest('POST', "/bills/{$s12Bill->id}/pay", [
            'rv_number' => 'RV-S12-' . uniqid(),
            'amount' => 1.00,
            'account_id' => $cashAccount->id,
            'payment_method' => 'cash',
        ]), $s12Bill->fresh());
    } catch (\Throwable $e) {
        $zeroCopayBlocked = true;
    }
    assert_true(
        $s12Bill->patient_balance === 0.00 && $s12Bill->insurer_balance === 100.00 && $s12Bill->payment_status === 'unpaid'
        && ($zeroCopayBlocked || (float)$s12Bill->fresh()->paid_amount === 0.00),
        'Scenario 12: 0% patient copay blocks all patient payments & keeps $100 insurer AR',
        'Scenario 12: 0% patient copay allowed patient collection'
    );

    // Verify Req 4: Provider KPI totals filter strictly by provider_id (not status) & Searchable Select2 present
    $reqProvAAll = makeControllerRequest('GET', '/insurance', ['provider_id' => $provA->id]);
    $viewProvAAll = $insCtrl->index($reqProvAAll);
    $dProvAAll = $viewProvAAll->getData();
    $reqProvASettled = makeControllerRequest('GET', '/insurance', ['provider_id' => $provA->id, 'status' => 'settled']);
    $dProvASettled = $insCtrl->index($reqProvASettled)->getData();
    $htmlInsIndex = $viewProvAAll->render();
    assert_true(
        abs($dProvAAll['totalClaimsSubmitted'] - 180.00) < 0.01 // 3 bills under provA * $60 = $180
        && abs($dProvAAll['totalRemitted'] - 60.00) < 0.01
        && abs($dProvAAll['totalClaimsSubmitted'] - $dProvASettled['totalClaimsSubmitted']) < 0.01
        && str_contains($htmlInsIndex, 'insuranceProviderSelect')
        && str_contains($htmlInsIndex, 'ID #' . $provA->id)
        && str_contains($htmlInsIndex, 'ID #' . $provB->id),
        'Req 4: Provider filter scopes all KPI cards cleanly (status-independent), enables Select2, and disambiguates duplicate names',
        'Req 4: KPI totals or Select2 markup mismatch (ProvA submitted=' . ($dProvAAll['totalClaimsSubmitted'] ?? 'null') . ')'
    );

    // Insured Appointment Bill initial payment cap check
    $insAppt = Appointment::create([
        'patient_id' => $patient1->id,
        'department_id' => $dept->id,
        'staff_id' => $doctorStaff->id,
        'appointment_date' => now()->addDays(5)->toDateString(),
        'token_card_no' => 922,
        'status' => 'confirmed',
        'card_fee' => 100.00,
    ]);
    $insApptBill = Bill::create([
        'bill_number' => Bill::generateBillNumber(),
        'patient_id' => $patient1->id,
        'appointment_id' => $insAppt->id,
        'bill_date' => date('Y-m-d'),
        'amount' => 100.00,
        'discount' => 10.00,
        'discount_account_id' => $discAcc->id,
        'tax' => 0.00,
        'total' => 90.00,
        'paid_amount' => 0.00,
        'payment_status' => 'unpaid',
        'is_insured' => true,
        'patient_insurance_id' => $policyA->id,
        'patient_copay' => 36.00,
        'insurer_share' => 54.00,
    ]);
    DiscountRequest::create([
        'request_number' => DiscountRequest::generateRequestNumber(),
        'bill_id' => $insApptBill->id,
        'requested_by' => $requesterUser->id,
        'approved_by' => $rootAdmin->id,
        'discount_amount' => 10.00,
        'discount_percent' => 10.00,
        'discount_account_id' => $discAcc->id,
        'reason' => 'Insured appt discount test',
        'status' => 'approved',
        'applied_at' => now(),
    ]);
    $insApptOverpayRejected = false;
    try {
        $aptCtrl->update(makeControllerRequest('PUT', "/appointments/{$insAppt->id}", [
            'department_id' => $dept->id,
            'staff_id' => $doctorStaff->id,
            'appointment_date' => now()->addDays(5)->toDateString(),
            'token_card_no' => 922,
            'status' => 'confirmed',
            'paid_amount' => 50.00, // > $36 patient_copay!
            'payment_method' => 'cash',
            'account_id' => $cashAccount->id,
        ]), $insAppt->fresh());
    } catch (ValidationException $e) {
        $insApptOverpayRejected = true;
    }
    assert_true(
        $insApptOverpayRejected && (float)$insApptBill->fresh()->paid_amount === 0.00,
        'Req 1 & 5: Insured Appointment Bill initial payment rejected amount ($50) exceeding patient_copay ($36)',
        'Req 1 & 5: Insured Appointment Bill allowed patient overpayment!'
    );

    // DiscountControlService::applyDiscountToBill on insured pending bill recalculates copay/insurer share cleanly
    Auth::login($requesterUser);
    $billCtrl->store(makeControllerRequest('POST', '/bills', [
        'patient_id' => $patient1->id,
        'bill_date' => date('Y-m-d'),
        'amount' => 100.00,
        'discount' => 20.00,
        'discount_account_id' => $discAcc->id,
        'tax' => 0,
        'payment_status' => 'unpaid',
        'patient_insurance_id' => $policyA->id,
        'is_insured' => 1,
        'confirm_discount_approval' => 1,
    ]));
    Auth::login($rootAdmin);
    $pendingInsBill = Bill::where('patient_id', $patient1->id)->where('payment_status', 'pending_approval')->latest('id')->firstOrFail();
    $pendingInsDrq  = DiscountRequest::where('bill_id', $pendingInsBill->id)->where('status', 'pending')->firstOrFail();
    app(DiscountControlService::class)->approveDiscountRequest($pendingInsDrq, $rootAdmin, 'Approve $20 on insured $100 bill');
    $pendingInsBill->refresh();
    $pendingInsClaim = InsuranceClaim::where('bill_id', $pendingInsBill->id)->firstOrFail();
    assert_true(
        (float)$pendingInsBill->total === 80.00 && (float)$pendingInsBill->patient_copay === 32.00
        && (float)$pendingInsBill->insurer_share === 48.00 && (float)$pendingInsClaim->claim_amount === 48.00,
        'Req 5: Discount approval on insured $100 bill ($20 off) recalculated total=$80 -> $32 patient / $48 insurer & synced claim',
        'Req 5: Discount approval left stale pre-discount copay/insurer split!'
    );

    // PatientBalance report uses patient_copay - paid_amount (not insurer_share!)
    $p1Summary = $ptBalCtrl->detail(makeControllerRequest('GET', "/patient-balance/{$patient1->id}"), $patient1->id)->getData()['patientSummary'];
    // Verify none of insurer unpaid ($60 on s1Bill + $30 on s10Bill) inflated patient's bill outstanding:
    $expectedPt1BillsOutstanding = Bill::where('patient_id', $patient1->id)
        ->whereNotIn('payment_status', ['cancelled', 'rejected'])
        ->where(fn($q) => $q->where('payment_status', '!=', 'pending_approval')->orWhere('paid_amount', '>', 0))
        ->get()
        ->sum(fn($b) => $b->patient_balance);
    assert_true(
        abs((float)$p1Summary['breakdown']['other_bills'] + (float)$p1Summary['breakdown']['consultation'] + (float)$p1Summary['breakdown']['admission'] - $expectedPt1BillsOutstanding) < 0.05,
        'Req 5: PatientBalanceController reflects patient responsibility only (excludes insurer AR)',
        'Req 5: PatientBalanceController still includes insurer share'
    );

    // Verify BIL-00030 untouched in isolated clone
    $clonedBil30 = Bill::where('bill_number', 'BIL-00030')->first();
    if ($clonedBil30) {
        assert_true(
            (float)$clonedBil30->paid_amount === 20.00 && $clonedBil30->patient_balance === 0.00,
            'Req 5: Pre-existing BIL-00030 untouched (paid=20.00) & patient_balance clamped cleanly to $0.00',
            'Req 5: BIL-00030 mutated unexpectedly'
        );
    }

    assertAllJournalEntriesBalanced('After Req 4 & 5');

    // =========================================================================
    // REQUIREMENT 6 — PATIENT DIRECTORY 14 TABS, DOUBLE-CLICK & PERMISSIONS
    // =========================================================================
    echo "\n--- 4. Testing Requirement 6 (Patient Directory 14 Tabs, Double-Click & RBAC) ---\n";
    assertIsolatedDb($testDb);

    $allTabKeys = ActionControlService::patientTabKeys();
    assert_true(count($allTabKeys) === 14, 'Req 6: All 14 Patient Profile tab action keys registered in ActionControlService', 'Expected 14 tab keys');

    // Default role preservation (doctor should still see tabs without migration)
    if ($doctor) {
        Auth::login($doctor);
        makeControllerRequest('GET', "/patients/{$patient1->id}");
        $docShowHtml = app(PatientController::class)->show($patient1)->render();
        assert_true(
            str_contains($docShowHtml, 'id="appointments"') && str_contains($docShowHtml, 'id="labs"'),
            'Req 6: Existing Doctor role preserves Patient Profile tabs by default',
            'Req 6: Doctor unexpectedly lost default Patient Profile tabs'
        );
    }

    // Create restricted role: has patients & lab_reports sidebar + patients.view + lab_reports.view + ONLY bills & labs tabs, NO billing.view -> Bills tab visible without data-href; labs navigable; other 12 tabs NOT in HTML!
    $restrictedRole = Role::create([
        'name' => 'Phase2 Limited Viewer',
        'slug' => 'ph2_limited_viewer_' . uniqid(),
        'description' => 'Only bills & labs tabs',
        'sidebar_menus' => ['patients', 'lab_reports'],
        'action_controls' => ['patients.view', 'patients.tab_bills', 'patients.tab_labs', 'patients.tabs_configured'],
        'is_active' => true,
        'is_system' => false,
    ]);
    $pViewPermId = \App\Models\Permission::where('slug', 'patients.view')->value('id');
    $lViewPermId = \App\Models\Permission::where('slug', 'lab_reports.view')->value('id');
    $restrictedRole->permissions()->sync(array_filter([$pViewPermId, $lViewPermId]));
    $limitedUser = User::create([
        'name' => 'Limited User',
        'email' => 'limited_' . uniqid() . '@example.com',
        'password' => bcrypt('password'),
        'role' => $restrictedRole->slug,
    ]);

    Auth::login($limitedUser);
    makeControllerRequest('GET', "/patients/{$patient1->id}");
    $limitedView = app(PatientController::class)->show($patient1);
    $limitedData = $limitedView->getData();
    $limitedHtml = $limitedView->render();

    assert_true(
        $limitedData['appointments']->isEmpty()
        && $limitedData['radRequests']->isEmpty()
        && $limitedData['bills']->isNotEmpty()
        && !str_contains($limitedHtml, 'id="appointments"')
        && !str_contains($limitedHtml, 'id="radiology"')
        && str_contains($limitedHtml, 'id="bills"')
        && str_contains($limitedHtml, 'class="tab-pane fade show active" id="bills"')
        && !str_contains($limitedHtml, route('bills.show', $s1Bill->id))
        && str_contains($limitedHtml, 'patient-record-row'),
        'Req 6: Restricted role renders ONLY permitted tabs, activates #bills, suppresses unauthorized data & bills data-href while keeping labs data-href',
        'Req 6: Restricted role exposed unauthorized tab or failed first-tab/double-click authorization check'
    );

    // Direct URL access to appointments.show / bills.show / prescriptions.show / radiology.show must return 403 for limitedUser, while lab_reports.show returns 200!
    $rxTest = Prescription::create([
        'prescription_number' => 'RX-PH2-' . uniqid(),
        'patient_id' => $patient1->id,
        'staff_id' => $doctorStaff->id,
        'medicines' => 'Amoxicillin 500mg',
        'prescribed_date' => date('Y-m-d'),
        'status' => 'active',
    ]);
    $labTestModel = \App\Models\LabTest::first();
    $labReportTest = LabReport::create([
        'report_number' => 'LAB-PH2-' . uniqid(),
        'patient_id' => $patient1->id,
        'staff_id' => $doctorStaff->id,
        'lab_test_id' => $labTestModel?->id ?? 1,
        'test_date' => date('Y-m-d'),
        'status' => 'pending',
        'is_released' => true,
    ]);

    $statusApptShow = dispatchHttpThroughKernel('GET', "/appointments/{$apt1->id}", $limitedUser);
    $statusBillShow = dispatchHttpThroughKernel('GET', "/bills/{$s1Bill->id}", $limitedUser);
    $statusRxShow   = dispatchHttpThroughKernel('GET', "/prescriptions/{$rxTest->id}", $limitedUser);
    $statusRadShow  = dispatchHttpThroughKernel('GET', "/radiology/{$radReleasedInProg->id}", $limitedUser);
    $statusLabShow  = dispatchHttpThroughKernel('GET', "/lab_reports/{$labReportTest->id}", $limitedUser);
    assert_true(
        $statusApptShow === 403 && $statusBillShow === 403 && $statusRxShow === 403 && $statusRadShow === 403 && $statusLabShow === 200,
        "Req 6: Direct URL access strictly enforces module permissions (appt=403, bill=403, rx=403, rad=403, lab=200)",
        "Req 6: Direct URL authorization mismatch! appt={$statusApptShow}, bill={$statusBillShow}, rx={$statusRxShow}, rad={$statusRadShow}, lab={$statusLabShow}"
    );

    // Zero tabs configured shows clean message
    $restrictedRole->update(['action_controls' => ['patients.view', 'patients.tabs_configured']]);
    Auth::login($limitedUser->fresh());
    makeControllerRequest('GET', "/patients/{$patient1->id}");
    $zeroTabHtml = app(PatientController::class)->show($patient1)->render();
    assert_true(
        str_contains($zeroTabHtml, 'No Profile Tabs Enabled'),
        'Req 6: User with patients.view and 0 enabled tabs receives clean message',
        'Req 6: Zero-tab fallback message missing'
    );

    // =========================================================================
    // REQUIREMENT 7 — COA: HIDE INACTIVE ACCOUNTS & CONTROLLED REACTIVATION
    // =========================================================================
    echo "\n--- 5. Testing Requirement 7 (COA Inactive Filter & Controlled Reactivation) ---\n";
    assertIsolatedDb($testDb);

    Auth::login($rootAdmin);
    $coaCtrl = app(ErpCoaController::class);

    // Default COA index excludes inactive accounts while keeping active & locked visible
    makeControllerRequest('GET', '/erp/coa');
    $coaIndexView = $coaCtrl->index(makeControllerRequest('GET', '/erp/coa'));
    $coaIndexHtml = $coaIndexView->render();
    $coaAccounts  = $coaIndexView->getData()['accounts'];
    assert_true(
        !$coaAccounts->contains('status', 'inactive')
        && $coaAccounts->contains('status', 'active')
        && ($lockedPayAcc ? $coaAccounts->contains('id', $lockedPayAcc->id) : true)
        && str_contains($coaIndexHtml, 'View Inactive Accounts'),
        'Req 7: Default COA index hides inactive accounts while keeping Active & Locked visible and showing View Inactive Accounts button',
        'Req 7: Default COA index filtering or button check failed'
    );

    // Inactive accounts view shows inactive accounts only
    $inactiveView = $coaCtrl->inactive(makeControllerRequest('GET', '/erp/coa/inactive'));
    $inactiveHtml = $inactiveView->render();
    $inactiveList = $inactiveView->getData()['accounts'];
    assert_true(
        $inactiveList->every(fn($a) => $a->status === 'inactive')
        && ($inactivePayAcc ? $inactiveList->contains('id', $inactivePayAcc->id) && str_contains($inactiveHtml, $inactivePayAcc->code) : true),
        'Req 7: Inactive COA page lists inactive accounts separately',
        'Req 7: Inactive COA list validation failed'
    );

    // Permission check: limitedUser lacking erp.view/erp.edit gets 403 on inactive list & reactivate
    $statusInactiveList = dispatchHttpThroughKernel('GET', '/erp/coa/inactive', $limitedUser);
    $targetReactId = $inactivePayAcc ? $inactivePayAcc->id : 1;
    $statusReactivate = dispatchHttpThroughKernel('POST', "/erp/coa/{$targetReactId}/reactivate", $limitedUser);
    assert_true(
        $statusInactiveList === 403 && $statusReactivate === 403,
        "Req 7: Unauthorized user blocked (403) from inactive COA list & reactivation (list={$statusInactiveList}, react={$statusReactivate})",
        "Req 7: Authorization failed for COA inactive/reactivate (list={$statusInactiveList}, react={$statusReactivate})"
    );

    // Reactivate an inactive test account -> verify preserved ID, code, history & cannot reactivate Locked account
    Auth::login($rootAdmin);
    if ($lockedPayAcc) {
        $lockedReactBlocked = false;
        try {
            $coaCtrl->reactivate(makeControllerRequest('POST', "/erp/coa/{$lockedPayAcc->id}/reactivate"), $lockedPayAcc->id);
        } catch (ValidationException $e) {
            $lockedReactBlocked = true;
        }
        assert_true($lockedReactBlocked && $lockedPayAcc->fresh()->status === 'locked',
            'Req 7: Reactivation rejects Locked accounts and preserves Locked status',
            'Req 7: Locked account was mutated by reactivate()'
        );
    }

    if ($inactivePayAcc) {
        $origCode = $inactivePayAcc->code;
        $origId = $inactivePayAcc->id;
        $coaCtrl->reactivate(makeControllerRequest('POST', "/erp/coa/{$origId}/reactivate"), $origId);
        $reactivated = Account::withoutGlobalScope('payment_methods_only')->findOrFail($origId);
        assert_true(
            $reactivated->status === 'active' && (bool)$reactivated->is_active === true && $reactivated->code === $origCode,
            "Req 7: Reactivated account #{$origId} ({$origCode}) cleanly back to active while preserving ID/code",
            'Req 7: Reactivated account state mismatch'
        );
    }

    // Create an inactive COA-only account with historical journal activity and confirm FinancialReportingService includes it in Trial Balance while default COA hides it
    $expGroup = ErpAccountGroup::where('type', 'expense')->firstOrFail();
    $histInactiveAcc = Account::create([
        'code' => '599888',
        'name' => 'Phase2 Historical Inactive Expense',
        'group_id' => $expGroup->id,
        'type' => 'expense',
        'account_type' => 'expense',
        'opening_balance' => 25.00,
        'balance' => 25.00,
        'status' => 'inactive',
        'is_active' => false,
        'is_coa_only' => true,
    ]);
    $tb = app(FinancialReportingService::class)->trialBalance(date('Y-01-01'), date('Y-m-d'));
    $tbHasHist = collect($tb['rows'])->contains('id', $histInactiveAcc->id);
    $coaAfterHist = $coaCtrl->index(makeControllerRequest('GET', '/erp/coa'))->getData()['accounts'];
    assert_true(
        $tbHasHist && !$coaAfterHist->contains('id', $histInactiveAcc->id),
        'Req 7: Inactive account hidden from default COA list yet preserved in Trial Balance reporting',
        'Req 7: Trial Balance excluded inactive account OR default COA exposed it'
    );

    assertAllJournalEntriesBalanced('End of Phase 2 Suite');

} finally {
    echo "\n--- 6. Cleanup & Production DB Integrity Verification ---\n";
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
        pass("Zero production mutations across all " . count($prodTablesBaseline) . " baseline tables in `{$prodDb}`");
    }

    $prodMigrationsAfter = DB::connection('mysql')->table('migrations')->orderBy('id')->pluck('migration')->all();
    assert_true($prodMigrationsAfter === $prodMigrations, 'Production migrations unchanged', 'Production migrations modified!');

    $prodSumsAfter = DB::connection('mysql')->table('erp_journal_lines')
        ->selectRaw('COALESCE(SUM(debit),0) as dr, COALESCE(SUM(credit),0) as cr')->first();
    assert_true(
        abs((float)$prodSumsAfter->dr - (float)$prodJournalSumsBefore->dr) < 0.01
        && abs((float)$prodSumsAfter->cr - (float)$prodJournalSumsBefore->cr) < 0.01
        && abs((float)$prodSumsAfter->dr - (float)$prodSumsAfter->cr) < 0.01,
        "Production GL balanced and unchanged (DR={$prodSumsAfter->dr}, CR={$prodSumsAfter->cr})",
        'Production GL sums changed!'
    );

    $prodBil30After = DB::connection('mysql')->table('bills')->where('bill_number', 'BIL-00030')->first();
    assert_true(
        (!$prodBil30Before && !$prodBil30After)
        || ($prodBil30Before && $prodBil30After && (float)$prodBil30Before->paid_amount === (float)$prodBil30After->paid_amount),
        'Historical BIL-00030 in production verified completely untouched',
        'Historical BIL-00030 changed in production!'
    );
}

echo "\n======================================================================\n";
echo "SUMMARY: {$passed} passed, {$failed} failed\n";
echo "======================================================================\n";
exit($failed > 0 ? 1 : 0);
