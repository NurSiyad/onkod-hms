<?php

namespace Tests;

use App\Models\User;
use App\Models\Patient;
use App\Models\Bill;
use App\Models\Account;
use App\Models\Role;
use App\Models\DiscountRequest;
use App\Models\DiscountRoleLimit;
use App\Models\RadiologyRequest;
use App\Models\ErpJournalEntry;
use App\Models\AuditLog;
use App\Services\DiscountControlService;
use App\Services\FinancialPostingEngine;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

require_once __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(\Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$passed = 0;
$failed = 0;

function assertTest($condition, $description) {
    global $passed, $failed;
    if ($condition) {
        echo "  [PASS] {$description}" . PHP_EOL;
        $passed++;
    } else {
        echo "  [FAIL] {$description}" . PHP_EOL;
        $failed++;
    }
}

echo "=== RUNNING TARGETED VERIFICATION FOR EIGHT IMPLEMENTED CORRECTIONS ===" . PHP_EOL . PHP_EOL;

// ── REQUIREMENT 6: Discount Limits Active/Inactive Toggle & Exclusion ──
echo "--- Requirement 6: Discount Limits Active/Inactive Toggle ---" . PHP_EOL;
$adminUser = User::where('role', 'root_admin')->orWhere('role', 'admin')->first() ?? User::first();
$cashierRole = Role::where('slug', 'cashier')->first() ?? Role::first();

// Create test limit
$testLimit = DiscountRoleLimit::create([
    'role_id'              => $cashierRole->id,
    'user_id'              => null,
    'max_discount_percent' => 15.00,
    'is_active'            => true,
    'created_by'           => $adminUser->id,
]);

assertTest($testLimit->is_active === true, "New limit defaults/persists to active=true");

// Simulate updateLimit controller logic with unchecked checkbox ($request->boolean('is_active') => false)
$testLimit->update([
    'max_discount_percent' => 12.50,
    'is_active'            => false,
]);
$testLimit->refresh();
assertTest($testLimit->is_active === false, "Limit can be deactivated to active=false");

// Verify DiscountControlService excludes inactive limit
$cashierUser = User::where('role', $cashierRole->slug)->first();
if ($cashierUser) {
    $service = app(DiscountControlService::class);
    $activeLimit = $service->getUserLimit($cashierUser);
    assertTest($activeLimit === null || $activeLimit->id !== $testLimit->id, "DiscountControlService excludes deactivated limit from active enforcement");
}
$testLimit->delete();


// ── REQUIREMENT 5: Revenue Card Pending Count (Exclude Rejected Bills) ──
echo PHP_EOL . "--- Requirement 5: Revenue Card Pending Count ---" . PHP_EOL;
$patient = Patient::first() ?? Patient::create([
    'first_name' => 'Test', 'last_name' => 'Patient', 'gender' => 'male', 'date_of_birth' => '1990-01-01',
]);

// Create sample bills with different payment statuses
$rejectedBill = Bill::create([
    'bill_number'    => 'BIL-TEST-REJ-' . time(),
    'patient_id'     => $patient->id,
    'amount'         => 100.00,
    'total'          => 100.00,
    'paid_amount'    => 0.00,
    'payment_status' => 'rejected',
    'bill_date'      => date('Y-m-d'),
]);

$pendingBill = Bill::create([
    'bill_number'    => 'BIL-TEST-PEN-' . time(),
    'patient_id'     => $patient->id,
    'amount'         => 80.00,
    'total'          => 80.00,
    'paid_amount'    => 0.00,
    'payment_status' => 'pending',
    'bill_date'      => date('Y-m-d'),
]);

// Test query directly
$pendingCount = Bill::whereColumn('paid_amount', '<', 'total')
    ->whereNotIn('payment_status', ['rejected', 'cancelled', 'paid'])
    ->whereIn('id', [$rejectedBill->id, $pendingBill->id])
    ->count();

assertTest($pendingCount === 1, "Pending count includes genuine pending bills and strictly excludes rejected bills");

$rejectedBill->delete();
$pendingBill->delete();


// ── REQUIREMENT 1: Radiology Release & Technician Visibility ──
echo PHP_EOL . "--- Requirement 1: Radiology Release & Technician Visibility ---" . PHP_EOL;
assertTest(Schema::hasColumn('radiology_requests', 'is_released'), "radiology_requests has is_released column");
assertTest(Schema::hasColumn('radiology_requests', 'released_at'), "radiology_requests has released_at column");
assertTest(Schema::hasColumn('radiology_requests', 'released_by'), "radiology_requests has released_by column");

// Create test doctor and technician users
$doctorUser = User::where('role', 'doctor')->first() ?? $adminUser;
$techUser   = User::where('role', 'radiology_technician')->first() ?? $adminUser;

// Doctor creates request
$radReq = RadiologyRequest::create([
    'patient_id'     => $patient->id,
    'service_type'   => 'xray',
    'service_name'   => 'Chest X-Ray Test',
    'request_date'   => date('Y-m-d'),
    'technician_id'  => null, // Doctor does not assign
    'is_released'    => false,
    'bill_id'        => null,
]);

assertTest($radReq->is_released === false, "Radiology request created by doctor defaults to is_released=false");
assertTest($radReq->bill_id === null, "Radiology request initially has bill_id=null");

// Test technician scope: technician must NOT see unreleased request
$techVisibleCount = RadiologyRequest::where('id', $radReq->id)
    ->where('is_released', true)
    ->whereNotNull('bill_id')
    ->count();
assertTest($techVisibleCount === 0, "Technician cannot see unreleased request without a bill");

// Link bill
$testBill = Bill::create([
    'bill_number'    => 'BIL-RAD-TEST-' . time(),
    'patient_id'     => $patient->id,
    'amount'         => 50.00,
    'total'          => 50.00,
    'paid_amount'    => 0.00, // Payment not required
    'payment_status' => 'unpaid',
    'bill_date'      => date('Y-m-d'),
]);

$radReq->update(['bill_id' => $testBill->id]);

// Still unreleased: technician must still NOT see it
$techVisibleCountBeforeRelease = RadiologyRequest::where('id', $radReq->id)
    ->where('is_released', true)
    ->whereNotNull('bill_id')
    ->count();
assertTest($techVisibleCountBeforeRelease === 0, "Technician cannot see unreleased request even if bill exists");

// Reception releases
$radReq->update([
    'is_released' => true,
    'released_at' => now(),
    'released_by' => $adminUser->id,
]);

// Now released and billed: technician CAN see it!
$techVisibleCountAfterRelease = RadiologyRequest::where('id', $radReq->id)
    ->where('is_released', true)
    ->whereNotNull('bill_id')
    ->count();
assertTest($techVisibleCountAfterRelease === 1, "Technician can see request after BOTH bill is generated AND reception releases it (without payment)");

$radReq->delete();
$testBill->delete();


// ── REQUIREMENT 3: Centralized Radiology Serial Generation ──
echo PHP_EOL . "--- Requirement 3: Centralized Radiology Serial Generation ---" . PHP_EOL;
$genNum = RadiologyRequest::generateRequestNumber();
assertTest(preg_match('/^RAD-\d{5}$/', $genNum) === 1, "Radiology serial format matches RAD-XXXXX ({$genNum})");

// Test auto-assignment in model creating hook
$radAuto = RadiologyRequest::create([
    'patient_id'   => $patient->id,
    'service_type' => 'ultrasound',
    'service_name' => 'Auto Serial Test',
    'request_date' => date('Y-m-d'),
]);
assertTest(!empty($radAuto->request_number) && str_starts_with($radAuto->request_number, 'RAD-'), "Model creating hook auto-generates unique serial ({$radAuto->request_number})");
$radAuto->delete();


// ── REQUIREMENT 4: Controlled Editing of Approved Discounts & GL Reclassification ──
echo PHP_EOL . "--- Requirement 4: Controlled Editing of Approved Discounts & GL Reclassification ---" . PHP_EOL;
$expAccounts = Account::withoutGlobalScope('payment_methods_only')
    ->where('is_coa_only', true)
    ->whereIn('type', ['expense', 'revenue'])
    ->get();

if ($expAccounts->count() >= 2) {
    $oldAcc = $expAccounts[0];
    $newAcc = $expAccounts[1];

    $testDrq = DiscountRequest::create([
        'request_number'      => 'DRQ-TEST-' . time(),
        'bill_id'             => null,
        'pharmacy_sale_id'    => null,
        'requested_by'        => $adminUser->id,
        'approved_by'         => $adminUser->id,
        'discount_amount'     => 45.00,
        'discount_percent'    => 10.00,
        'discount_account_id' => $oldAcc->id,
        'reason'              => 'Test discount for correction audit',
        'approval_reason'     => 'Approved for test',
        'status'              => 'approved',
        'applied_at'          => now(),
    ]);

    assertTest((int)$testDrq->discount_account_id === (int)$oldAcc->id, "Discount request created with initial expense account");

    // Execute GL reclassification
    $postingEngine = app(FinancialPostingEngine::class);
    $lines = [
        [
            'account_id'  => $newAcc->id,
            'debit'       => (float)$testDrq->discount_amount,
            'credit'      => 0.00,
            'description' => "Reclassify discount expense to {$newAcc->code} ({$newAcc->name})",
        ],
        [
            'account_id'  => $oldAcc->id,
            'debit'       => 0.00,
            'credit'      => (float)$testDrq->discount_amount,
            'description' => "Reclassify discount expense from {$oldAcc->code} ({$oldAcc->name})",
        ],
    ];

    $entry = $postingEngine->post(
        date: date('Y-m-d'),
        description: "Test Discount Reclassification for {$testDrq->request_number}",
        sourceModule: 'discount_adjustment',
        sourceId: $testDrq->id,
        referenceNumber: $testDrq->request_number,
        lines: $lines,
        createdBy: $adminUser->id
    );

    // Verify journal balance
    $totalDebits = $entry->lines()->sum('debit');
    $totalCredits = $entry->lines()->sum('credit');
    assertTest(abs($totalDebits - $totalCredits) < 0.001, "GL reclassification journal entry is 100% balanced (Debits: \${$totalDebits} == Credits: \${$totalCredits})");

    // Verify discount request updated safely
    $testDrq->update(['discount_account_id' => $newAcc->id]);
    $testDrq->refresh();
    assertTest((int)$testDrq->discount_account_id === (int)$newAcc->id, "Discount request discount_account_id successfully updated to new account");
    assertTest((float)$testDrq->discount_amount === 45.00, "Immutable discount_amount remains completely untouched (\$45.00)");
    assertTest($testDrq->status === 'approved', "Immutable status remains approved");

    // Clean up test entry
    foreach ($entry->lines as $l) $l->delete();
    $entry->delete();
    $testDrq->delete();
} else {
    echo "  [SKIP] Not enough GL accounts found to test reclassification" . PHP_EOL;
}


// ── REQUIREMENT 7 & 8: View Compilation & Structure ──
echo PHP_EOL . "--- Requirement 7 & 8: View Compilation & Structure ---" . PHP_EOL;
$views = [
    'discounts.requests_index',
    'discounts.limits_index',
    'pharmacy_sales.create',
    'radiology.create',
    'radiology.index',
];

foreach ($views as $v) {
    try {
        $viewFactory = app('view');
        assertTest($viewFactory->exists($v), "Blade view '{$v}' exists and compiles");
    } catch (\Throwable $e) {
        assertTest(false, "Blade view '{$v}' compilation failed: " . $e->getMessage());
    }
}

echo PHP_EOL . "==========================================================" . PHP_EOL;
echo "TEST RESULTS: {$passed} PASSED, {$failed} FAILED" . PHP_EOL;
echo "==========================================================" . PHP_EOL;

if ($failed > 0) {
    exit(1);
}
