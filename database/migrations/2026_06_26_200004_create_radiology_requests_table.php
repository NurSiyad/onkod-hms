<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('radiology_requests', function (Blueprint $table) {
            $table->id();
            $table->string('request_number')->unique();
            $table->foreignId('patient_id')->constrained()->onDelete('cascade');
            $table->foreignId('staff_id')->nullable()->constrained('staff')->onDelete('set null'); // requesting doctor
            $table->foreignId('technician_id')->nullable()->constrained('users')->onDelete('set null');
            $table->foreignId('appointment_id')->nullable()->constrained()->onDelete('set null');
            $table->foreignId('admission_id')->nullable()->constrained()->onDelete('set null');
            $table->unsignedBigInteger('emergency_case_id')->nullable();
            $table->foreign('emergency_case_id')->references('id')->on('emergency_cases')->onDelete('set null');
            $table->foreignId('bill_id')->nullable()->constrained()->onDelete('set null');
            $table->enum('service_type', ['xray', 'ultrasound', 'ct_scan', 'mri', 'ecg', 'echo', 'other'])->default('xray');
            $table->string('service_name');  // e.g. "Chest X-Ray", "Abdominal Ultrasound"
            $table->date('request_date');
            $table->text('clinical_notes')->nullable(); // reason for request
            $table->text('findings')->nullable();
            $table->text('impression')->nullable();
            $table->string('report_file')->nullable(); // path in storage
            $table->enum('status', ['pending', 'in_progress', 'completed', 'cancelled'])->default('pending');
            $table->enum('payment_status', ['unpaid', 'paid'])->default('unpaid');
            $table->decimal('cost', 10, 2)->default(0);
            $table->dateTime('completed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('radiology_requests');
    }
};
