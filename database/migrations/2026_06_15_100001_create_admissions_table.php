<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('admissions', function (Blueprint $table) {
            $table->id();
            $table->string('admission_number')->unique();
            $table->foreignId('patient_id')->constrained()->onDelete('cascade');
            $table->foreignId('ward_id')->constrained()->onDelete('cascade');
            $table->foreignId('bed_id')->nullable()->constrained()->onDelete('set null');
            $table->foreignId('staff_id')->nullable()->constrained('staff')->onDelete('set null'); // admitting doctor
            $table->foreignId('department_id')->nullable()->constrained()->onDelete('set null');
            $table->date('admission_date');
            $table->date('estimated_discharge_date')->nullable();
            $table->date('actual_discharge_date')->nullable();
            $table->string('diagnosis');
            $table->enum('status', ['admitted', 'under_treatment', 'critical', 'stable', 'discharged'])->default('admitted');
            $table->text('notes')->nullable();
            $table->text('discharge_notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admissions');
    }
};
