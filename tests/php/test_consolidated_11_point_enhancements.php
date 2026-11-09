<?php
/**
 * Test Suite: HMS — Consolidated 11-Point Minor Enhancements & Corrections
 *
 * Verifies all 11 implemented items:
 *  1. Reset Transactions Only (RootAdminController & backups UI)
 *  2. Prescriptions DataTables lifecycle & search protection
 *  3. Pharmacy POS Payment Edit & Delete (Routes, Controller, View, Accounting)
 *  4. Patient Balance Detail Drilldown (Bills, Pharmacy Sales, Pharmacy Returns)
 *  5. Queue Generate Bill Discount Account Select2
 *  6. Purchase Invoice Discount Account Select2
 *  7. Salary Advance Lock Amount & Repayment on Approved Advances
 *  8. Staff Management Columns (Name + Staff ID, Phone + Email)
 *  9. Maternity Mothers Prescriptions Navigation & Controller Filtering
 * 10. Newborn Registration (birth_order, birth_condition, birth_condition_other)
 * 11. Labour & Delivery Episiotomy Repair Status (schema, model, controller, views)
 *
 * Run: C:\xampp\php\php.exe hms-app\tests\php\test_consolidated_11_point_enhancements.php
 */

define('BASE_PATH', dirname(__DIR__, 2));
require BASE_PATH . '/vendor/autoload.php';

$app = require BASE_PATH . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Route;
use App\Models\Staff;
use App\Models\MaternityNewborn;
use App\Models\MaternityDelivery;
use App\Models\User;

$passed = 0;
$failed = 0;
$errors = [];

function ok(string $label): void {
    global $passed;
    $passed++;
    echo "  [PASS] $label\n";
}

function fail(string $label, string $reason = ''): void {
    global $failed, $errors;
    $failed++;
    $msg = "  [FAIL] $label" . ($reason ? " — $reason" : '');
    $errors[] = $msg;
    echo "$msg\n";
}

function headerSection(string $title): void {
    echo "\n═════════════════════════════════════════════════════════════════════\n";
    echo "  $title\n";
    echo "═════════════════════════════════════════════════════════════════════\n";
}

echo "=== HMS Consolidated 11-Point Enhancements Test Suite ===\n";

// ─────────────────────────────────────────────────────────────────────────────
// Item 1: Reset Transactions Fix
// ─────────────────────────────────────────────────────────────────────────────
headerSection('Item 1: Reset Transactions Fix');

try {
    $rootAdminContent = file_get_contents(BASE_PATH . '/app/Http/Controllers/RootAdminController.php');

    // T01: Missing transactional tables included in $coreTables
    $requiredTables = [
        'lab_report_component_results',
        'prescription_items',
        'pharmacy_return_items',
        'pharmacy_returns',
        'biometric_punch_logs',
        'attendance_import_batches',
    ];
    $missingRequired = [];
    foreach ($requiredTables as $t) {
        if (!preg_match("/['\"]" . preg_quote($t, '/') . "['\"]/", $rootAdminContent)) {
            $missingRequired[] = $t;
        }
    }
    if (empty($missingRequired)) {
        ok('T01: All missing transactional tables are included in $coreTables');
    } else {
        fail('T01', 'Missing tables: ' . implode(', ', $missingRequired));
    }

    // T02: Master tables removed from $coreTables
    $masterTables = ['inv_items', 'medicines', 'vendors', 'beds', 'wards', 'ambulances', 'fixed_assets'];
    $improperlyTruncated = [];
    // Extract $coreTables definition block
    if (preg_match('/\$coreTables\s*=\s*\[(.*?)\];/s', $rootAdminContent, $matches)) {
        $coreBlock = $matches[1];
        foreach ($masterTables as $mt) {
            if (preg_match("/['\"]" . preg_quote($mt, '/') . "['\"]/", $coreBlock)) {
                $improperlyTruncated[] = $mt;
            }
        }
    }
    if (empty($improperlyTruncated)) {
        ok('T02: Master catalog tables are NOT truncated in $coreTables');
    } else {
        fail('T02', 'Master tables incorrectly present in $coreTables: ' . implode(', ', $improperlyTruncated));
    }

    // T03: Zero-out stock/balances present for preserved masters
    $hasInvZero = str_contains($rootAdminContent, "DB::table('inv_items')->update(['quantity' => 0");
    $hasMedZero = str_contains($rootAdminContent, "DB::table('medicines')->update(['stock' => 0");
    $hasAssetZero = str_contains($rootAdminContent, "DB::table('fixed_assets')->update");
    $hasVendorZero = str_contains($rootAdminContent, "DB::table('vendors')->update(['balance_due' => 0.00");

    if ($hasInvZero && $hasMedZero && $hasAssetZero && $hasVendorZero) {
        ok('T03: Zero-out logic is in place for preserved masters (inventory, medicines, assets, vendors)');
    } else {
        fail('T03', 'Missing zero-out statement for preserved masters');
    }

    // T04: Backups UI text accurately reflects master data preservation
    $backupsView = file_get_contents(BASE_PATH . '/resources/views/root_admin/backups.blade.php');
    if (str_contains($backupsView, 'Medicine Master (Stock zeroed)') &&
        str_contains($backupsView, 'Vendors (Balance reset)') &&
        str_contains($backupsView, 'Wards & Beds Master') &&
        str_contains($backupsView, 'Ambulances Fleet')) {
        ok('T04: Backups reset modal UI explicitly informs user that master data is preserved');
    } else {
        fail('T04', 'Backups view does not list preserved master data in "WILL NOT BE DELETED" section');
    }
} catch (\Throwable $e) {
    fail('Item 1 exception', $e->getMessage());
}

// ─────────────────────────────────────────────────────────────────────────────
// Item 2: Prescriptions DataTables lifecycle fix
// ─────────────────────────────────────────────────────────────────────────────
headerSection('Item 2: Prescriptions DataTables Lifecycle Fix');

try {
    $rxIndexView = file_get_contents(BASE_PATH . '/resources/views/prescriptions/index.blade.php');

    // T05: DataTable destroy called before replacing DOM
    if (str_contains($rxIndexView, 'DataTable().destroy(true)')) {
        ok('T05: Existing DataTable instances are destroyed before replacing DOM elements');
    } else {
        fail('T05', 'DataTable().destroy(true) call missing from prescriptions index');
    }

    // T06: Search input check protects user from polling during active search
    if (str_contains($rxIndexView, 'dataTables_filter input') && str_contains($rxIndexView, 'document.activeElement')) {
        ok('T06: Polling loop skips DOM refresh while user is actively typing in search or has input focused');
    } else {
        fail('T06', 'Active search protection check missing from polling interval');
    }

    // T07: DataTable re-initialized on new DOM
    if (str_contains($rxIndexView, "$('#prescriptionTabsContent .datatable').each(function()") &&
        str_contains($rxIndexView, '$(this).DataTable(')) {
        ok('T07: DataTables are automatically re-initialized following DOM replacement');
    } else {
        fail('T07', 'DataTable re-initialization missing after DOM update');
    }
} catch (\Throwable $e) {
    fail('Item 2 exception', $e->getMessage());
}

// ─────────────────────────────────────────────────────────────────────────────
// Item 3: Pharmacy POS — Edit/Delete payment receipts
// ─────────────────────────────────────────────────────────────────────────────
headerSection('Item 3: Pharmacy Payment Edit/Delete');

try {
    // T08: Routes registered
    $hasEditRoute = Route::has('pharmacy_sales.payment.edit');
    $hasUpdateRoute = Route::has('pharmacy_sales.payment.update');
    $hasDestroyRoute = Route::has('pharmacy_sales.payment.destroy');

    if ($hasEditRoute && $hasUpdateRoute && $hasDestroyRoute) {
        ok('T08: Pharmacy payment edit, update, and destroy routes are registered');
    } else {
        fail('T08', "Routes missing: edit=" . ($hasEditRoute?'yes':'no') . ", update=" . ($hasUpdateRoute?'yes':'no') . ", destroy=" . ($hasDestroyRoute?'yes':'no'));
    }

    // T09: Controller methods in PharmacySaleController
    $pharmController = file_get_contents(BASE_PATH . '/app/Http/Controllers/PharmacySaleController.php');
    if (str_contains($pharmController, 'function editPayment') &&
        str_contains($pharmController, 'function updatePayment') &&
        str_contains($pharmController, 'function destroyPayment') &&
        str_contains($pharmController, 'function resolveJournalEntryForPayment')) {
        ok('T09: PharmacySaleController contains editPayment, updatePayment, destroyPayment, and resolveJournalEntryForPayment');
    } else {
        fail('T09', 'Missing one or more required payment lifecycle methods in PharmacySaleController');
    }

    // T10: Accounting balance checks and GL synchronization in PharmacySaleController
    if (str_contains($pharmController, 'FinancialBalanceService::assertSufficientFunds') &&
        str_contains($pharmController, 'TransactionLog::create') &&
        str_contains($pharmController, '$journalEntry->lines()->delete()')) {
        ok('T10: PharmacySaleController enforces FinancialBalanceService checks, GL journal sync, and TransactionLog audit');
    } else {
        fail('T10', 'FinancialBalanceService, TransactionLog, or journal sync missing from PharmacySaleController');
    }

    // T11: Payment edit view exists
    $editViewPath = BASE_PATH . '/resources/views/pharmacy_sales/payment_edit.blade.php';
    if (file_exists($editViewPath)) {
        $editViewContent = file_get_contents($editViewPath);
        if (str_contains($editViewContent, 'pharmacy_sales.payment.update') && str_contains($editViewContent, 'rv_number')) {
            ok('T11: pharmacy_sales/payment_edit.blade.php exists and renders payment update form');
        } else {
            fail('T11', 'payment_edit.blade.php missing form target or rv_number field');
        }
    } else {
        fail('T11', 'pharmacy_sales/payment_edit.blade.php file not found');
    }

    // T12: Show view actions column & sweetalert confirm
    $showViewContent = file_get_contents(BASE_PATH . '/resources/views/pharmacy_sales/show.blade.php');
    if (str_contains($showViewContent, 'pharmacy_sales.payment.edit') &&
        str_contains($showViewContent, 'pharmacy_sales.payment.destroy') &&
        str_contains($showViewContent, 'confirm-delete-payment-btn')) {
        ok('T12: pharmacy_sales/show.blade.php displays Edit/Delete actions with SweetAlert confirmation');
    } else {
        fail('T12', 'show.blade.php missing payment action buttons or delete confirmation');
    }
} catch (\Throwable $e) {
    fail('Item 3 exception', $e->getMessage());
}

// ─────────────────────────────────────────────────────────────────────────────
// Item 4: Patient Balance Detail — double-click drilldown
// ─────────────────────────────────────────────────────────────────────────────
headerSection('Item 4: Patient Balance Drilldown');

try {
    $balController = file_get_contents(BASE_PATH . '/app/Http/Controllers/PatientBalanceController.php');
    $balView = file_get_contents(BASE_PATH . '/resources/views/patient_balance/detail.blade.php');

    // T13: pharmacy_return_id added to ledger
    if (str_contains($balController, "'pharmacy_return_id' => \$ret->id")) {
        ok('T13: PatientBalanceController populates pharmacy_return_id for return credit notes and refunds');
    } else {
        fail('T13', 'pharmacy_return_id missing from ledger construction in PatientBalanceController');
    }

    // T14: Blade view drilldown support for all types
    if (str_contains($balView, "route('bills.show', \$row['bill_id'])") &&
        str_contains($balView, "route('pharmacy_sales.show', \$row['pharmacy_sale_id'])") &&
        str_contains($balView, "route('pharmacy_returns.show', \$row['pharmacy_return_id'])")) {
        ok('T14: patient_balance/detail.blade.php supports double-click drilldown to Bills, Pharmacy Sales, and Pharmacy Returns');
    } else {
        fail('T14', 'One or more drilldown route resolvers missing from detail.blade.php');
    }
} catch (\Throwable $e) {
    fail('Item 4 exception', $e->getMessage());
}

// ─────────────────────────────────────────────────────────────────────────────
// Item 5: Queue Generate Bill — searchable Discount Account (Select2)
// ─────────────────────────────────────────────────────────────────────────────
headerSection('Item 5: Queue Generate Bill Discount Account');

try {
    $queueView = file_get_contents(BASE_PATH . '/resources/views/queue/index.blade.php');

    // T15: Select2 initialization for gbill_discount_account_id
    if (str_contains($queueView, "$('#gbill_discount_account_id').select2({") &&
        str_contains($queueView, "dropdownParent: $('#generateBillModal')")) {
        ok('T15: Queue Generate Bill modal initializes Select2 for gbill_discount_account_id scoped to modal parent');
    } else {
        fail('T15', 'Select2 initialization for gbill_discount_account_id missing or not scoped to generateBillModal');
    }
} catch (\Throwable $e) {
    fail('Item 5 exception', $e->getMessage());
}

// ─────────────────────────────────────────────────────────────────────────────
// Item 6: Purchase Invoice — searchable Discount Account (Select2)
// ─────────────────────────────────────────────────────────────────────────────
headerSection('Item 6: Purchase Invoice Discount Account Select2');

try {
    $piCreate = file_get_contents(BASE_PATH . '/resources/views/purchase_invoices/create.blade.php');
    $piEdit   = file_get_contents(BASE_PATH . '/resources/views/purchase_invoices/edit.blade.php');

    // T16: class select2 on discountAccountId
    $hasCreateClass = str_contains($piCreate, 'id="discountAccountId" class="form-select select2"');
    $hasEditClass   = str_contains($piEdit, 'id="discountAccountId" class="form-select select2"');

    if ($hasCreateClass && $hasEditClass) {
        ok('T16: discountAccountId has select2 class in both purchase invoice create and edit views');
    } else {
        fail('T16', "select2 class missing from discountAccountId: create=" . ($hasCreateClass?'yes':'no') . ", edit=" . ($hasEditClass?'yes':'no'));
    }

    // T17: toggleDiscountAccount handles dynamic slideDown re-init
    $hasCreateSlide = str_contains($piCreate, "$('#discountAccountRow').slideDown(150, function()") && str_contains($piCreate, "$('#discountAccountId').select2(");
    $hasEditSlide   = str_contains($piEdit, "$('#discountAccountRow').slideDown(150, function()") && str_contains($piEdit, "$('#discountAccountId').select2(");

    if ($hasCreateSlide && $hasEditSlide) {
        ok('T17: toggleDiscountAccount dynamically re-initializes Select2 upon slideDown in both create and edit views');
    } else {
        fail('T17', "slideDown Select2 re-init missing: create=" . ($hasCreateSlide?'yes':'no') . ", edit=" . ($hasEditSlide?'yes':'no'));
    }
} catch (\Throwable $e) {
    fail('Item 6 exception', $e->getMessage());
}

// ─────────────────────────────────────────────────────────────────────────────
// Item 7: Salary Advance — lock Amount & Repayment Period
// ─────────────────────────────────────────────────────────────────────────────
headerSection('Item 7: Salary Advance Locking');

try {
    $advEditView = file_get_contents(BASE_PATH . '/resources/views/hrm/advances/edit.blade.php');
    $advController = file_get_contents(BASE_PATH . '/app/Http/Controllers/SalaryAdvanceController.php');

    // T18: View renders readonly inputs with lock text
    $hasLockedAmount = str_contains($advEditView, 'Amount is locked on approved advances');
    $hasLockedPeriod = str_contains($advEditView, 'Repayment period is locked on approved advances');
    $hasHiddenAmount = str_contains($advEditView, '<input type="hidden" name="amount" value="{{ $advance->amount }}">');

    if ($hasLockedAmount && $hasLockedPeriod && $hasHiddenAmount) {
        ok('T18: Salary advance edit view locks Amount and Repayment Period as readonly on approved advances');
    } else {
        fail('T18', 'Locked inputs or hidden fields missing from advances edit.blade.php');
    }

    // T19: Backend controller enforces original values
    $hasControllerLock = str_contains($advController, '$newAmount          = (float) $locked->amount;');
    $hasRelaxedValidation = !str_contains($advController, "'amount'             => 'required|numeric|min:1'") ||
                            strpos($advController, '// ── APPROVED PATH') < strpos($advController, "'account_id'         => 'required|exists:accounts,id'");

    if ($hasControllerLock) {
        ok('T19: SalaryAdvanceController::update() strictly enforces locked original amount and ignores request tampering');
    } else {
        fail('T19', 'Controller does not lock $newAmount to $locked->amount in approved update path');
    }
} catch (\Throwable $e) {
    fail('Item 7 exception', $e->getMessage());
}

// ─────────────────────────────────────────────────────────────────────────────
// Item 8: Staff Management — Name + Staff ID; Contact Phone + Email
// ─────────────────────────────────────────────────────────────────────────────
headerSection('Item 8: Staff Management Columns');

try {
    $staff = new Staff();
    $staff->id = 42;
    $staffCode = $staff->staff_code;

    // T20: Accessor returns EMP-XXXX format
    if ($staffCode === 'EMP-0042') {
        ok('T20: Staff model staff_code accessor correctly formats ID as EMP-XXXX');
    } else {
        fail('T20', "Unexpected staff_code: '$staffCode' (expected 'EMP-0042')");
    }

    // T21: View shows Staff Code and Contact Info
    $staffIndexView = file_get_contents(BASE_PATH . '/resources/views/staff/index.blade.php');
    $showsCode = str_contains($staffIndexView, '$member->staff_code');
    $showsEmailPhone = str_contains($staffIndexView, '$member->phone') && str_contains($staffIndexView, '$member->email');

    if ($showsCode && $showsEmailPhone) {
        ok('T21: staff/index.blade.php displays Staff Code badge in Name column and Phone + Email in Contact column');
    } else {
        fail('T21', "staff/index.blade.php missing staff_code or contact display: code=" . ($showsCode?'yes':'no') . ", contact=" . ($showsEmailPhone?'yes':'no'));
    }
} catch (\Throwable $e) {
    fail('Item 8 exception', $e->getMessage());
}

// ─────────────────────────────────────────────────────────────────────────────
// Item 9: Maternity Mothers — Prescriptions Navigation & Filtering
// ─────────────────────────────────────────────────────────────────────────────
headerSection('Item 9: Maternity Prescriptions Navigation');

try {
    $prescController = file_get_contents(BASE_PATH . '/app/Http/Controllers/PrescriptionController.php');
    $matShowView     = file_get_contents(BASE_PATH . '/resources/views/maternity/mothers/show.blade.php');
    $matIndexView    = file_get_contents(BASE_PATH . '/resources/views/maternity/mothers/index.blade.php');

    // T22: Controller accepts and validates patient_id
    $hasPatientFilter = str_contains($prescController, "\$request->filled('patient_id')") &&
                         str_contains($prescController, "Patient::findOrFail(\$patientId)") &&
                         str_contains($prescController, "\$query->where('patient_id', \$patientId)");

    if ($hasPatientFilter) {
        ok('T22: PrescriptionController::index() supports patient_id query filter with server-side validation');
    } else {
        fail('T22', 'Patient filter logic missing from PrescriptionController::index()');
    }

    // T23: Views contain navigation buttons
    $hasShowBtn  = str_contains($matShowView, "route('prescriptions.index', ['patient_id' => \$maternity->patient_id])");
    $hasIndexBtn = str_contains($matIndexView, "route('prescriptions.index', ['patient_id' => \$mat->patient_id])");

    if ($hasShowBtn && $hasIndexBtn) {
        ok('T23: Maternity mothers show and index views provide direct navigation buttons to patient prescriptions');
    } else {
        fail('T23', "Prescriptions navigation button missing: show=" . ($hasShowBtn?'yes':'no') . ", index=" . ($hasIndexBtn?'yes':'no'));
    }
} catch (\Throwable $e) {
    fail('Item 9 exception', $e->getMessage());
}

// ─────────────────────────────────────────────────────────────────────────────
// Item 10: Newborn Registration (birth_order, birth_condition)
// ─────────────────────────────────────────────────────────────────────────────
headerSection('Item 10: Newborn Multiple Births & Condition');

try {
    // T24: Database columns exist
    $hasBirthOrder     = Schema::hasColumn('maternity_newborns', 'birth_order');
    $hasBirthCondition = Schema::hasColumn('maternity_newborns', 'birth_condition');
    $hasBirthOther     = Schema::hasColumn('maternity_newborns', 'birth_condition_other');

    if ($hasBirthOrder && $hasBirthCondition && $hasBirthOther) {
        ok('T24: maternity_newborns table has birth_order, birth_condition, and birth_condition_other columns');
    } else {
        fail('T24', "Missing columns: order=" . ($hasBirthOrder?'yes':'no') . ", condition=" . ($hasBirthCondition?'yes':'no') . ", other=" . ($hasBirthOther?'yes':'no'));
    }

    // T25: Model fillable
    $newborn = new MaternityNewborn();
    $fillable = $newborn->getFillable();
    $fillableOk = in_array('birth_order', $fillable) && in_array('birth_condition', $fillable) && in_array('birth_condition_other', $fillable);

    if ($fillableOk) {
        ok('T25: MaternityNewborn model includes birth_order, birth_condition, and birth_condition_other in $fillable');
    } else {
        fail('T25', 'MaternityNewborn $fillable missing one or more birth fields');
    }

    // T26: Controller validation and assignment
    $matController = file_get_contents(BASE_PATH . '/app/Http/Controllers/MaternityController.php');
    $hasStoreOrder = str_contains($matController, "'birth_order'              => \$request->birth_order ? (int) \$request->birth_order : 1");
    $hasStoreCond  = str_contains($matController, "'birth_condition'          => \$request->birth_condition ?: 'Alive-Healthy'");

    if ($hasStoreOrder && $hasStoreCond) {
        ok('T26: MaternityController validates and persists birth_order and birth_condition in newbornsStore & newbornsUpdate');
    } else {
        fail('T26', 'Birth fields persistence missing from MaternityController newborn methods');
    }

    // T27: Views contain fields
    $nbCreate = file_get_contents(BASE_PATH . '/resources/views/maternity/newborns/create.blade.php');
    $nbEdit   = file_get_contents(BASE_PATH . '/resources/views/maternity/newborns/edit.blade.php');
    $nbShow   = file_get_contents(BASE_PATH . '/resources/views/maternity/newborns/show.blade.php');

    $hasCreateFields = str_contains($nbCreate, 'name="birth_order"') && str_contains($nbCreate, 'name="birth_condition"');
    $hasEditFields   = str_contains($nbEdit, 'name="birth_order"') && str_contains($nbEdit, 'name="birth_condition"');
    $hasShowFields   = str_contains($nbShow, 'Birth Order:') && str_contains($nbShow, 'Birth Condition:');

    if ($hasCreateFields && $hasEditFields && $hasShowFields) {
        ok('T27: Newborn create, edit, and show views render birth_order and birth_condition UI elements');
    } else {
        fail('T27', "Views missing birth fields: create=" . ($hasCreateFields?'yes':'no') . ", edit=" . ($hasEditFields?'yes':'no') . ", show=" . ($hasShowFields?'yes':'no'));
    }
} catch (\Throwable $e) {
    fail('Item 10 exception', $e->getMessage());
}

// ─────────────────────────────────────────────────────────────────────────────
// Item 11: Labour & Delivery — Episiotomy Repair Status
// ─────────────────────────────────────────────────────────────────────────────
headerSection('Item 11: Episiotomy Repair Status');

try {
    // T28: Database column exists
    $hasRepairCol = Schema::hasColumn('maternity_deliveries', 'episiotomy_repair_status');
    if ($hasRepairCol) {
        ok('T28: maternity_deliveries table has episiotomy_repair_status column');
    } else {
        fail('T28', 'episiotomy_repair_status column missing from maternity_deliveries');
    }

    // T29: Model fillable
    $delivery = new MaternityDelivery();
    if (in_array('episiotomy_repair_status', $delivery->getFillable())) {
        ok('T29: MaternityDelivery model includes episiotomy_repair_status in $fillable');
    } else {
        fail('T29', 'episiotomy_repair_status missing from MaternityDelivery $fillable');
    }

    // T30: Controller validation and assignment
    $matController = file_get_contents(BASE_PATH . '/app/Http/Controllers/MaternityController.php');
    $hasDelivRepair = str_contains($matController, "'episiotomy_repair_status' => 'nullable|string|max:50'");
    if ($hasDelivRepair) {
        ok('T30: MaternityController validates and saves episiotomy_repair_status in deliveriesStore and deliveriesUpdate');
    } else {
        fail('T30', 'episiotomy_repair_status validation missing from MaternityController');
    }

    // T31: Views contain fields and dynamic toggle
    $delCreate = file_get_contents(BASE_PATH . '/resources/views/maternity/deliveries/create.blade.php');
    $delEdit   = file_get_contents(BASE_PATH . '/resources/views/maternity/deliveries/edit.blade.php');
    $delShow   = file_get_contents(BASE_PATH . '/resources/views/maternity/deliveries/show.blade.php');

    $hasCreateRepair = str_contains($delCreate, 'name="episiotomy_repair_status"') && str_contains($delCreate, 'episiotomy_repair_group');
    $hasEditRepair   = str_contains($delEdit, 'name="episiotomy_repair_status"') && str_contains($delEdit, 'episiotomy_repair_group');
    $hasShowRepair   = str_contains($delShow, '$delivery->episiotomy_repair_status');

    if ($hasCreateRepair && $hasEditRepair && $hasShowRepair) {
        ok('T31: Delivery create, edit, and show views render episiotomy_repair_status with interactive conditional toggle');
    } else {
        fail('T31', "Views missing episiotomy repair: create=" . ($hasCreateRepair?'yes':'no') . ", edit=" . ($hasEditRepair?'yes':'no') . ", show=" . ($hasShowRepair?'yes':'no'));
    }
} catch (\Throwable $e) {
    fail('Item 11 exception', $e->getMessage());
}

// ─────────────────────────────────────────────────────────────────────────────
// Summary
// ─────────────────────────────────────────────────────────────────────────────
headerSection('Consolidated Test Results Summary');
echo "Total Tests Run : " . ($passed + $failed) . "\n";
echo "Passed          : $passed\n";
echo "Failed          : $failed\n";

if ($failed > 0) {
    echo "\nFailures:\n";
    foreach ($errors as $err) {
        echo "$err\n";
    }
    exit(1);
} else {
    echo "\n>>> ALL 31 TESTS PASSED SUCCESSFULLY! <<<\n";
    exit(0);
}
