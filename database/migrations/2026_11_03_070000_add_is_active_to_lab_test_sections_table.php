<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Adds an is_active boolean column to lab_test_sections with a default of true.
     * All existing sections automatically remain active.
     */
    public function up(): void
    {
        Schema::table('lab_test_sections', function (Blueprint $table) {
            $table->boolean('is_active')->default(true)->after('sort_order');
            $table->index(['lab_test_id', 'is_active'], 'idx_lts_lab_test_active');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('lab_test_sections', function (Blueprint $table) {
            $table->dropIndex('idx_lts_lab_test_active');
            $table->dropColumn('is_active');
        });
    }
};
