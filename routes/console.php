<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

use App\Observers\AccountingObserver;
use App\Models\Bill;
use App\Models\PharmacySale;
use App\Models\Expense;
use App\Models\Payroll;
use App\Models\SalaryAdvance;
use App\Models\FixedAsset;
use App\Models\InvStockMovement;

Artisan::command('accounting:sync', function () {
    $this->info("Starting Accounting Integration Sync...");
    
    $observer = new AccountingObserver();

    // 1. Sync Bills
    $bills = Bill::all();
    $this->info("Scanning " . $bills->count() . " bills...");
    $billsPosted = 0;
    foreach ($bills as $bill) {
        $exists = \App\Models\ErpJournalEntry::where('source_module', 'billing')
            ->where('source_id', $bill->id)
            ->exists();
        if (!$exists) {
            $observer->billCreated($bill);
            $billsPosted++;
        }
    }
    $this->comment("Posted {$billsPosted} missing bill journal entries.");

    // 2. Sync Pharmacy Sales
    $sales = PharmacySale::all();
    $this->info("Scanning " . $sales->count() . " pharmacy sales...");
    $salesPosted = 0;
    foreach ($sales as $sale) {
        $exists = \App\Models\ErpJournalEntry::where('source_module', 'pharmacy')
            ->where('source_id', $sale->id)
            ->exists();
        if (!$exists) {
            $observer->pharmacySaleCreated($sale);
            $salesPosted++;
        }
    }
    $this->comment("Posted {$salesPosted} missing pharmacy sale journal entries.");

    // 3. Sync Expenses
    $expenses = Expense::all();
    $this->info("Scanning " . $expenses->count() . " expenses...");
    $expensesPosted = 0;
    foreach ($expenses as $expense) {
        $exists = \App\Models\ErpJournalEntry::where('source_module', 'expense')
            ->where('source_id', $expense->id)
            ->exists();
        if (!$exists) {
            $observer->expenseCreated($expense);
            $expensesPosted++;
        }
    }
    $this->comment("Posted {$expensesPosted} missing expense journal entries.");

    // 4. Sync Payrolls
    $payrolls = Payroll::where('status', 'paid')->get();
    $this->info("Scanning " . $payrolls->count() . " paid payrolls...");
    $payrollsPosted = 0;
    foreach ($payrolls as $payroll) {
        $exists = \App\Models\ErpJournalEntry::where('source_module', 'payroll')
            ->where('source_id', $payroll->id)
            ->exists();
        if (!$exists) {
            $observer->payrollUpdated($payroll);
            $payrollsPosted++;
        }
    }
    $this->comment("Posted {$payrollsPosted} missing payroll journal entries.");

    // 5. Sync Salary Advances
    $advances = SalaryAdvance::where('status', 'approved')->get();
    $this->info("Scanning " . $advances->count() . " approved salary advances...");
    $advancesPosted = 0;
    foreach ($advances as $advance) {
        $exists = \App\Models\ErpJournalEntry::where('source_module', 'salary_advance')
            ->where('source_id', $advance->id)
            ->exists();
        if (!$exists) {
            $observer->salaryAdvanceUpdated($advance);
            $advancesPosted++;
        }
    }
    $this->comment("Posted {$advancesPosted} missing salary advance journal entries.");

    // 6. Sync Fixed Assets
    $assets = FixedAsset::all();
    $this->info("Scanning " . $assets->count() . " fixed assets...");
    $assetsPosted = 0;
    foreach ($assets as $asset) {
        $exists = \App\Models\ErpJournalEntry::where('source_module', 'fixed_assets_purchase')
            ->where('source_id', $asset->id)
            ->exists();
        if (!$exists) {
            $observer->fixedAssetCreated($asset);
            $assetsPosted++;
        }
    }
    $this->comment("Posted {$assetsPosted} missing fixed asset journal entries.");

    // 7. Sync Stock Movements
    $movements = InvStockMovement::all();
    $this->info("Scanning " . $movements->count() . " stock movements...");
    $movementsPosted = 0;
    foreach ($movements as $movement) {
        $exists = \App\Models\ErpJournalEntry::where('source_module', 'inventory_adjustment')
            ->where('source_id', $movement->id)
            ->exists();
        if (!$exists) {
            $observer->stockMovementCreated($movement);
            $movementsPosted++;
        }
    }
    $this->comment("Posted {$movementsPosted} missing stock movement journal entries.");

    $this->info("Accounting Integration Sync Completed Successfully!");
})->purpose('Scan and sync missing double-entry journal postings for all transactions');
