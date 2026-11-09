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
        if (!Schema::hasTable('lab_test_components')) {
            Schema::create('lab_test_components', function (Blueprint $table) {
                $table->id();
                $table->foreignId('lab_test_id')->constrained('lab_tests')->onDelete('cascade');
                $table->string('name');
                $table->string('code', 50)->nullable();
                $table->string('field_type', 50)->default('text'); // numeric, text, textarea, select, boolean_pos_neg
                $table->string('unit', 50)->nullable();
                $table->string('normal_range', 255)->nullable();
                $table->decimal('min_value', 10, 2)->nullable();
                $table->decimal('max_value', 10, 2)->nullable();
                $table->json('options')->nullable(); // Configurable dropdown choices
                $table->boolean('is_required')->default(false);
                $table->integer('sort_order')->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->index(['lab_test_id', 'is_active', 'sort_order']);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('lab_test_components');
    }
};
