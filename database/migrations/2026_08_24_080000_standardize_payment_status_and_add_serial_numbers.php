<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Alter payment_status column in bills table to allow 'unpaid'
        DB::statement("ALTER TABLE `bills` MODIFY `payment_status` VARCHAR(50) NOT NULL DEFAULT 'unpaid'");

        // 2. Standardize payment status in bills (non-destructive update)
        DB::table('bills')->where('payment_status', 'pending')->update(['payment_status' => 'unpaid']);

        // 3. Add serial_number column and unique index to all 9 relevant document tables
        $tables = [
            'bills',
            'purchase_requisitions',
            'purchase_orders',
            'goods_receipt_notes',
            'purchase_invoices',
            'vendor_payments',
            'pharmacy_sales',
            'inv_stock_requests',
            'inv_stock_transfers',
        ];

        foreach ($tables as $table) {
            if (Schema::hasTable($table) && !Schema::hasColumn($table, 'serial_number')) {
                Schema::table($table, function (Blueprint $t) use ($table) {
                    $t->unsignedBigInteger('serial_number')->nullable()->after('id');
                    $t->unique('serial_number', "{$table}_serial_number_unique");
                });
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $tables = [
            'bills',
            'purchase_requisitions',
            'purchase_orders',
            'goods_receipt_notes',
            'purchase_invoices',
            'vendor_payments',
            'pharmacy_sales',
            'inv_stock_requests',
            'inv_stock_transfers',
        ];

        foreach ($tables as $table) {
            if (Schema::hasTable($table) && Schema::hasColumn($table, 'serial_number')) {
                Schema::table($table, function (Blueprint $t) use ($table) {
                    $t->dropUnique("{$table}_serial_number_unique");
                    $t->dropColumn('serial_number');
                });
            }
        }

        DB::table('bills')->where('payment_status', 'unpaid')->update(['payment_status' => 'pending']);
        DB::statement("ALTER TABLE `bills` MODIFY `payment_status` ENUM('pending','partial','paid') NOT NULL DEFAULT 'pending'");
    }
};
