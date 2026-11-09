<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('medication_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('prescription_id')->constrained('prescriptions')->onDelete('cascade');
            $table->foreignId('patient_id')->constrained('patients')->onDelete('cascade');
            $table->foreignId('admission_id')->nullable()->constrained('admissions')->onDelete('set null');
            $table->foreignId('medicine_id')->nullable()->constrained('medicines')->onDelete('set null');
            $table->string('medicine_name');
            $table->string('dose', 100);
            $table->string('route', 100);
            $table->string('frequency', 100);
            $table->json('scheduled_times'); // Array of "HH:MM" e.g. ["08:00", "14:00", "20:00"]
            $table->date('start_date');
            $table->date('end_date')->nullable();
            $table->enum('status', ['active', 'completed', 'discontinued'])->default('active');
            $table->text('instructions')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamps();

            $table->index('prescription_id');
            $table->index('patient_id');
            $table->index('admission_id');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('medication_schedules');
    }
};
