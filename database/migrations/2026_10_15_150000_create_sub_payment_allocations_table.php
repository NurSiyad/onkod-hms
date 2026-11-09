<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Creates sub_payment_allocations table to track explicit allocations
     * of one received payment across one or multiple subscription periods.
     * Safely migrates existing payment records into the allocation table.
     */
    public function up(): void
    {
        // 1. Make subscription_id nullable on sub_payments to support multi-period allocations
        Schema::table('sub_payments', function (Blueprint $table) {
            $table->foreignId('subscription_id')->nullable()->change();
        });

        // 2. Create sub_payment_allocations table
        Schema::create('sub_payment_allocations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payment_id')->constrained('sub_payments')->cascadeOnDelete();
            $table->foreignId('subscription_id')->constrained('sub_subscriptions')->cascadeOnDelete();
            $table->decimal('amount', 15, 2);
            $table->timestamps();

            $table->index('payment_id');
            $table->index('subscription_id');
        });

        // 3. Migrate any existing payment records into sub_payment_allocations
        $existing = DB::table('sub_payments')
            ->whereNotNull('subscription_id')
            ->select('id as payment_id', 'subscription_id', 'amount', 'created_at', 'updated_at')
            ->get();

        foreach ($existing as $row) {
            DB::table('sub_payment_allocations')->updateOrInsert(
                [
                    'payment_id'      => $row->payment_id,
                    'subscription_id' => $row->subscription_id,
                ],
                [
                    'amount'     => $row->amount,
                    'created_at' => $row->created_at ?? now(),
                    'updated_at' => $row->updated_at ?? now(),
                ]
            );
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sub_payment_allocations');

        Schema::table('sub_payments', function (Blueprint $table) {
            $table->foreignId('subscription_id')->nullable(false)->change();
        });
    }
};
