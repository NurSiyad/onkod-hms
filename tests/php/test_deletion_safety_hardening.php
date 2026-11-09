<?php
/**
 * Test Suite: Master Data Deletion Safety Hardening (Stage 1)
 *
 * Verifies deletion protection guards and regression resistance for all 10 target entities:
 * 1. users (UserController)
 * 2. medicines (MedicineController)
 * 3. wards (WardController)
 * 4. beds (BedController)
 * 5. shifts (ShiftController)
 * 6. ambulance_drivers (AmbulanceDriverController)
 * 7. fixed_assets (AssetController)
 * 8. accounts (AccountController)
 * 9. units (UnitController)
 * 10. fin_cost_centers (CostCenterController)
 */

$basePath = realpath(__DIR__ . '/../../');
$controllersPath = $basePath . '/app/Http/Controllers';

$totalPassed = 0;
$totalFailed = 0;

function assertCondition(bool $cond, string $message): void {
    global $totalPassed, $totalFailed;
    if ($cond) {
        echo "  [PASS] $message\n";
        $totalPassed++;
    } else {
        echo "  [FAIL] $message\n";
        $totalFailed++;
    }
}

echo "=== HMS Master Data Deletion Safety Hardening Test Suite ===\n\n";

// -------------------------------------------------------------
// 1. Entity: users (UserController & User Model)
// -------------------------------------------------------------
echo "Testing 1. users (UserController & User Model)...\n";
$userCtrl = file_get_contents($controllersPath . '/UserController.php');
$userModel = file_get_contents($basePath . '/app/Models/User.php');

assertCondition(strpos($userCtrl, 'You cannot delete your own account.') !== false, 'Self-deletion protection preserved');
assertCondition(strpos($userCtrl, 'The Root Administrator account cannot be deleted.') !== false, 'Root Admin protection preserved');
assertCondition(strpos($userCtrl, 'canDeleteUser($user)') !== false, 'Hierarchy role enforcement preserved');
assertCondition(strpos($userCtrl, '$user->hasHistoricalActivity()') !== false, 'Historical activity check invoked before user deletion');
assertCondition(strpos($userModel, 'function hasHistoricalActivity') !== false, 'User model contains centralized hasHistoricalActivity method');
assertCondition(strpos($userModel, 'AuditLog::where(\'user_id\', $uid)->exists()') !== false, 'Audit log check included in user activity verification');
assertCondition(strpos($userModel, 'erp_journal_entries') !== false, 'ERP journal entry creation check included in user activity verification');
assertCondition(strpos($userModel, 'expenses') !== false, 'Expense recording check included in user activity verification');
assertCondition(strpos($userModel, 'pharmacy_sales') !== false, 'Pharmacy sales activity check included in user activity verification');
assertCondition(strpos($userModel, 'lab_reports') !== false, 'Lab report generation check included in user activity verification');
assertCondition(strpos($userCtrl, 'The linked staff member has recorded clinical, appointment, or payroll history.') !== false, 'Linked staff clinical/payroll history guard added');
assertCondition(strpos($userCtrl, '$user->delete();') !== false, 'Unused user remains eligible for permanent deletion');

// -------------------------------------------------------------
// 2. Entity: medicines (MedicineController)
// -------------------------------------------------------------
echo "\nTesting 2. medicines (MedicineController)...\n";
$medCtrl = file_get_contents($controllersPath . '/MedicineController.php');

assertCondition(strpos($medCtrl, 'PharmacySaleItem::where(\'medicine_id\', $medicine->id)->exists()') !== false, 'Pharmacy sale items check preserved');
assertCondition(strpos($medCtrl, 'PrescriptionItem::where(\'medicine_id\', $medicine->id)->exists()') !== false, 'Prescription items check added');
assertCondition(strpos($medCtrl, 'pharmacy_return_items') !== false, 'Pharmacy return records check added');
assertCondition(strpos($medCtrl, 'purchase_order_items') !== false, 'Purchase order items check added');
assertCondition(strpos($medCtrl, 'purchase_invoice_items') !== false, 'Purchase invoice items check added');
assertCondition(strpos($medCtrl, 'purchase_requisitions') !== false, 'Purchase requisitions check added');
assertCondition(strpos($medCtrl, 'medication_schedules') !== false, 'Medication schedules check added');
assertCondition(strpos($medCtrl, 'supplier_returns') !== false, 'Supplier returns check added');
assertCondition(strpos($medCtrl, 'inv_warehouse_stocks') !== false, 'Linked inventory active stock check added');
assertCondition(strpos($medCtrl, 'inv_stock_movements') !== false, 'Linked inventory stock movement check added');
assertCondition(strpos($medCtrl, '$medicine->delete();') !== false, 'Genuinely unused medicine remains deletable');

// -------------------------------------------------------------
// 3. Entity: wards (WardController)
// -------------------------------------------------------------
echo "\nTesting 3. wards (WardController)...\n";
$wardCtrl = file_get_contents($controllersPath . '/WardController.php');

assertCondition(strpos($wardCtrl, '$ward->beds()->exists()') !== false, 'Beds presence check preserved');
assertCondition(strpos($wardCtrl, 'Admission::where(\'ward_id\', $ward->id)->exists()') !== false, 'Historical admission records check added');
assertCondition(strpos($wardCtrl, '$ward->delete();') !== false, 'Unused ward without beds and without admission history remains deletable');

// -------------------------------------------------------------
// 4. Entity: beds (BedController)
// -------------------------------------------------------------
echo "\nTesting 4. beds (BedController)...\n";
$bedCtrl = file_get_contents($controllersPath . '/BedController.php');

assertCondition(strpos($bedCtrl, '$bed->status === \'occupied\'') !== false, 'Current occupied status check preserved');
assertCondition(strpos($bedCtrl, 'Admission::where(\'bed_id\', $bed->id)->exists()') !== false, 'Historical admission records check added');
assertCondition(strpos($bedCtrl, '$this->syncWardBedCount($wardId);') !== false, 'Ward available bed count sync preserved');
assertCondition(strpos($bedCtrl, '$bed->delete();') !== false, 'Unused bed with no admission history remains deletable');

// -------------------------------------------------------------
// 5. Entity: shifts (ShiftController)
// -------------------------------------------------------------
echo "\nTesting 5. shifts (ShiftController)...\n";
$shiftCtrl = file_get_contents($controllersPath . '/ShiftController.php');

assertCondition(strpos($shiftCtrl, '$shift->staff()->exists()') !== false, 'Current staff assignment check preserved');
assertCondition(strpos($shiftCtrl, 'attendances') !== false && strpos($shiftCtrl, 'shift_id') !== false, 'Attendance records reference check added');
assertCondition(strpos($shiftCtrl, '$shift->delete();') !== false, 'Unused shift remains deletable');

// -------------------------------------------------------------
// 6. Entity: ambulance_drivers (AmbulanceDriverController)
// -------------------------------------------------------------
echo "\nTesting 6. ambulance_drivers (AmbulanceDriverController)...\n";
$drvCtrl = file_get_contents($controllersPath . '/AmbulanceDriverController.php');

assertCondition(strpos($drvCtrl, 'ambulance_trips') !== false, 'Ambulance trips check added (prevents cascade data loss)');
assertCondition(strpos($drvCtrl, 'ambulance_requests') !== false, 'Ambulance dispatch requests check added');
assertCondition(strpos($drvCtrl, 'ambulances') !== false, 'Assigned ambulance vehicle check added');
assertCondition(strpos($drvCtrl, 'AuditLog::create([') !== false, 'Driver delete audit log preserved');
assertCondition(strpos($drvCtrl, '$driver->delete();') !== false, 'Unused driver with no trips or requests remains deletable');

// -------------------------------------------------------------
// 7. Entity: fixed_assets (AssetController) — HIGH PRIORITY
// -------------------------------------------------------------
echo "\nTesting 7. fixed_assets (AssetController)...\n";
$assetCtrl = file_get_contents($controllersPath . '/AssetController.php');

assertCondition(strpos($assetCtrl, 'assets.delete') !== false, 'Permission check preserved');
assertCondition(strpos($assetCtrl, 'in_array($asset->status, [\'in_use\', \'under_maintenance\'])') !== false, 'Active status check preserved');
// Verify destructive cascade delete calls were ELIMINATED
assertCondition(strpos($assetCtrl, '\DB::table(\'fixed_asset_depreciations\')->where(\'asset_id\', $asset->id)->delete()') === false, 'CASCADE delete of depreciations eliminated');
assertCondition(strpos($assetCtrl, '\DB::table(\'fixed_asset_transfers\')->where(\'asset_id\', $asset->id)->delete()') === false, 'CASCADE delete of transfers eliminated');
assertCondition(strpos($assetCtrl, '\DB::table(\'fixed_asset_maintenances\')->where(\'asset_id\', $asset->id)->delete()') === false, 'CASCADE delete of maintenances eliminated');
assertCondition(strpos($assetCtrl, '\DB::table(\'fixed_asset_disposals\')->where(\'asset_id\', $asset->id)->delete()') === false, 'CASCADE delete of disposals eliminated');
assertCondition(strpos($assetCtrl, '\DB::table(\'fixed_asset_assignments\')->where(\'asset_id\', $asset->id)->delete()') === false, 'CASCADE delete of assignments eliminated');
// Verify non-destructive protection guards were ADDED
assertCondition(strpos($assetCtrl, '$asset->depreciations()->exists()') !== false, 'Depreciation history guard added');
assertCondition(strpos($assetCtrl, '$asset->transfers()->exists()') !== false, 'Transfer history guard added');
assertCondition(strpos($assetCtrl, '$asset->maintenances()->exists()') !== false, 'Maintenance history guard added');
assertCondition(strpos($assetCtrl, '$asset->disposal()->exists()') !== false, 'Disposal history guard added');
assertCondition(strpos($assetCtrl, '$asset->assignments()->exists()') !== false, 'Assignment history guard added');
assertCondition(strpos($assetCtrl, '$fixedAssetSourceModules') !== false && strpos($assetCtrl, 'fixed_assets_purchase') !== false, 'ERP journal entries link guard covers fixed_assets_purchase and all supported modules');
assertCondition(strpos($assetCtrl, '\DB::transaction(function() use ($asset) {') !== false, 'Safe DB transaction wrapper used for deletion');
assertCondition(strpos($assetCtrl, '$asset->delete();') !== false, 'Genuinely unused asset with zero history remains deletable');

// -------------------------------------------------------------
// 8. Entity: accounts (AccountController)
// -------------------------------------------------------------
echo "\nTesting 8. accounts (AccountController)...\n";
$acctCtrl = file_get_contents($controllersPath . '/AccountController.php');

assertCondition(strpos($acctCtrl, '$account->transactions()->exists()') !== false, 'Legacy transactions check preserved');
assertCondition(strpos($acctCtrl, 'ErpJournalLine::where(\'account_id\', $account->id)->exists()') !== false, 'ERP journal lines check added');
assertCondition(strpos($acctCtrl, 'bills') !== false, 'Billing references check added');
assertCondition(strpos($acctCtrl, 'expenses') !== false, 'Expenses control accounts check added');
assertCondition(strpos($acctCtrl, 'pharmacy_sales') !== false, 'Pharmacy sales account check added');
assertCondition(strpos($acctCtrl, 'fixed_asset_categories') !== false, 'Fixed asset control account check added');
assertCondition(strpos($acctCtrl, 'purchase_invoices') !== false, 'Purchase invoices control account check added');
assertCondition(strpos($acctCtrl, 'vendor_payments') !== false, 'Vendor payments control account check added');
assertCondition(strpos($acctCtrl, 'payrolls') !== false, 'Payroll control account check added');
assertCondition(strpos($acctCtrl, 'salary_advances') !== false, 'Salary advance control account check added');
assertCondition(strpos($acctCtrl, '\DB::transaction(function () use ($account)') !== false, 'Safe DB transaction wrapper used for deletion');
assertCondition(strpos($acctCtrl, '$account->delete();') !== false, 'Unused account remains deletable');

// -------------------------------------------------------------
// 9. Entity: units (UnitController)
// -------------------------------------------------------------
echo "\nTesting 9. units (UnitController)...\n";
$unitCtrl = file_get_contents($controllersPath . '/UnitController.php');

assertCondition(strpos($unitCtrl, '$unit->medicines()->count() > 0') !== false, 'Medicine unit assignment check preserved');
assertCondition(strpos($unitCtrl, 'InvItem::where(\'unit_id\', $unit->id)->exists()') !== false, 'Inventory items unit assignment check added');
assertCondition(strpos($unitCtrl, '$unit->delete();') !== false, 'Unused unit remains deletable');

// -------------------------------------------------------------
// 10. Entity: fin_cost_centers (CostCenterController)
// -------------------------------------------------------------
echo "\nTesting 10. fin_cost_centers (CostCenterController)...\n";
$costCtrl = file_get_contents($controllersPath . '/CostCenterController.php');

assertCondition(strpos($costCtrl, 'finance.cost_center.delete') !== false, 'Permission check preserved');
assertCondition(strpos($costCtrl, '$costCenter->is_system') !== false, 'System cost centers protection preserved');
assertCondition(strpos($costCtrl, 'CostCenter::where(\'parent_id\', $costCenter->id)->exists()') !== false, 'Child cost centers existence check added');
assertCondition(strpos($costCtrl, 'ErpJournalLine::where(\'cost_center_id\', $costCenter->id)->exists()') !== false, 'ERP journal lines attribution check added');
assertCondition(strpos($costCtrl, 'fin_budgets') !== false, 'Budget references check added');
assertCondition(strpos($costCtrl, '$costCenter->delete();') !== false, 'Unused non-system cost center remains deletable');

// -------------------------------------------------------------
// 11. Regression Protection Checks
// -------------------------------------------------------------
echo "\nTesting 11. Regression Protection Checks...\n";
$patientModel = file_get_contents($basePath . '/app/Models/Patient.php');
assertCondition(strpos($patientModel, 'hasMeaningfulHistory') !== false, 'Patient ID reuse meaningful history guard intact');

$staffCtrl = file_get_contents($controllersPath . '/StaffController.php');
assertCondition(strpos($staffCtrl, '$staff->appointments()->exists()') !== false, 'Staff appointment guard intact');
assertCondition(strpos($staffCtrl, '$staff->prescriptions()->exists()') !== false, 'Staff prescription guard intact');
assertCondition(strpos($staffCtrl, 'Payroll::where(\'staff_id\'') !== false, 'Staff payroll guard intact');

// -------------------------------------------------------------
// 12. Stage 1B Targeted Deletion Safety Corrections
// -------------------------------------------------------------
echo "\nTesting 12. Stage 1B Targeted Corrections...\n";

// A. ErpCoaController protections & transaction purge elimination
$erpCoaCtrl = file_get_contents($controllersPath . '/ErpCoaController.php');
assertCondition(strpos($erpCoaCtrl, '$account->transactions()->delete()') === false, 'Scope A: Destructive $account->transactions()->delete() ELIMINATED from ErpCoaController');
assertCondition(strpos($erpCoaCtrl, '$account->transactions()->exists()') !== false, 'Scope A: Legacy transactions check protects account deletion in ErpCoaController');
assertCondition(strpos($erpCoaCtrl, 'ErpJournalLine::where(\'account_id\', $account->id)->exists()') !== false, 'Scope A: ERP journal lines check protects account deletion in ErpCoaController');
assertCondition(strpos($erpCoaCtrl, 'bills') !== false, 'Scope A: Bills check protects account deletion in ErpCoaController');
assertCondition(strpos($erpCoaCtrl, 'expenses') !== false, 'Scope A: Expenses check protects account deletion in ErpCoaController');
assertCondition(strpos($erpCoaCtrl, 'pharmacy_sales') !== false, 'Scope A: Pharmacy sales check protects account deletion in ErpCoaController');
assertCondition(strpos($erpCoaCtrl, 'purchase_invoices') !== false, 'Scope A: Purchase invoices check protects account deletion in ErpCoaController');
assertCondition(strpos($erpCoaCtrl, 'payrolls') !== false, 'Scope A: Payroll check protects account deletion in ErpCoaController');
assertCondition(strpos($erpCoaCtrl, 'DB::transaction') !== false, 'Scope A: ErpCoaController deletion wrapped in DB transaction');

// B. DoctorController linked user protection
$doctorCtrl = file_get_contents($controllersPath . '/DoctorController.php');
assertCondition(strpos($doctorCtrl, '$user?->delete()') === false, 'Scope B1: Unguarded $user?->delete() ELIMINATED from DoctorController');
assertCondition(strpos($doctorCtrl, '$doctor->update([\'user_id\' => null])') !== false, 'Scope B1: Doctor user_id decoupled before deletion to prevent CASCADE');
assertCondition(strpos($doctorCtrl, '$user->hasHistoricalActivity()') !== false, 'Scope B1: Linked user activity verified before deletion in DoctorController');
assertCondition(strpos($doctorCtrl, '$user->update([\'status\' => 0])') !== false, 'Scope B1: Active user deactivated instead of deleted in DoctorController');

// C. StaffController linked user protection & portal access revocation
assertCondition(strpos($staffCtrl, '$staff->user->delete();') === false, 'Scope B2/B3: Unguarded $staff->user->delete() ELIMINATED from StaffController');
assertCondition(strpos($staffCtrl, '$staff->update([\'user_id\' => null])') !== false, 'Scope B2: Staff user_id decoupled before deletion to prevent CASCADE');
assertCondition(strpos($staffCtrl, '$user->hasHistoricalActivity()') !== false, 'Scope B2: Linked user activity verified before deletion in StaffController');
assertCondition(strpos($staffCtrl, '$user->update([\'status\' => 0])') !== false, 'Scope B2: Active user deactivated instead of deleted in StaffController');
assertCondition(strpos($staffCtrl, '$staff->user->update([\'status\' => 0])') !== false, 'Scope B3: Portal access revocation deactivates user without deleting record');

// D. AccountingObserver fixed asset journal deletion elimination
$acctObserver = file_get_contents($basePath . '/app/Observers/AccountingObserver.php');
assertCondition(strpos($acctObserver, 'deleteSourceEntries(\'fixed_assets_purchase\'') === false, 'Scope C: Observer journal deletion ELIMINATED in fixedAssetDeleted');

// E. User Model comprehensive inbound FK coverage
assertCondition(strpos($userModel, 'purchase_orders') !== false, 'Scope D: User activity checks purchase_orders');
assertCondition(strpos($userModel, 'purchase_invoices') !== false, 'Scope D: User activity checks purchase_invoices');
assertCondition(strpos($userModel, 'goods_receipt_notes') !== false, 'Scope D: User activity checks goods_receipt_notes');
assertCondition(strpos($userModel, 'inv_stock_movements') !== false, 'Scope D: User activity checks inv_stock_movements');
assertCondition(strpos($userModel, 'fixed_assets') !== false, 'Scope D: User activity checks fixed_assets');
assertCondition(strpos($userModel, 'maternities') !== false, 'Scope D: User activity checks maternities');
assertCondition(strpos($userModel, 'sub_payments') !== false, 'Scope D: User activity checks sub_payments');

echo "\n-------------------------------------------------------------\n";
echo "Total tests: " . ($totalPassed + $totalFailed) . " | Passed: $totalPassed | Failed: $totalFailed\n";
echo "-------------------------------------------------------------\n";

if ($totalFailed > 0) {
    exit(1);
}
exit(0);
