<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasTable('lab_reports')) {
            Schema::table('lab_reports', function (Blueprint $table) {
                if (!Schema::hasColumn('lab_reports', 'is_released')) {
                    $table->boolean('is_released')->default(true)->after('status');
                }
                if (!Schema::hasColumn('lab_reports', 'released_at')) {
                    $table->timestamp('released_at')->nullable()->after('is_released');
                }
                if (!Schema::hasColumn('lab_reports', 'released_by')) {
                    $table->unsignedBigInteger('released_by')->nullable()->after('released_at');
                }
            });

            // Set all existing historical reports to is_released = 1 so existing tests remain accessible
            \Illuminate\Support\Facades\DB::table('lab_reports')->update(['is_released' => true]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('lab_reports')) {
            Schema::table('lab_reports', function (Blueprint $table) {
                $cols = [];
                if (Schema::hasColumn('lab_reports', 'released_by')) $cols[] = 'released_by';
                if (Schema::hasColumn('lab_reports', 'released_at')) $cols[] = 'released_at';
                if (Schema::hasColumn('lab_reports', 'is_released')) $cols[] = 'is_released';
                if (!empty($cols)) {
                    $table->dropColumn($cols);
                }
            });
        }
    }
};
