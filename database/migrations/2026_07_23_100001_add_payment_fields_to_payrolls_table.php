<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payrolls', function (Blueprint $table) {
            // Track how much has been paid so far (supports partial payments)
            $table->decimal('paid_amount', 12, 2)->default(0)->after('net_salary');
            // Remaining outstanding balance
            $table->decimal('balance_due', 12, 2)->default(0)->after('paid_amount');
            // Salary Expense GL account (for journal debit side)
            $table->foreignId('expense_account_id')->nullable()->constrained('accounts')->onDelete('set null')->after('account_id');
        });

        // Backfill existing records
        // paid payrolls: paid_amount = net_salary, balance_due = 0
        DB::statement("UPDATE payrolls SET paid_amount = net_salary, balance_due = 0 WHERE status = 'paid'");
        // processed/draft payrolls: paid_amount = 0, balance_due = net_salary
        DB::statement("UPDATE payrolls SET paid_amount = 0, balance_due = net_salary WHERE status != 'paid'");
    }

    public function down(): void
    {
        Schema::table('payrolls', function (Blueprint $table) {
            $table->dropForeign(['expense_account_id']);
            $table->dropColumn(['paid_amount', 'balance_due', 'expense_account_id']);
        });
    }
};
