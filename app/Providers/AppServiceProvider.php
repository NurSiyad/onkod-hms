<?php

namespace App\Providers;

use Illuminate\Pagination\Paginator;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Set Bootstrap 5 as the default pagination view (app uses Bootstrap 5, not Tailwind)
        Paginator::useBootstrapFive();

        // Register Accounting Observers for transactions
        \App\Models\Bill::created(function ($bill) {
            (new \App\Observers\AccountingObserver())->billCreated($bill);
        });
        \App\Models\Bill::updated(function ($bill) {
            (new \App\Observers\AccountingObserver())->billUpdated($bill);
        });
        \App\Models\Bill::deleted(function ($bill) {
            (new \App\Observers\AccountingObserver())->billDeleted($bill);
        });

        \App\Models\PharmacySale::deleted(function ($sale) {
            (new \App\Observers\AccountingObserver())->pharmacySaleDeleted($sale);
        });

        \App\Models\Expense::created(function ($expense) {
            (new \App\Observers\AccountingObserver())->expenseCreated($expense);
        });
        \App\Models\Expense::updated(function ($expense) {
            (new \App\Observers\AccountingObserver())->expenseUpdated($expense);
        });
        \App\Models\Expense::deleted(function ($expense) {
            (new \App\Observers\AccountingObserver())->expenseDeleted($expense);
        });

        \App\Models\Payroll::updated(function ($payroll) {
            (new \App\Observers\AccountingObserver())->payrollUpdated($payroll);
        });
        \App\Models\Payroll::deleted(function ($payroll) {
            (new \App\Observers\AccountingObserver())->payrollDeleted($payroll);
        });

        \App\Models\SalaryAdvance::updated(function ($advance) {
            (new \App\Observers\AccountingObserver())->salaryAdvanceUpdated($advance);
        });
        \App\Models\SalaryAdvance::deleted(function ($advance) {
            (new \App\Observers\AccountingObserver())->salaryAdvanceDeleted($advance);
        });

        \App\Models\FixedAsset::created(function ($asset) {
            (new \App\Observers\AccountingObserver())->fixedAssetCreated($asset);
        });
        \App\Models\FixedAsset::updated(function ($asset) {
            (new \App\Observers\AccountingObserver())->fixedAssetUpdated($asset);
        });
        \App\Models\FixedAsset::deleted(function ($asset) {
            (new \App\Observers\AccountingObserver())->fixedAssetDeleted($asset);
        });

        \App\Models\InvStockMovement::created(function ($movement) {
            (new \App\Observers\AccountingObserver())->stockMovementCreated($movement);
        });
        \App\Models\InvStockMovement::deleted(function ($movement) {
            (new \App\Observers\AccountingObserver())->stockMovementDeleted($movement);
        });
    }
}
