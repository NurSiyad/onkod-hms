<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('referrals', function (Blueprint $table) {
            $table->id();
            $table->string('referral_number')->unique();
            $table->enum('referral_type', ['internal', 'external'])->default('internal');
            $table->enum('sub_type', [
                'doctor_to_doctor',
                'dept_to_dept',
                'hospital_to_hospital',
                'hospital_to_specialist',
                'external_doctor',
            ])->default('doctor_to_doctor');
            $table->foreignId('patient_id')->constrained()->onDelete('cascade');
            $table->foreignId('referring_staff_id')->nullable()->constrained('staff')->onDelete('set null');
            $table->foreignId('receiving_staff_id')->nullable()->constrained('staff')->onDelete('set null');
            $table->foreignId('referring_department_id')->nullable()->constrained('departments')->onDelete('set null');
            $table->foreignId('receiving_department_id')->nullable()->constrained('departments')->onDelete('set null');
            $table->string('receiving_hospital')->nullable();
            $table->string('receiving_specialist')->nullable();
            $table->foreignId('appointment_id')->nullable()->constrained()->onDelete('set null');
            $table->foreignId('admission_id')->nullable()->constrained()->onDelete('set null');
            $table->unsignedBigInteger('emergency_case_id')->nullable();
            $table->foreign('emergency_case_id')->references('id')->on('emergency_cases')->onDelete('set null');
            $table->date('referral_date');
            $table->text('reason');
            $table->text('notes')->nullable();
            $table->string('attachment')->nullable();
            $table->enum('status', ['pending', 'accepted', 'completed', 'cancelled'])->default('pending');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('referrals');
    }
};
