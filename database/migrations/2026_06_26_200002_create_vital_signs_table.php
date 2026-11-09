<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vital_signs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->constrained()->onDelete('cascade');
            $table->foreignId('admission_id')->nullable()->constrained()->onDelete('set null');
            $table->unsignedBigInteger('emergency_case_id')->nullable();
            $table->foreign('emergency_case_id')->references('id')->on('emergency_cases')->onDelete('set null');
            $table->foreignId('recorded_by')->nullable()->constrained('users')->onDelete('set null');
            $table->decimal('temperature', 5, 2)->nullable();  // °C
            $table->string('blood_pressure')->nullable();       // e.g. "120/80"
            $table->integer('pulse')->nullable();               // bpm
            $table->integer('respiration')->nullable();         // breaths/min
            $table->decimal('oxygen_saturation', 5, 2)->nullable(); // %
            $table->decimal('weight', 6, 2)->nullable();        // kg
            $table->decimal('height', 5, 2)->nullable();        // cm
            $table->text('notes')->nullable();
            $table->dateTime('recorded_at');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vital_signs');
    }
};
