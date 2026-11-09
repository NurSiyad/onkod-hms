<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Adds pv_serial_number as an independent, nullable, unique field on payroll_payments.
     * This is the Payment Voucher serial number manually entered by the administrator.
     * It is completely separate from transaction_number, payroll_id, and accounting references.
     */
    public function up(): void
    {
        Schema::table('payroll_payments', function (Blueprint $table) {
            $table->string('pv_serial_number', 100)
                  ->nullable()
                  ->unique()
                  ->after('notes')
                  ->comment('Optional Payment Voucher serial number, manually entered by admin. Independent of transaction_number.');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('payroll_payments', function (Blueprint $table) {
            $table->dropUnique(['pv_serial_number']);
            $table->dropColumn('pv_serial_number');
        });
    }
};
