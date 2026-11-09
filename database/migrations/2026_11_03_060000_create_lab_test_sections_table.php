<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Creates the lab_test_sections catalog table and auto-seeds existing
     * section names from lab_test_components with sort_order derived from
     * the minimum parameter sort_order within each section.
     *
     * The existing lab_test_components.section varchar column is preserved
     * unchanged; it remains the compatibility link between a parameter and
     * its section. lab_report_component_results.section is not touched.
     */
    public function up(): void
    {
        Schema::create('lab_test_sections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lab_test_id')
                  ->constrained('lab_tests')
                  ->onDelete('cascade');
            $table->string('name', 100);
            $table->integer('sort_order')->default(0);
            $table->timestamps();

            // Enforce uniqueness per parent test (case-sensitive at DB level;
            // controller applies LOWER(TRIM) canonicalization for case safety).
            $table->unique(['lab_test_id', 'name'], 'uq_lab_test_section_name');
            $table->index(['lab_test_id', 'sort_order'], 'idx_lts_lab_test_sort');
        });

        // ── Auto-seed existing sections from lab_test_components ──────────
        // Group distinct non-empty section strings by lab_test_id.
        // Set initial sort_order = minimum parameter sort_order in that section.
        // Safe: uses INSERT IGNORE to skip if a duplicate somehow already exists.
        if (Schema::hasTable('lab_test_components')) {
            $existingSections = DB::table('lab_test_components')
                ->select('lab_test_id', 'section', DB::raw('MIN(sort_order) as min_sort'))
                ->whereNotNull('section')
                ->where('section', '!=', '')
                ->groupBy('lab_test_id', 'section')
                ->get();

            $now = now();
            foreach ($existingSections as $row) {
                DB::table('lab_test_sections')->insertOrIgnore([
                    'lab_test_id' => $row->lab_test_id,
                    'name'        => $row->section,
                    'sort_order'  => (int) $row->min_sort,
                    'created_at'  => $now,
                    'updated_at'  => $now,
                ]);
            }
        }
    }

    /**
     * Reverse the migrations.
     *
     * Drops the lab_test_sections table. The seeded data is derived from
     * lab_test_components which remains intact, so rollback is fully safe.
     * Re-running the migration will re-seed from the live parameter data.
     */
    public function down(): void
    {
        Schema::dropIfExists('lab_test_sections');
    }
};
