<?php
/**
 * HMS — Four Targeted Regression Corrections Verification Suite
 *
 * Non-destructive verification (all DB operations rolled back via transaction):
 * - Issue 1: DiscountControlController::correctApprovedDiscount() & BillController synchronous JSON protection
 * - Issue 2: DiscountRequest display_number formatting & Request # column rendering
 * - Issue 3: DiscountRequest::discountAccount() resolving COA-only accounts without global scope
 * - Issue 4: User::isRadiologyTechnician() & RadiologyController/Blade without hasRole()
 */

require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use App\Models\User;
use App\Models\Patient;
use App\Models\Bill;
use App\Models\PharmacySale;
use App\Models\Account;
use App\Models\DiscountRequest;
use App\Models\RadiologyRequest;
use App\Models\ErpJournalEntry;
use App\Http\Controllers\DiscountControlController;
use App\Http\Controllers\BillController;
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

function assert_true(bool $cond, string $passMsg, string $failMsg, string $detail = ''): void
{
    $cond ? pass($passMsg) : fail($failMsg, $detail);
}

echo "\n======================================================================\n";
echo "HMS FOUR REGRESSION CORRECTIONS — FOCUSED VERIFICATION\n";
echo "======================================================================\n\n";

DB::beginTransaction();

try {
    $rootUser   = User::where('role', 'root_admin')->first() ?? User::first();
    $superUser  = User::where('role', 'super_admin')->first() ?? $rootUser;
    $adminUser  = User::where('role', 'admin')->first() ?? $superUser;
    $doctorUser = User::where('role', 'doctor')->first();
    $recepUser  = User::where('role', 'receptionist')->first();
    $radTech    = User::where('role', 'radiology_technician')->first();
    $patient    = Patient::first();

    $coaAccounts = Account::withoutGlobalScope('payment_methods_only')
        ->where('is_coa_only', true)
        ->whereIn('type', ['expense', 'revenue'])
        ->orderBy('id')
        ->get();

    // ── ISSUE 3 & ISSUE 2: Relationship Scope + Display Number ───────────────
    echo "--- Issue 2 & Issue 3: DiscountRequest Account Scope & Display Number ---\n";
    if ($coaAccounts->count() >= 2 && $patient) {
        $acc1 = $coaAccounts[0];
        $acc2 = $coaAccounts[1];

        $existingDrq = DiscountRequest::with('discountAccount')->where('request_number', 'DRQ-20261130-0001')->first();
        if ($existingDrq) {
            assert_true(
                $existingDrq->display_number === '0001' && $existingDrq->discountAccount !== null,
                "Issue 2 & 3 (Existing Record DRQ-20261130-0001): display_number='0001' and account resolved ({$existingDrq->discountAccount->code} - {$existingDrq->discountAccount->name})",
                "Issue 2 & 3 (Existing Record): failed to format or resolve account"
            );
        }

        $drq = DiscountRequest::create([
            'request_number'      => 'DRQ-20991231-0001',
            'bill_id'             => null,
            'pharmacy_sale_id'    => null,
            'requested_by'        => $recepUser ? $recepUser->id : $rootUser->id,
            'approved_by'         => $superUser->id,
            'discount_amount'     => 25.00,
            'discount_percent'    => 10.00,
            'discount_account_id' => $acc1->id,
            'reason'              => 'Test request for verification',
            'approval_reason'     => 'Approved for verification',
            'status'              => 'approved',
            'applied_at'          => now(),
        ]);

        // Issue 2 checks
        assert_true(
            $drq->display_number === '0001',
            "Issue 2.1: display_number strips date prefix (DRQ-20991231-0001 -> {$drq->display_number})",
            "Issue 2.1: display_number incorrect: {$drq->display_number}"
        );
        assert_true(
            $drq->request_number === 'DRQ-20991231-0001',
            "Issue 2.2: Stored request_number preserved intact in database ({$drq->request_number})",
            "Issue 2.2: Stored request_number altered"
        );

        // Issue 3 checks (eager load with relation)
        $loadedDrq = DiscountRequest::with('discountAccount')->find($drq->id);
        assert_true(
            $loadedDrq->discountAccount !== null && (int)$loadedDrq->discountAccount->id === (int)$acc1->id,
            "Issue 3.1: Eager-loaded discountAccount() resolves COA-only account ({$acc1->code} - {$acc1->name})",
            "Issue 3.1: discountAccount() returned null for COA-only account ID {$acc1->id}"
        );

        // Null account check
        $drqNull = DiscountRequest::create([
            'request_number'      => 'DRQ-20261129-0002',
            'requested_by'        => $recepUser ? $recepUser->id : $rootUser->id,
            'discount_amount'     => 10.00,
            'discount_percent'    => 5.00,
            'discount_account_id' => null,
            'reason'              => 'Null account test',
            'status'              => 'pending',
        ]);
        $loadedNull = DiscountRequest::with('discountAccount')->find($drqNull->id);
        assert_true(
            $loadedNull->discountAccount === null,
            "Issue 3.2: Null discount_account_id still resolves null (shows Unavailable, no hardcoded 508000 fallback)",
            "Issue 3.2: Null discount_account_id unexpectedly resolved an account"
        );

        // Blade render check for Issue 2 & Issue 3
        Auth::login($superUser);
        $dcCtrl = app(DiscountControlController::class);
        $indexView = $dcCtrl->index(Request::create('/discounts/requests', 'GET'));
        $renderedHtml = $indexView->render();

        assert_true(
            str_contains($renderedHtml, $acc1->code . ' - ' . $acc1->name),
            "Issue 3.3: Approvals view renders actual COA expense account ({$acc1->code} - {$acc1->name})",
            "Issue 3.3: Approvals view did not render {$acc1->code} - {$acc1->name}"
        );
        assert_true(
            str_contains($renderedHtml, 'title="DRQ-20991231-0001">0001</td>'),
            "Issue 2.3: Approvals table renders '0001' cleanly in Request # cell instead of DRQ-YYYYMMDD-NNNN",
            "Issue 2.3: Approvals table still renders full date+number in Request # cell"
        );
        assert_true(
            str_contains($renderedHtml, 'correct-discount-form'),
            "Issue 1.1: Correction modal includes AJAX class 'correct-discount-form'",
            "Issue 1.1: Correction modal missing 'correct-discount-form' class"
        );

        // ── ISSUE 1: DiscountControlController::correctApprovedDiscount() ────
        echo "\n--- Issue 1: Approved Discount Correction & BillController JSON Protection ---\n";

        // 1.2 Unauthorized user (doctor/receptionist without discount.manage_limits) gets 403 JSON on AJAX
        $unauthUser = $doctorUser ?? $recepUser;
        if ($unauthUser && !$unauthUser->hasPermission('discount.manage_limits')) {
            Auth::login($unauthUser);
            $req403 = Request::create("/discounts/requests/{$drq->id}/correct", 'POST', [
                'discount_account_id' => $acc2->id,
                'correction_reason'   => 'Unauthorized attempt',
            ], [], [], ['HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest', 'HTTP_ACCEPT' => 'application/json']);
            $resp403 = $dcCtrl->correctApprovedDiscount($req403, $drq);
            assert_true(
                $resp403->getStatusCode() === 403 && ($resp403->getData(true)['hms_authorization_error'] ?? false) === true,
                "Issue 1.2: Unauthorized AJAX call returns 403 structured JSON (for SweetAlert popup)",
                "Issue 1.2: Unauthorized AJAX call returned status " . $resp403->getStatusCode()
            );
        }

        // 1.3 Non-approved discount cannot be corrected
        Auth::login($superUser);
        $reqPendingAjax = Request::create("/discounts/requests/{$drqNull->id}/correct", 'POST', [
            'discount_account_id' => $acc2->id,
            'correction_reason'   => 'Attempt on pending request',
        ], [], [], ['HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest', 'HTTP_ACCEPT' => 'application/json']);
        $respPending = $dcCtrl->correctApprovedDiscount($reqPendingAjax, $drqNull);
        assert_true(
            $respPending->getStatusCode() === 422,
            "Issue 1.3: Non-approved discount correction rejected with 422 JSON on AJAX",
            "Issue 1.3: Non-approved discount returned status " . $respPending->getStatusCode()
        );

        // 1.4 Tampering with immutable fields (discount_amount, status) is explicitly rejected (AJAX 422 & HTML ValidationException)
        $reqTamperAjax = Request::create("/discounts/requests/{$drq->id}/correct", 'POST', [
            'discount_account_id' => $acc2->id,
            'correction_reason'   => 'Trying to alter discount amount',
            'discount_amount'     => 999.00,
            'status'              => 'rejected',
        ], [], [], ['HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest', 'HTTP_ACCEPT' => 'application/json']);
        $respTamper = $dcCtrl->correctApprovedDiscount($reqTamperAjax, $drq);
        $tamperJson = $respTamper->getData(true);
        $drq->refresh();
        assert_true(
            $respTamper->getStatusCode() === 422 && str_contains($tamperJson['message'] ?? '', 'discount_amount') && (float)$drq->discount_amount === 25.00,
            "Issue 1.4a: AJAX tampering with immutable fields rejected (422 JSON) and discount_amount untouched (\$25.00)",
            "Issue 1.4a: Tampering was not properly rejected or mutated data"
        );

        $tamperWebThrew = false;
        try {
            $reqTamperWeb = Request::create("/discounts/requests/{$drq->id}/correct", 'POST', [
                'discount_account_id' => $acc2->id,
                'correction_reason'   => 'Trying to alter discount amount via HTML',
                'discount_amount'     => 500.00,
            ]);
            $dcCtrl->correctApprovedDiscount($reqTamperWeb, $drq);
        } catch (ValidationException $e) {
            $tamperWebThrew = true;
        }
        assert_true(
            $tamperWebThrew,
            "Issue 1.4b: Synchronous HTML tampering throws ValidationException (renders SweetAlert2 popup via layout)",
            "Issue 1.4b: Synchronous HTML tampering did not throw ValidationException"
        );

        // 1.5 Identical account check
        $reqSameAjax = Request::create("/discounts/requests/{$drq->id}/correct", 'POST', [
            'discount_account_id' => $acc1->id,
            'correction_reason'   => 'Same account submitted',
        ], [], [], ['HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest', 'HTTP_ACCEPT' => 'application/json']);
        $respSame = $dcCtrl->correctApprovedDiscount($reqSameAjax, $drq);
        assert_true(
            $respSame->getStatusCode() === 200 && ($respSame->getData(true)['no_change'] ?? false) === true,
            "Issue 1.5: Identical account returns structured no_change JSON for info popup",
            "Issue 1.5: Identical account returned unexpected payload"
        );

        // 1.6 PharmacySale discount correction does NOT fail with missing class import & creates balanced GL
        $pharmSale = PharmacySale::create([
            'patient_id'          => $patient->id,
            'invoice_number'      => 'SAL-TEST-' . time(),
            'sale_date'           => now()->toDateString(),
            'total_amount'        => 90.00,
            'tax_amount'          => 0.00,
            'discount_amount'     => 10.00,
            'paid_amount'         => 0.00,
            'tax_percent'         => 0.00,
            'discount_account_id' => $acc1->id,
            'sold_by'             => $superUser->id,
            'status'              => 'completed',
        ]);
        $drqPharm = DiscountRequest::create([
            'request_number'      => 'DRQ-20261201-0099',
            'pharmacy_sale_id'    => $pharmSale->id,
            'requested_by'        => $recepUser ? $recepUser->id : $rootUser->id,
            'approved_by'         => $superUser->id,
            'discount_amount'     => 10.00,
            'discount_percent'    => 10.00,
            'discount_account_id' => $acc1->id,
            'reason'              => 'Pharmacy discount',
            'approval_reason'     => 'Approved',
            'status'              => 'approved',
            'applied_at'          => now(),
        ]);

        $reqValid = Request::create("/discounts/requests/{$drqPharm->id}/correct", 'POST', [
            'discount_account_id' => $acc2->id,
            'correction_reason'   => 'Reclassify pharmacy discount account',
        ], [], [], ['HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest', 'HTTP_ACCEPT' => 'application/json']);
        $respValid = $dcCtrl->correctApprovedDiscount($reqValid, $drqPharm);
        $drqPharm->refresh();
        $pharmSale->refresh();
        $glEntry = ErpJournalEntry::where('source_module', 'discount_adjustment')->where('source_id', $drqPharm->id)->latest('id')->first();
        assert_true(
            $respValid->getStatusCode() === 200
            && ($respValid->getData(true)['success'] ?? false) === true
            && (int)$drqPharm->discount_account_id === (int)$acc2->id
            && (int)$pharmSale->discount_account_id === (int)$acc2->id
            && (float)$drqPharm->discount_amount === 10.00
            && $glEntry !== null
            && abs((float)$glEntry->lines()->sum('debit') - (float)$glEntry->lines()->sum('credit')) < 0.001,
            "Issue 1.6: Authorized pharmacy-sale discount correction succeeds (PharmacySale resolved, GL balanced, amount immutable)",
            "Issue 1.6: Pharmacy-sale discount correction failed"
        );

        // 1.7 BillController synchronous HTML form does NOT return raw JSON 422
        if ($recepUser) {
            Auth::login($recepUser);
            $billCtrl = app(BillController::class);
            $testBill = Bill::create([
                'bill_number'    => 'BIL-SYNC-TEST-' . time(),
                'patient_id'     => $patient->id,
                'amount'         => 100.00,
                'discount'       => 0.00,
                'total'          => 100.00,
                'paid_amount'    => 0.00,
                'payment_status' => 'unpaid',
                'bill_date'      => now()->toDateString(),
            ]);

            $syncStoreReq = Request::create('/bills', 'POST', [
                'patient_id'          => $patient->id,
                'amount'              => 100,
                'discount'            => 50,
                'discount_account_id' => $acc1->id,
                'payment_status'      => 'unpaid',
            ]);
            $syncStoreResp = $billCtrl->store($syncStoreReq);
            assert_true(
                $syncStoreResp->isRedirect(),
                "Issue 1.7a: BillController::store() synchronous HTML submit returns redirect instead of raw JSON 422",
                "Issue 1.7a: BillController::store() returned status " . $syncStoreResp->getStatusCode()
            );

            $ajaxStoreReq = Request::create('/bills', 'POST', [
                'patient_id'          => $patient->id,
                'amount'              => 100,
                'discount'            => 50,
                'discount_account_id' => $acc1->id,
                'payment_status'      => 'unpaid',
            ], [], [], ['HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest', 'HTTP_ACCEPT' => 'application/json']);
            $ajaxStoreResp = $billCtrl->store($ajaxStoreReq);
            assert_true(
                $ajaxStoreResp->getStatusCode() === 422 && ($ajaxStoreResp->getData(true)['requires_approval_confirmation'] ?? false) === true,
                "Issue 1.7b: BillController::store() AJAX submit preserves 422 confirmation JSON",
                "Issue 1.7b: BillController::store() AJAX returned unexpected response"
            );

            $syncUpdReq = Request::create("/bills/{$testBill->id}", 'PUT', [
                'patient_id'          => $patient->id,
                'amount'              => 100,
                'discount'            => 50,
                'discount_account_id' => $acc1->id,
            ]);
            $syncUpdResp = $billCtrl->update($syncUpdReq, $testBill);
            assert_true(
                $syncUpdResp->isRedirect(),
                "Issue 1.7c: BillController::update() synchronous HTML submit returns redirect instead of raw JSON 422",
                "Issue 1.7c: BillController::update() returned status " . $syncUpdResp->getStatusCode()
            );
        }
    }

    // ── ISSUE 4: Radiology Page & isRadiologyTechnician() ────────────────────
    echo "\n--- Issue 4: RadiologyController & View without User::hasRole() ---\n";

    assert_true(
        method_exists(User::class, 'isRadiologyTechnician'),
        "Issue 4.1: User::isRadiologyTechnician() helper exists",
        "Issue 4.1: User::isRadiologyTechnician() missing"
    );

    if ($radTech) {
        assert_true(
            $radTech->isRadiologyTechnician() === true && !$rootUser->isRadiologyTechnician(),
            "Issue 4.2: isRadiologyTechnician() returns true for radiology_technician and false for root_admin",
            "Issue 4.2: isRadiologyTechnician() returned unexpected boolean"
        );
    }

    if ($patient) {
        // Ensure at least one unreleased request exists to exercise radiology/index.blade.php line 250
        $unreleasedRad = RadiologyRequest::create([
            'patient_id'   => $patient->id,
            'service_type' => 'xray',
            'service_name' => 'Regression Verify X-Ray',
            'request_date' => now()->toDateString(),
            'is_released'  => false,
            'bill_id'      => null,
        ]);

        $radCtrl = app(RadiologyController::class);
        $rolesToTest = [
            'root_admin'           => $rootUser,
            'super_admin'          => $superUser,
            'admin'                => $adminUser,
            'doctor'               => $doctorUser,
            'receptionist'         => $recepUser,
            'radiology_technician' => $radTech,
        ];

        foreach ($rolesToTest as $roleLabel => $u) {
            if (!$u) continue;
            Auth::login($u);
            try {
                $viewResp = $radCtrl->index();
                $html = $viewResp->render();
                $techHidden = true;
                if ($roleLabel === 'radiology_technician') {
                    // Technician must NOT see the unreleased, unbilled request
                    $techHidden = !str_contains($html, $unreleasedRad->request_number);
                }
                assert_true(
                    strlen($html) > 100 && $techHidden,
                    "Issue 4.3 ({$roleLabel}): /radiology renders cleanly without BadMethodCallException" . ($roleLabel === 'radiology_technician' ? ' (unreleased request hidden)' : ''),
                    "Issue 4.3 ({$roleLabel}): /radiology failed or leaked unreleased request"
                );
            } catch (\Throwable $e) {
                fail("Issue 4.3 ({$roleLabel}): /radiology threw " . get_class($e) . ': ' . $e->getMessage());
            }
        }

        // Release authorization check for technician (must throw 403, not BadMethodCallException)
        if ($radTech) {
            Auth::login($radTech);
            $got403 = false;
            try {
                $radCtrl->releaseToRadiology(Request::create("/radiology/{$unreleasedRad->id}/release", 'POST'), $unreleasedRad);
            } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
                $got403 = ($e->getStatusCode() === 403);
            }
            assert_true(
                $got403,
                "Issue 4.4: releaseToRadiology() denies radiology_technician with HTTP 403 (not BadMethodCallException)",
                "Issue 4.4: releaseToRadiology() did not deny technician with 403"
            );
        }
    }
} finally {
    while (DB::transactionLevel() > 0) {
        DB::rollBack();
    }
}

echo "\n======================================================================\n";
echo "VERIFICATION RESULTS: {$passed} PASSED, {$failed} FAILED\n";
echo "======================================================================\n\n";

exit($failed > 0 ? 1 : 0);
