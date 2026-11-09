<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payroll_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payroll_id')->constrained('payrolls')->onDelete('cascade');
            $table->string('transaction_number')->unique();
            $table->date('payment_date');
            $table->decimal('payment_amount', 12, 2);
            $table->decimal('remaining_balance', 12, 2);
            $table->string('payment_method');
            $table->foreignId('account_id')->nullable()->constrained('accounts')->onDelete('set null'); // source cash/bank account
            $table->foreignId('expense_account_id')->nullable()->constrained('accounts')->onDelete('set null'); // salary expense account
            $table->foreignId('created_by')->nullable()->constrained('users')->onDelete('set null');
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payroll_payments');
    }
};
