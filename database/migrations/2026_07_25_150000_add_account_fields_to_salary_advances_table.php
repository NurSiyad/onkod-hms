<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('salary_advances', function (Blueprint $table) {
            if (!Schema::hasColumn('salary_advances', 'account_id')) {
                $table->unsignedBigInteger('account_id')->nullable()->after('notes')
                      ->comment('Source account (Cash/Bank/E-Dahab) for the advance payout – Credit side');
            }
            if (!Schema::hasColumn('salary_advances', 'advance_account_id')) {
                $table->unsignedBigInteger('advance_account_id')->nullable()->after('account_id')
                      ->comment('Advance receivable asset account (Employee Salary Advance) – Debit side');
            }
        });
    }

    public function down(): void
    {
        Schema::table('salary_advances', function (Blueprint $table) {
            $table->dropColumn(['account_id', 'advance_account_id']);
        });
    }
};
