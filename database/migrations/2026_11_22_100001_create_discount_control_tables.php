<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Staff & Role Discount Limits (Individual staff or role limits)
        if (!Schema::hasTable('discount_role_limits')) {
            Schema::create('discount_role_limits', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('role_id')->nullable();
                $table->unsignedBigInteger('user_id')->nullable(); // Support individual staff authorization limit
                $table->decimal('max_discount_percent', 5, 2)->nullable();
                $table->decimal('max_discount_amount', 10, 2)->nullable();
                $table->boolean('is_active')->default(true);
                $table->unsignedBigInteger('created_by')->nullable();
                $table->unsignedBigInteger('updated_by')->nullable();
                $table->timestamps();

                $table->index('role_id');
                $table->index('user_id');
            });
        }

        // 2. Discount Requests (Four-Eyes & Approval State Machine)
        if (!Schema::hasTable('discount_requests')) {
            Schema::create('discount_requests', function (Blueprint $table) {
                $table->id();
                $table->string('request_number', 100)->unique();
                $table->unsignedBigInteger('bill_id')->nullable();
                $table->unsignedBigInteger('pharmacy_sale_id')->nullable();
                $table->unsignedBigInteger('requested_by');
                $table->unsignedBigInteger('approved_by')->nullable();
                $table->decimal('discount_amount', 10, 2);
                $table->decimal('discount_percent', 5, 2)->nullable();
                $table->unsignedBigInteger('discount_account_id')->nullable();
                $table->text('reason');
                $table->text('rejection_reason')->nullable();
                $table->enum('status', ['pending', 'approved', 'rejected', 'cancelled'])->default('pending');
                $table->timestamp('applied_at')->nullable();
                $table->timestamps();

                $table->index('status');
                $table->index('bill_id');
                $table->index('pharmacy_sale_id');
                $table->foreign('bill_id')->references('id')->on('bills')->onDelete('restrict');
                $table->foreign('pharmacy_sale_id')->references('id')->on('pharmacy_sales')->onDelete('restrict');
                $table->foreign('discount_account_id')->references('id')->on('accounts')->onDelete('restrict');
            });
        }

        // Add discount_account_id to bills if missing
        if (!Schema::hasColumn('bills', 'discount_account_id')) {
            Schema::table('bills', function (Blueprint $table) {
                $table->unsignedBigInteger('discount_account_id')->nullable()->after('discount');
                $table->foreign('discount_account_id')->references('id')->on('accounts')->onDelete('restrict');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('bills', 'discount_account_id')) {
            Schema::table('bills', function (Blueprint $table) {
                $table->dropForeign(['discount_account_id']);
                $table->dropColumn('discount_account_id');
            });
        }
        Schema::dropIfExists('discount_requests');
        Schema::dropIfExists('discount_role_limits');
    }
};
