<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * List of document tables containing manual serial_number fields.
     */
    protected array $tables = [
        'bills',
        'purchase_requisitions',
        'purchase_orders',
        'goods_receipt_notes',
        'purchase_invoices',
        'vendor_payments',
        'pharmacy_sales',
        'inv_stock_requests',
        'inv_stock_transfers',
        'supplier_returns',
    ];

    /**
     * Run the migrations.
     * Safely converts all manual serial_number columns from unsigned integer/bigint to VARCHAR(100)
     * to support alphanumeric and symbol-based serial numbers (e.g. PV-001, PV#001, BIL-2026-001, GRN/001).
     * Preserves all existing numeric values and unique constraints without data loss.
     */
    public function up(): void
    {
        foreach ($this->tables as $table) {
            if (Schema::hasTable($table) && Schema::hasColumn($table, 'serial_number')) {
                DB::statement("ALTER TABLE `{$table}` MODIFY `serial_number` VARCHAR(100) NULL COMMENT 'Manual serial number supporting alphanumeric and symbols'");
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        foreach ($this->tables as $table) {
            if (Schema::hasTable($table) && Schema::hasColumn($table, 'serial_number')) {
                if ($table === 'supplier_returns') {
                    DB::statement("ALTER TABLE `{$table}` MODIFY `serial_number` INT UNSIGNED NULL");
                } else {
                    DB::statement("ALTER TABLE `{$table}` MODIFY `serial_number` BIGINT UNSIGNED NULL");
                }
            }
        }
    }
};
