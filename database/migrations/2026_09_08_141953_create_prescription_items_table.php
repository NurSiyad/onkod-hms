<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Creates the prescription_items table for structured medication entries.
     * Each row represents one medication line in a prescription.
     *
     * The legacy `medicines` (text) column on the `prescriptions` table is
     * intentionally preserved — it is NOT dropped — for historical free-text
     * prescriptions and backward compatibility.
     */
    public function up(): void
    {
        Schema::create('prescription_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('prescription_id')
                  ->constrained('prescriptions')
                  ->onDelete('cascade');
            $table->unsignedTinyInteger('sort_order')->default(0)
                  ->comment('Display order within the prescription');
            // Optional link to pharmacy medicine record (nullable — allows free-text entry)
            $table->foreignId('medicine_id')
                  ->nullable()
                  ->constrained('medicines')
                  ->onDelete('set null');
            $table->string('medication_name', 200);              // e.g. "Amoxicillin 500mg"
            $table->string('quantity', 100)->nullable();          // e.g. "20 tablets", "1 bottle"
            $table->string('frequency', 100)->nullable();         // e.g. "TID", "BD", "Custom: Every 8h"
            $table->string('route_instruction', 255)->nullable(); // e.g. "Oral – After meals"
            $table->timestamps();

            $table->index('prescription_id');
            $table->index(['prescription_id', 'sort_order']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('prescription_items');
    }
};
