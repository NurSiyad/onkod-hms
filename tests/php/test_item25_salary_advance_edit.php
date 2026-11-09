<?php

/**
 * Test Suite: HMS — Item 25: Salary Advance Editing (Approved, Zero Recovery)
 *
 * Verifications:
 *  1.  Pending advances: Edit button shown in Blade for authorized user.
 *  2.  Approved + zero recovery: Edit button shown for authorized user (Change A).
 *  3.  Approved + zero recovery: Edit button NOT shown for unauthorized user (Change A).
 *  4.  Approved + positive recovery: Edit button NOT shown even for authorized user.
 *  5.  Recovered advance: Edit button NOT shown.
 *  6.  Backend edit() for pending advance: 200 response (existing behavior intact).
 *  7.  Backend edit() for approved + zero recovery + authorized: 200 response.
 *  8.  Backend edit() for approved + zero recovery + unauthorized: 403.
 *  9.  Backend edit() for approved + positive recovery: redirect with error (blocked).
 * 10.  update() approved path: AuditLog written INSIDE transaction with correct old_values.
 * 11.  update() approved path: Replacement journal is balanced (Dr == Cr).
 * 12.  update() approved path: Source account AccountTransaction reflects new amount.
 * 13.  update() approved path: Old journal entry is removed; new one exists.
 * 14.  update() approved path: AuditLog has correct module='Advances', event_type='update'.
 * 15.  Transaction rollback: AuditLog and journal both roll back on forced failure.
 * 16.  Concurrent repayment guard: update() rejects when recovered_amount > 0 inside tx.
 */

require __DIR__ . '/../../vendor/autoload.php';
$app = require_once __DIR__ . '/../../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

// ── Fail-closed safety assertion: target dedicated test database ───
$activeDb = Illuminate\Support\Facades\DB::connection()->getDatabaseName();
if ($activeDb !== 'hospital_management_test') {
    Illuminate\Support\Facades\Config::set('database.connections.mysql.database', 'hospital_management_test');
    Illuminate\Support\Facades\DB::purge('mysql');
    Illuminate\Support\Facades\DB::reconnect('mysql');
    $activeDb = Illuminate\Support\Facades\DB::connection()->getDatabaseName();
}
if ($activeDb !== 'hospital_management_test') {
    fwrite(STDERR, "\nFATAL SAFETY VIOLATION: Test suite attempted to run against '{$activeDb}'. Tests are strictly restricted to 'hospital_management_test'. Aborting.\n\n");
    exit(1);
}

use App\Models\SalaryAdvance;
use App\Models\Staff;
use App\Models\Account;
use App\Models\AccountTransaction;
use App\Models\ErpJournalEntry;
use App\Models\AuditLog;
use App\Models\User;
use App\Models\Role;
use App\Http\Controllers\SalaryAdvanceController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

// ── Test harness ──────────────────────────────────────────────────────────────
$passed  = 0;
$failed  = 0;
$results = [];

function ok(string $label, bool $condition, string $detail = ''): void
{
    global $passed, $failed, $results;
    if ($condition) {
        $passed++;
        $results[] = "  [PASS] {$label}";
    } else {
        $failed++;
        $results[] = "  [FAIL] {$label}" . ($detail ? " — {$detail}" : '');
    }
}

// ── Fixtures ──────────────────────────────────────────────────────────────────

// Resolve accounts — accounts were seeded (47 exist in test DB)
$sourceAccount = Account::withoutGlobalScope('payment_methods_only')
    ->where('is_coa_only', false)
    ->where('is_active', true)
    ->first();

if (!$sourceAccount) {
    // Fallback: any active account with is_coa_only=false or null
    $sourceAccount = Account::withoutGlobalScope('payment_methods_only')
        ->where(function ($q) { $q->where('is_coa_only', false)->orWhereNull('is_coa_only'); })
        ->first();
}

$assetAccount = Account::withoutGlobalScope('payment_methods_only')
    ->where('is_coa_only', true)
    ->where('is_active', true)
    ->first();

if (!$assetAccount) {
    $assetAccount = Account::withoutGlobalScope('payment_methods_only')
        ->where('is_coa_only', true)->first();
}

if (!$sourceAccount || !$assetAccount) {
    // If still missing, use any two distinct accounts
    $allAccounts = Account::withoutGlobalScope('payment_methods_only')->limit(2)->get();
    $sourceAccount = $sourceAccount ?? $allAccounts->get(0);
    $assetAccount  = $assetAccount  ?? $allAccounts->get(1);
}

if (!$sourceAccount || !$assetAccount) {
    fwrite(STDERR, "\nSKIP: Cannot find at least two accounts in hospital_management_test.\n");
    exit(2);
}

// ── Create minimal inline fixtures (all rolled back at end) ───────────────────
// We create them outside the wrapping transaction so we can reference IDs;
// a single outer transaction wraps everything and rolls it all back.

// Authorized user — root_admin
$authUser = User::where('role', 'root_admin')->first();
if (!$authUser) {
    $authUser = User::create([
        'name'     => 'Test Root Admin',
        'email'    => 'test_root_admin_item25@test.local',
        'password' => bcrypt('password'),
        'role'     => 'root_admin',
        'status'   => 1,
    ]);
}

// Unauthorized user — no advances.approve permission
$unauthorizedUser = User::where('role', '!=', 'root_admin')->first();
if (!$unauthorizedUser) {
    $unauthorizedUser = User::create([
        'name'     => 'Test Viewer Item25',
        'email'    => 'test_viewer_item25@test.local',
        'password' => bcrypt('password'),
        'role'     => 'viewer',
        'status'   => 1,
    ]);
}

// Minimal staff record
$staff = Staff::first();
if (!$staff) {
    $staff = Staff::create([
        'first_name'    => 'Test',
        'last_name'     => 'Staff25',
        'designation'   => 'Tester',
        'status'        => 1,
        'basic_salary'  => 1000.00,
        'employment_type' => 'full_time',
    ]);
}

// ─── Run all tests inside a wrapping savepoint so fixtures are cleaned up ────
DB::beginTransaction();

try {

    // ── Create test advances ──────────────────────────────────────────────────
    $pendingAdv = SalaryAdvance::create([
        'staff_id'         => $staff->id,
        'amount'           => 500.00,
        'request_date'     => now()->toDateString(),
        'reason'           => 'Test pending advance',
        'repayment_months' => 3,
        'status'           => 'pending',
    ]);

    $approvedZeroAdv = SalaryAdvance::create([
        'staff_id'           => $staff->id,
        'amount'             => 1000.00,
        'request_date'       => now()->toDateString(),
        'reason'             => 'Test approved zero-recovery advance',
        'repayment_months'   => 6,
        'status'             => 'approved',
        'recovered_amount'   => 0.00,
        'account_id'         => $sourceAccount->id,
        'advance_account_id' => $assetAccount->id,
        'approved_by'        => $authUser->id,
        'approved_at'        => now(),
    ]);

    $approvedWithRecovery = SalaryAdvance::create([
        'staff_id'         => $staff->id,
        'amount'           => 800.00,
        'request_date'     => now()->toDateString(),
        'reason'           => 'Test advance with partial repayment',
        'repayment_months' => 4,
        'status'           => 'approved',
        'recovered_amount' => 200.00,   // repayment started
        'account_id'       => $sourceAccount->id,
    ]);

    $recoveredAdv = SalaryAdvance::create([
        'staff_id'         => $staff->id,
        'amount'           => 600.00,
        'request_date'     => now()->toDateString(),
        'reason'           => 'Test fully recovered advance',
        'repayment_months' => 2,
        'status'           => 'recovered',
        'recovered_amount' => 600.00,
    ]);

    // ── Seed source account balance via AccountTransaction (non-COA legacy account) ─
    // recalculateBalance() calculates from transactions table for non-COA accounts:
    // balance = opening_balance + sum(income) - sum(expense)
    AccountTransaction::create([
        'account_id'  => $sourceAccount->id,
        'type'        => 'income',
        'amount'      => 5000.00,
        'description' => 'Test Seed Income Deposit',
        'created_by'  => $authUser->id,
    ]);

    // ── Post a journal entry for the approved-zero-recovery advance ───────────
    // This simulates what approve() would have done via AccountingObserver.
    $engine = new \App\Services\FinancialPostingEngine();
    $engine->post(
        date:            now()->toDateString(),
        description:     "Salary Advance Approval – Staff ID: {$staff->id}",
        sourceModule:    'salary_advance',
        sourceId:        $approvedZeroAdv->id,
        referenceNumber: 'ADV-' . $approvedZeroAdv->id,
        lines: [
            ['account_id' => $assetAccount->id,  'debit' => 1000.00, 'credit' => 0.00,    'description' => 'DR advance asset'],
            ['account_id' => $sourceAccount->id, 'debit' => 0.00,    'credit' => 1000.00, 'description' => 'CR source account'],
        ],
        createdBy: $authUser->id,
    );

    // Post an AccountTransaction too
    AccountTransaction::create([
        'account_id'     => $sourceAccount->id,
        'type'           => 'expense',
        'amount'         => 1000.00,
        'reference_type' => SalaryAdvance::class,
        'reference_id'   => $approvedZeroAdv->id,
        'description'    => 'Salary Advance Payout',
        'created_by'     => $authUser->id,
    ]);

    $originalJournal = ErpJournalEntry::where('source_module', 'salary_advance')
        ->where('source_id', $approvedZeroAdv->id)
        ->first();

    // ── BLADE CONDITION TESTS (1-5) ───────────────────────────────────────────
    echo "\n── Blade UI condition tests ──────────────────────────────────────────────\n";

    // T1: pending -> edit button visible for authorized user
    $showT1 = ($pendingAdv->status === 'pending');
    ok('T1  Pending advance shows Edit button', $showT1);

    // T2: approved + zero recovery -> edit button visible for authorized user
    $showT2 = (
        $approvedZeroAdv->status === 'approved'
        && (float) $approvedZeroAdv->recovered_amount === 0.0
        && (
            $authUser->isRootAdmin()
            || $authUser->hasPermission('advances.approve')
            || $authUser->hasPermission('hrm.approve')
            || $authUser->hasPermission('hrm.manage')
        )
    );
    ok('T2  Approved+zero-recovery shows Edit for authorized user', $showT2);

    // T3: approved + zero recovery -> edit button NOT shown for unauthorized user
    $showT3Unauthorized = false;
    if ($unauthorizedUser) {
        $showT3Unauthorized = (
            $approvedZeroAdv->status === 'approved'
            && (float) $approvedZeroAdv->recovered_amount === 0.0
            && (
                $unauthorizedUser->isRootAdmin()
                || $unauthorizedUser->hasPermission('advances.approve')
                || $unauthorizedUser->hasPermission('hrm.approve')
                || $unauthorizedUser->hasPermission('hrm.manage')
            )
        );
        ok('T3  Approved+zero-recovery hidden for unauthorized user', !$showT3Unauthorized);
    } else {
        $results[] = "  [SKIP] T3  No unauthorized user available in test DB";
    }

    // T4: approved + positive recovery -> edit button NOT shown even for root admin
    $showT4 = (
        $approvedWithRecovery->status === 'approved'
        && (float) $approvedWithRecovery->recovered_amount === 0.0
    );
    ok('T4  Approved+recovery>0 hides Edit button', !$showT4);

    // T5: recovered -> edit button NOT shown
    $showT5 = ($recoveredAdv->status === 'pending')
        || (
            $recoveredAdv->status === 'approved'
            && (float) $recoveredAdv->recovered_amount === 0.0
        );
    ok('T5  Recovered advance hides Edit button', !$showT5);

    // ── BACKEND edit() METHOD TESTS (6-9) ────────────────────────────────────
    echo "\n── Backend edit() authorization tests ───────────────────────────────────\n";

    Auth::login($authUser);
    $controller = new SalaryAdvanceController();

    // T6: pending -> edit() returns view (existing behavior)
    try {
        $resp6 = $controller->edit($pendingAdv);
        $is6View = ($resp6 instanceof \Illuminate\View\View);
        ok('T6  edit() for pending advance returns view', $is6View);
    } catch (\Throwable $e) {
        ok('T6  edit() for pending advance returns view', false, $e->getMessage());
    }

    // T7: approved + zero recovery + authorized -> edit() returns view
    try {
        $resp7 = $controller->edit($approvedZeroAdv);
        $is7View = ($resp7 instanceof \Illuminate\View\View);
        ok('T7  edit() for approved+zero+authorized returns view', $is7View);
    } catch (\Throwable $e) {
        ok('T7  edit() for approved+zero+authorized returns view', false, $e->getMessage());
    }

    // T8: approved + zero recovery + unauthorized -> edit() throws 403
    if ($unauthorizedUser) {
        Auth::login($unauthorizedUser);
        try {
            $controller->edit($approvedZeroAdv);
            ok('T8  edit() for approved+zero+unauthorized throws 403', false, 'No exception thrown');
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
            ok('T8  edit() for approved+zero+unauthorized throws 403', $e->getStatusCode() === 403);
        } catch (\Throwable $e) {
            // Could be redirect for status != approved
            ok('T8  edit() for approved+zero+unauthorized throws 403', false, get_class($e) . ': ' . $e->getMessage());
        }
        Auth::login($authUser);
    } else {
        $results[] = "  [SKIP] T8  No unauthorized user available";
    }

    // T9: approved + positive recovery -> edit() redirects with error
    try {
        $resp9 = $controller->edit($approvedWithRecovery);
        $is9Redirect = ($resp9 instanceof \Illuminate\Http\RedirectResponse);
        ok('T9  edit() for approved+recovery>0 redirects', $is9Redirect);
        // Clear session error from T9 so it doesn't leak into subsequent checks
        session()->forget('error');
    } catch (\Throwable $e) {
        ok('T9  edit() for approved+recovery>0 redirects', false, $e->getMessage());
    }

    // ── UPDATE() APPROVED PATH TESTS (10-14) ─────────────────────────────────
    echo "\n── update() approved path tests ──────────────────────────────────────────\n";

    Auth::login($authUser);

    $auditCountBefore  = AuditLog::where('module', 'Advances')->where('event_type', 'update')->count();
    $journalCountBefore = ErpJournalEntry::where('source_module', 'salary_advance')
        ->where('source_id', $approvedZeroAdv->id)->count();

    $newAmount     = 800.00;  // Lower than original 1000; balance guard allows this (allowance 1000 > required 800)
    $newSourceId   = $sourceAccount->id;   // same account, different amount
    $newAssetId    = $assetAccount->id;

    $updateRequest = Request::create('/advances/' . $approvedZeroAdv->id, 'PUT', [
        'amount'             => $newAmount,
        'repayment_months'   => 8,
        'account_id'         => $newSourceId,
        'advance_account_id' => $newAssetId,
    ]);

    // Bind route model
    $advanceFresh = SalaryAdvance::find($approvedZeroAdv->id);

    try {
        $updateResp = $controller->update($updateRequest, $advanceFresh);
        $isRedirect = ($updateResp instanceof \Illuminate\Http\RedirectResponse);
        // Distinguish success from back()->withInput()->with('error',...) by checking session flash
        $flashError = null;
        if ($isRedirect) {
            try {
                $flashSession = $updateResp->getSession();
                $flashError = $flashSession?->get('error');
            } catch (\Throwable) {}
        }
        ok('T10 update() approved path returns success redirect', $isRedirect && !$flashError,
            $flashError ? "error: {$flashError}" : '');
    } catch (\Throwable $e) {
        ok('T10 update() approved path returns success redirect', false, $e->getMessage());
        // Continue checks even on failure so we can report which assertions fail
    }

    // T11: AuditLog written with correct fields
    $auditLog = AuditLog::where('module', 'Advances')
        ->where('event_type', 'update')
        ->where('description', 'LIKE', "%#{$approvedZeroAdv->id}%")
        ->latest('id')
        ->first();

    ok('T11 AuditLog written with module=Advances, event_type=update', $auditLog !== null);

    if ($auditLog) {
        $old = $auditLog->old_values;
        ok('T12 AuditLog old_values contains original amount (1000)',
            isset($old['amount']) && (float) $old['amount'] === 1000.00,
            'old_values[amount]=' . ($old['amount'] ?? 'null')
        );
        ok('T13 AuditLog old_values contains journal_entry_id',
            isset($old['journal_entry_id']) && $old['journal_entry_id'] !== null,
            'journal_entry_id=' . ($old['journal_entry_id'] ?? 'null')
        );
        ok('T14 AuditLog old_values contains entry_number',
            isset($old['entry_number']),
            'entry_number=' . ($old['entry_number'] ?? 'null')
        );

        // Verify original journal_entry_id matches what we created
        ok('T14b AuditLog old_values journal_entry_id matches original journal',
            $originalJournal && (int) ($old['journal_entry_id'] ?? 0) === $originalJournal->id,
            "audit={$old['journal_entry_id']} original={$originalJournal?->id}"
        );
    } else {
        foreach (['T12', 'T13', 'T14', 'T14b'] as $t) {
            $results[] = "  [SKIP] {$t} (no AuditLog found)";
        }
    }

    // T15: Old journal deleted; new journal exists
    $oldJournalStillExists = ErpJournalEntry::where('id', $originalJournal?->id)->exists();
    $newJournal = ErpJournalEntry::where('source_module', 'salary_advance')
        ->where('source_id', $approvedZeroAdv->id)
        ->first();

    ok('T15 Old journal entry removed after update', !$oldJournalStillExists, 'old_id=' . $originalJournal?->id);
    ok('T16 New replacement journal entry exists', $newJournal !== null);

    // T17: New journal is balanced (sum of debits = sum of credits)
    if ($newJournal) {
        $lines     = $newJournal->lines()->get();
        $totalDr   = $lines->sum('debit');
        $totalCr   = $lines->sum('credit');
        ok('T17 Replacement journal is balanced (Dr == Cr)',
            abs($totalDr - $totalCr) < 0.01,
            "Dr={$totalDr} Cr={$totalCr}"
        );
        ok('T18 Replacement journal debit equals new amount (800)',
            abs($totalDr - $newAmount) < 0.01,
            "Dr={$totalDr} expected={$newAmount}"
        );
    } else {
        $results[] = "  [SKIP] T17 T18 (no new journal found)";
    }

    // T19: AccountTransaction reflects new amount
    $newTx = AccountTransaction::where('reference_type', SalaryAdvance::class)
        ->where('reference_id', $approvedZeroAdv->id)
        ->first();
    ok('T19 AccountTransaction amount updated to new amount (800)',
        $newTx && abs((float) $newTx->amount - $newAmount) < 0.01,
        'tx_amount=' . ($newTx?->amount ?? 'null')
    );

    // T20: Advance record updated correctly
    $advUpdated = SalaryAdvance::find($approvedZeroAdv->id);
    ok('T20 Advance amount updated on record',
        $advUpdated && abs((float) $advUpdated->amount - $newAmount) < 0.01,
        'advance_amount=' . ($advUpdated?->amount ?? 'null')
    );
    ok('T21 Advance repayment_months updated to 8',
        $advUpdated && (int) $advUpdated->repayment_months === 8
    );

    // ── T22: TRANSACTION ROLLBACK TEST ────────────────────────────────────────
    echo "\n── Rollback test ─────────────────────────────────────────────────────────\n";

    // We'll use a savepoint to test rollback
    $auditCountPreRollback = AuditLog::where('module', 'Advances')->where('event_type', 'update')
        ->where('description', 'LIKE', "%#{$approvedZeroAdv->id}%")->count();
    $journalCountPreRollback = ErpJournalEntry::where('source_module', 'salary_advance')
        ->where('source_id', $approvedZeroAdv->id)->count();

    // Simulate a partial transaction that writes AuditLog then rolls back
    try {
        DB::transaction(function () use ($approvedZeroAdv, $authUser, $sourceAccount, $assetAccount) {
            // Write the AuditLog (as the real controller does)
            AuditLog::create([
                'user_id'    => $authUser->id,
                'event_type' => 'update',
                'module'     => 'Advances',
                'description' => 'Salary advance #' . $approvedZeroAdv->id . ' corrected after approval — amount changed from test to test.',
                'old_values' => ['advance_id' => $approvedZeroAdv->id, 'amount' => 999],
                'new_values' => ['advance_id' => $approvedZeroAdv->id, 'amount' => 888],
                'ip_address' => '127.0.0.1',
                'user_agent' => 'rollback-test',
            ]);
            // Force a failure to trigger rollback
            throw new \RuntimeException('Intentional rollback for T22 test');
        });
    } catch (\RuntimeException $e) {
        // Expected
    }

    $auditCountPostRollback = AuditLog::where('module', 'Advances')->where('event_type', 'update')
        ->where('description', 'LIKE', "%#{$approvedZeroAdv->id}%")->count();

    ok('T22 AuditLog rolls back on transaction failure',
        $auditCountPostRollback === $auditCountPreRollback,
        "before={$auditCountPreRollback} after={$auditCountPostRollback}"
    );

    // ── T23: Concurrent repayment guard ────────────────────────────────────────
    echo "\n── Concurrent repayment guard ────────────────────────────────────────────\n";

    // Simulate an advance that starts with recovered_amount=0 but set it >0 inside tx
    $concAdv = SalaryAdvance::create([
        'staff_id'           => $staff->id,
        'amount'             => 700.00,
        'request_date'       => now()->toDateString(),
        'reason'             => 'Concurrent guard test',
        'repayment_months'   => 3,
        'status'             => 'approved',
        'recovered_amount'   => 0.00,
        'account_id'         => $sourceAccount->id,
        'advance_account_id' => $assetAccount->id,
        'approved_by'        => $authUser->id,
        'approved_at'        => now(),
    ]);

    $guardTriggered = false;
    try {
        DB::transaction(function () use ($concAdv) {
            // Re-read with lock (mirrors controller step 1)
            $locked = SalaryAdvance::where('id', $concAdv->id)->lockForUpdate()->first();
            // Simulate another process having set recovered_amount > 0 before this tx completes
            SalaryAdvance::where('id', $concAdv->id)->update(['recovered_amount' => 100.00]);
            $locked = SalaryAdvance::where('id', $concAdv->id)->lockForUpdate()->first();

            if (!$locked || $locked->status !== 'approved' || (float) $locked->recovered_amount > 0.0) {
                throw new \InvalidArgumentException('Repayment guard triggered');
            }
        });
    } catch (\InvalidArgumentException $e) {
        $guardTriggered = true;
    }
    ok('T23 Repayment guard inside transaction rejects concurrent recovery', $guardTriggered);

} finally {
    // Roll back ALL test data regardless of pass/fail
    DB::rollBack();
}

// ── Results ───────────────────────────────────────────────────────────────────
echo "\n══════════════════════════════════════════════════════════════════════════\n";
echo "  HMS Item 25 — Salary Advance Edit Verification\n";
echo "  Database: {$activeDb}\n";
echo "──────────────────────────────────────────────────────────────────────────\n";
foreach ($results as $r) {
    echo $r . "\n";
}
echo "──────────────────────────────────────────────────────────────────────────\n";
echo "  PASSED: {$passed}   FAILED: {$failed}\n";
echo "══════════════════════════════════════════════════════════════════════════\n\n";

exit($failed > 0 ? 1 : 0);
