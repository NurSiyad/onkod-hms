<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fixed_asset_categories', function (Blueprint $table) {
            if (!Schema::hasColumn('fixed_asset_categories', 'payment_account_id')) {
                $table->foreignId('payment_account_id')
                      ->nullable()
                      ->after('depreciation_expense_account_id')
                      ->constrained('accounts')
                      ->onDelete('set null');
            }
        });
    }

    public function down(): void
    {
        Schema::table('fixed_asset_categories', function (Blueprint $table) {
            if (Schema::hasColumn('fixed_asset_categories', 'payment_account_id')) {
                $table->dropForeign(['payment_account_id']);
                $table->dropColumn('payment_account_id');
            }
        });
    }
};
