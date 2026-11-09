<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Add card_fee and account_id to appointments
        Schema::table('appointments', function (Blueprint $table) {
            $table->decimal('card_fee', 10, 2)->default(0)->after('notes');
            $table->foreignId('account_id')->nullable()->constrained('accounts')->onDelete('set null')->after('card_fee');
            // Make time_slot nullable
            $table->time('time_slot')->nullable()->change();
        });

        // Add cost and average_cost to medicines
        Schema::table('medicines', function (Blueprint $table) {
            $table->decimal('cost', 10, 2)->default(0)->after('price')->comment('Purchase/cost price');
            $table->decimal('average_cost', 10, 2)->default(0)->after('cost')->comment('Average cost (auto-calculated)');
        });

        // Add status to lab_tests if not present
        // (already added in create_lab_tests_table, so skip)
    }

    public function down(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            $table->dropForeign(['account_id']);
            $table->dropColumn(['card_fee', 'account_id']);
        });

        Schema::table('medicines', function (Blueprint $table) {
            $table->dropColumn(['cost', 'average_cost']);
        });
    }
};
