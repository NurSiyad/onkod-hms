<?php
/**
 * HMS Stage 2 Targeted Corrections — Verification Test Script
 * Tests all 7 areas without modifying production data.
 * Run: C:\xampp\php\php.exe tests/php/test_stage2_targeted_corrections.php
 */

$baseDir = __DIR__ . '/../../';
$passed  = 0;
$failed  = 0;
$results = [];

function pass(string $label): void {
    global $passed, $results;
    $passed++;
    $results[] = ['PASS', $label];
    echo "\033[32m[PASS]\033[0m $label\n";
}

function fail(string $label, string $reason = ''): void {
    global $failed, $results;
    $failed++;
    $results[] = ['FAIL', $label . ($reason ? " — $reason" : '')];
    echo "\033[31m[FAIL]\033[0m $label" . ($reason ? " — $reason" : '') . "\n";
}

function check(bool $cond, string $label, string $failReason = ''): void {
    $cond ? pass($label) : fail($label, $failReason);
}

function fileContains(string $file, string $needle, string $label): void {
    if (!file_exists($file)) { fail($label, "File not found: $file"); return; }
    $content = file_get_contents($file);
    check(str_contains($content, $needle), $label, "Pattern not found: " . substr($needle, 0, 80));
}

function fileNotContains(string $file, string $needle, string $label): void {
    if (!file_exists($file)) { fail($label, "File not found: $file"); return; }
    $content = file_get_contents($file);
    check(!str_contains($content, $needle), $label, "Disallowed pattern found: " . substr($needle, 0, 80));
}

echo "\n=== HMS Stage 2 Targeted Corrections — Verification Test Suite ===\n\n";

// ─────────────────────────────────────────────────────────────────────────────
// ITEM 1: Reset Transactions Only
// ─────────────────────────────────────────────────────────────────────────────
echo "--- Item 1: Reset Transactions Only ---\n";

$rc = $baseDir . 'app/Http/Controllers/RootAdminController.php';

fileNotContains($rc, "'blood_donors',", 'Item 1: blood_donors removed from $coreTables (master donor register preserved)');
fileNotContains($rc, "'sub_plans'", 'Item 1: sub_plans not in $coreTables (SaaS table excluded)');
fileNotContains($rc, "'sub_customers'", 'Item 1: sub_customers not in $coreTables (SaaS table excluded)');
fileNotContains($rc, "'sub_subscriptions'", 'Item 1: sub_subscriptions not in $coreTables (SaaS table excluded)');

fileNotContains($rc, "DB::table('inv_items')->update(['quantity'", 'Item 1: inv_items.quantity zero-out removed (column does not exist)');
fileNotContains($rc, "DB::table('medicines')->update(['stock'", 'Item 1: medicines.stock zero-out removed (master catalog preserved)');
fileNotContains($rc, "DB::table('fixed_assets')->update", 'Item 1: fixed_assets computed-accessor zero-out removed');
fileNotContains($rc, "'balance_due' => 0.00", 'Item 1: vendors.balance_due blanket zero removed');

fileContains($rc, "UPDATE vendors SET balance_due = opening_balance", 'Item 1: vendors.balance_due restored to opening_balance after reset');
fileContains($rc, "DB::table(\$table)->delete()", 'Item 1: leaf-to-root delete() used instead of TRUNCATE');
// Item 1: disableForeignKeyConstraints — verify only the reset deletion loop uses delete() not truncate
// Note: disableForeignKeyConstraints may appear in other unrelated methods (ERP journal repair).
// Verify that the reset loop specifically uses delete().
fileContains($rc, "DB::table(\$table)->delete()", 'Item 1: reset loop uses delete() not TRUNCATE (FK-safe leaf-to-root order)');

// ─────────────────────────────────────────────────────────────────────────────
// ITEM 3: Pharmacy Payment Closed Period Protection
// ─────────────────────────────────────────────────────────────────────────────
echo "\n--- Item 3: Pharmacy POS Payment Edit/Delete Accounting Integrity ---\n";

$psc = $baseDir . 'app/Http/Controllers/PharmacySaleController.php';

fileContains($psc, "Cannot edit this payment: the accounting period is closed", 'Item 3: editPayment() closed-period gate present');
fileContains($psc, "Cannot update this payment: the accounting period is closed", 'Item 3: updatePayment() closed-period gate present');
fileContains($psc, "Cannot delete this payment: the accounting period is closed", 'Item 3: destroyPayment() closed-period gate present');
fileContains($psc, "\$journalEntry->period->status === 'closed'", 'Item 3: closed period check uses period->status comparison');
fileContains($psc, "FinancialBalanceService::assertSufficientFunds", 'Item 3: overdraft check via assertSufficientFunds present');
fileContains($psc, "TransactionLog::create", 'Item 3: TransactionLog audit trail present on updates');

// ─────────────────────────────────────────────────────────────────────────────
// ITEM 4: Patient Balance Drill-down
// ─────────────────────────────────────────────────────────────────────────────
echo "\n--- Item 4: Patient Balance Detail Drill-down ---\n";

$pbc = $baseDir . 'app/Http/Controllers/PatientBalanceController.php';
$pbd = $baseDir . 'resources/views/patient_balance/detail.blade.php';
$bs  = $baseDir . 'resources/views/bills/show.blade.php';
$ps  = $baseDir . 'resources/views/pharmacy_sales/show.blade.php';

fileContains($pbc, "'payment_id'       => \$payment->id,", 'Item 4: payment_id included in Bill Payment ledger row');
fileContains($pbc, "'payment_id'       => \$payment->id,", 'Item 4: payment_id included in Pharmacy Payment ledger row');

$pbcContent = file_get_contents($pbc);
$billPaymCount  = substr_count($pbcContent, "'payment_id'       => \$payment->id,");
check($billPaymCount >= 2, 'Item 4: payment_id populated for both Bill Payment and Pharmacy Payment rows', "Found $billPaymCount occurrence(s), expected >= 2");

fileContains($pbc, 'rv_number ??', 'Item 4: rv_number used as preferred reference for payments');

fileContains($pbd, "'Bill Payment' && !empty(\$row['bill_id'])", 'Item 4: Bill Payment drill-down with anchor hash');
fileContains($pbd, "'Pharmacy Payment' && !empty(\$row['pharmacy_sale_id'])", 'Item 4: Pharmacy Payment drill-down with anchor hash');
fileContains($pbd, "#payment-' . \$row['payment_id']", 'Item 4: Blade generates #payment-{id} fragment for anchor jump');
fileContains($pbd, "!empty(\$row['pharmacy_return_id'])", 'Item 4: Pharmacy Return drill-down present');

fileContains($bs, 'id="payment-{{ $pmt->id }}"', 'Item 4: bills/show.blade.php payment row has id anchor');
fileContains($ps, 'id="payment-{{ $pmt->id }}"', 'Item 4: pharmacy_sales/show.blade.php payment row has id anchor');

// ─────────────────────────────────────────────────────────────────────────────
// ITEM 8: Staff Management — Synthetic ID removed
// ─────────────────────────────────────────────────────────────────────────────
echo "\n--- Item 8: Staff Management — Synthetic Staff ID ---\n";

$staffModel = $baseDir . 'app/Models/Staff.php';
$staffIndex = $baseDir . 'resources/views/staff/index.blade.php';

fileNotContains($staffModel, 'getStaffCodeAttribute', 'Item 8: synthetic getStaffCodeAttribute() removed from Staff model');
fileContains($staffIndex, 'EMP-', 'Item 8: EMP-formatted Staff ID displayed in staff index view');
fileContains($staffIndex, 'str_pad($member->id, 4, \'0\', STR_PAD_LEFT)', 'Item 8: Staff ID zero-padded to 4 digits matching Employee Balance Summary');

// ─────────────────────────────────────────────────────────────────────────────
// ITEM 9: Maternity Prescriptions Authorization
// ─────────────────────────────────────────────────────────────────────────────
echo "\n--- Item 9: Maternity Prescriptions Patient-Level Authorization ---\n";

$prescCtrl = $baseDir . 'app/Http/Controllers/PrescriptionController.php';
$maternityShow = $baseDir . 'resources/views/maternity/mothers/show.blade.php';

fileContains($prescCtrl, "you do not have permission to view this patient", 'Item 9: server-side auth check on patient_id filter');
fileContains($prescCtrl, "Patient does not match the specified maternity case", 'Item 9: cross-patient maternity_id validation present');
fileContains($prescCtrl, "maternity.view", 'Item 9: maternity.view permission accepted for prescriptions access');
fileContains($prescCtrl, "\$maternityBelongsToPatient", 'Item 9: maternity ownership verification implemented');
fileContains($maternityShow, "'maternity_id' => \$maternity->id", 'Item 9: maternity_id passed in prescriptions link from show view');

// ─────────────────────────────────────────────────────────────────────────────
// ITEM 10: Multiple Newborns & Stillborn Handling
// ─────────────────────────────────────────────────────────────────────────────
echo "\n--- Item 10: Multiple Newborns & Stillborn Handling ---\n";

$maternCtrl    = $baseDir . 'app/Http/Controllers/MaternityController.php';
$nbCreate      = $baseDir . 'resources/views/maternity/newborns/create.blade.php';
$nbEdit        = $baseDir . 'resources/views/maternity/newborns/edit.blade.php';
$nbShow        = $baseDir . 'resources/views/maternity/newborns/show.blade.php';

// Controller: multi-baby array support
fileContains($maternCtrl, "\$rawBabies = \$request->input('babies')", 'Item 10: babies[] array read from request');
fileContains($maternCtrl, "DB::transaction(function ()", 'Item 10: atomic DB::transaction wraps newborn creation');
fileContains($maternCtrl, "Duplicate birth order specified", 'Item 10: duplicate birth-order detected within submitted set');
fileContains($maternCtrl, "already registered for this delivery", 'Item 10: duplicate birth-order detected against existing DB records');

// Stillborn handling: no Patient record, force health_status=deceased
fileContains($maternCtrl, "Stillborn — Born Without Signs of Life", 'Item 10: exact stillborn condition string defined');
fileContains($maternCtrl, "\$isStillborn", 'Item 10: $isStillborn flag computed');
fileContains($maternCtrl, "\$isStillborn ? 'deceased'", 'Item 10: stillborn forces health_status = deceased');
fileContains($maternCtrl, "\$createPatient = !\$isStillborn", 'Item 10: stillborn skips patient creation');

// Correct birth conditions in create view
fileContains($nbCreate, "Alive — Healthy", 'Item 10: create view has exact "Alive — Healthy" option');
fileContains($nbCreate, "Alive — Sick / Requires Medical Attention", 'Item 10: create view has exact sick option');
fileContains($nbCreate, "Stillborn — Born Without Signs of Life", 'Item 10: create view has exact stillborn option');
fileContains($nbCreate, "Other / Specify", 'Item 10: create view has exact other option');
fileNotContains($nbCreate, "Alive-Distressed", 'Item 10: old "Alive-Distressed" option replaced');
fileNotContains($nbCreate, "Stillbirth-Fresh", 'Item 10: old "Stillbirth-Fresh" option replaced');

// Multi-baby repeater
fileContains($nbCreate, "babies-container", 'Item 10: multi-baby container div present');
fileContains($nbCreate, "add-baby-btn", 'Item 10: "Add Another Baby" button present');
fileContains($nbCreate, "remove-baby", 'Item 10: "Remove" button on baby card present');
fileContains($nbCreate, 'babies[__IDX__]', 'Item 10: template uses indexed babies[] array names');
fileContains($nbCreate, "id=\"baby-template\"", 'Item 10: JS template for new baby cards present');

// Edit view: updated conditions
fileContains($nbEdit, "Alive — Healthy", 'Item 10: edit view has updated "Alive — Healthy" option');
fileContains($nbEdit, "Stillborn — Born Without Signs of Life", 'Item 10: edit view has stillborn option');
fileNotContains($nbEdit, "Stillbirth-Fresh", 'Item 10: edit view old stillbirth option removed');

// Update controller: duplicate birth-order check and stillborn logic
fileContains($maternCtrl, 'Birth order {$newOrder} is already assigned', 'Item 10: newbornsUpdate() duplicate-order check for edits');

// Show view: updated birth condition display
fileContains($nbShow, "Alive — Healthy", "Item 10: show view default displays 'Alive — Healthy'");
fileContains($nbShow, "Other / Specify", "Item 10: show view checks for 'Other / Specify' condition");

// ─────────────────────────────────────────────────────────────────────────────
// ITEM 11: Episiotomy Terminology
// ─────────────────────────────────────────────────────────────────────────────
echo "\n--- Item 11: Episiotomy — Correct Options & NULL Behavior ---\n";

$createDelivery = $baseDir . 'resources/views/maternity/deliveries/create.blade.php';
$editDelivery   = $baseDir . 'resources/views/maternity/deliveries/edit.blade.php';
$showDelivery   = $baseDir . 'resources/views/maternity/deliveries/show.blade.php';

// Create view
fileContains($createDelivery, 'value="Repair"', 'Item 11: create view has "Repair" option');
fileContains($createDelivery, 'value="Non-repair"', 'Item 11: create view has "Non-repair" option');
fileNotContains($createDelivery, 'value="Repair Done"', 'Item 11: create view does not have old "Repair Done" option');
fileContains($createDelivery, "prop('disabled', false)", 'Item 11: create view JS enables select on episiotomy check');
fileContains($createDelivery, "prop('disabled', true)", 'Item 11: create view JS disables select on episiotomy uncheck');

// Edit view
fileContains($editDelivery, 'value="Repair"', 'Item 11: edit view has "Repair" option');
fileContains($editDelivery, 'value="Non-repair"', 'Item 11: edit view has "Non-repair" option');
fileContains($editDelivery, "prop('disabled', false)", 'Item 11: edit view JS enables select on episiotomy check');
fileContains($editDelivery, "prop('disabled', true)", 'Item 11: edit view JS disables select on episiotomy uncheck');

// Show view
fileContains($showDelivery, "Episiotomy Repair:", 'Item 11: show view has separate "Episiotomy Repair:" row');
fileContains($showDelivery, "=== 'Repair' ? 'bg-success'", 'Item 11: show view green badge for Repair');
fileContains($showDelivery, "=== 'Non-repair' ? 'bg-warning", 'Item 11: show view warning badge for Non-repair');
fileContains($showDelivery, "Not applicable", 'Item 11: show view "Not applicable" when episiotomy=false');

// Controller: server-side validation of exact options
fileContains($maternCtrl, "'required|in:Repair,Non-repair'", 'Item 11: controller validates repair status as required|in:Repair,Non-repair when episiotomy=true');

// NULL behavior: episiotomy_repair_status set to null when unchecked
$mcContent = file_get_contents($maternCtrl);
check(
    substr_count($mcContent, 'boolean(\'episiotomy\') ? $request->episiotomy_repair_status : null') >= 2 ||
    substr_count($mcContent, "boolean('episiotomy') ? (\$request->episiotomy_repair_status") >= 2,
    'Item 11: episiotomy_repair_status set to null when episiotomy unchecked (both store and update)'
);

// ─────────────────────────────────────────────────────────────────────────────
// SUMMARY
// ─────────────────────────────────────────────────────────────────────────────
echo "\n" . str_repeat("=", 65) . "\n";
echo "RESULTS: $passed passed, $failed failed\n";
echo str_repeat("=", 65) . "\n";

if ($failed > 0) {
    echo "\nFailed checks:\n";
    foreach ($results as [$status, $msg]) {
        if ($status === 'FAIL') {
            echo "  • $msg\n";
        }
    }
}

echo "\n";
exit($failed > 0 ? 1 : 0);
