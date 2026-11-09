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
        if (Schema::hasTable('lab_test_components')) {
            Schema::table('lab_test_components', function (Blueprint $table) {
                if (!Schema::hasColumn('lab_test_components', 'section')) {
                    $table->string('section', 100)->nullable()->after('lab_test_id');
                    $table->index(['lab_test_id', 'section'], 'idx_ltc_lab_test_section');
                }
            });
        }

        if (Schema::hasTable('lab_report_component_results')) {
            Schema::table('lab_report_component_results', function (Blueprint $table) {
                if (!Schema::hasColumn('lab_report_component_results', 'section')) {
                    $table->string('section', 100)->nullable()->after('component_code');
                    $table->index(['lab_report_id', 'section'], 'idx_lrcr_lab_report_section');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('lab_test_components')) {
            Schema::table('lab_test_components', function (Blueprint $table) {
                if (Schema::hasColumn('lab_test_components', 'section')) {
                    $table->dropIndex('idx_ltc_lab_test_section');
                    $table->dropColumn('section');
                }
            });
        }

        if (Schema::hasTable('lab_report_component_results')) {
            Schema::table('lab_report_component_results', function (Blueprint $table) {
                if (Schema::hasColumn('lab_report_component_results', 'section')) {
                    $table->dropIndex('idx_lrcr_lab_report_section');
                    $table->dropColumn('section');
                }
            });
        }
    }
};
