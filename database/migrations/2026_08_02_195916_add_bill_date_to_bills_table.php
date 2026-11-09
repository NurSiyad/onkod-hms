<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bills', function (Blueprint $table) {
            // Add bill_date column: the user-selectable transaction date
            // This is distinct from created_at (system timestamp)
            $table->date('bill_date')->nullable()->after('bill_number');
        });

        // Backfill existing bills: set bill_date = DATE(created_at)
        DB::statement("UPDATE bills SET bill_date = DATE(created_at) WHERE bill_date IS NULL");
    }

    public function down(): void
    {
        Schema::table('bills', function (Blueprint $table) {
            $table->dropColumn('bill_date');
        });
    }
};
