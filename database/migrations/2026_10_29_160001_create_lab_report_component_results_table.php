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
        if (!Schema::hasTable('lab_report_component_results')) {
            Schema::create('lab_report_component_results', function (Blueprint $table) {
                $table->id();
                $table->foreignId('lab_report_id')->constrained('lab_reports')->onDelete('cascade');
                // Nullable references with ON DELETE SET NULL to prevent cascade deletion of historical patient results
                $table->foreignId('lab_test_id')->nullable()->constrained('lab_tests')->onDelete('set null');
                $table->foreignId('component_id')->nullable()->constrained('lab_test_components')->onDelete('set null');

                // Immutable snapshot columns captured at time of result entry
                $table->string('component_name');
                $table->string('component_code', 50)->nullable();
                $table->string('field_type', 50)->default('text');
                $table->string('unit', 50)->nullable();
                $table->string('normal_range', 255)->nullable();

                // Clinical result values
                $table->text('result_value')->nullable();
                $table->string('remarks', 100)->nullable(); // e.g. Normal, High, Low, Positive, Negative
                $table->text('interpretation')->nullable();

                $table->integer('sort_order')->default(0);
                $table->timestamps();

                $table->index(['lab_report_id', 'lab_test_id']);
                $table->index(['component_id']);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('lab_report_component_results');
    }
};
