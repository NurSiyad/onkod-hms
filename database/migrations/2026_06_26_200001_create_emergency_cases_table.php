<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('emergency_cases', function (Blueprint $table) {
            $table->id();
            $table->string('case_number')->unique();
            $table->foreignId('patient_id')->constrained()->onDelete('cascade');
            $table->foreignId('staff_id')->nullable()->constrained('staff')->onDelete('set null'); // ER doctor
            $table->foreignId('department_id')->nullable()->constrained()->onDelete('set null');
            $table->foreignId('admission_id')->nullable()->constrained()->onDelete('set null');  // if converted to IPD
            $table->foreignId('appointment_id')->nullable()->constrained()->onDelete('set null'); // if converted to OPD
            $table->foreignId('bill_id')->nullable()->constrained()->onDelete('set null');
            $table->enum('triage_level', ['critical', 'high', 'moderate', 'low'])->default('moderate');
            $table->dateTime('arrival_at');
            $table->string('referred_by')->nullable();          // name of referring person/facility
            $table->text('chief_complaint')->nullable();
            $table->text('emergency_notes')->nullable();
            $table->text('immediate_treatment')->nullable();
            $table->enum('status', ['waiting', 'under_treatment', 'admitted', 'referred', 'discharged', 'deceased'])->default('waiting');
            $table->dateTime('discharge_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('emergency_cases');
    }
};
