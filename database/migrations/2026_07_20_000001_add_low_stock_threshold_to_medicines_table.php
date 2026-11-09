<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add configurable low_stock_threshold to medicines table.
     * Default of 10 preserves the existing hardcoded behaviour.
     */
    public function up(): void
    {
        Schema::table('medicines', function (Blueprint $table) {
            $table->integer('low_stock_threshold')->default(10)->after('stock')
                  ->comment('Show Low Stock warning when stock reaches or falls below this value');
        });
    }

    public function down(): void
    {
        Schema::table('medicines', function (Blueprint $table) {
            $table->dropColumn('low_stock_threshold');
        });
    }
};
