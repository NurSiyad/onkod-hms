<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('medication_administrations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('medication_schedule_id')->constrained('medication_schedules')->onDelete('cascade');
            $table->foreignId('patient_id')->constrained('patients')->onDelete('cascade');
            $table->foreignId('admission_id')->nullable()->constrained('admissions')->onDelete('set null');
            $table->dateTime('scheduled_at');
            $table->dateTime('administered_at')->nullable();
            $table->enum('status', ['scheduled', 'given', 'not_given', 'refused', 'held'])->default('scheduled');
            $table->foreignId('administered_by')->nullable()->constrained('users')->onDelete('set null');
            $table->text('remarks')->nullable();
            $table->timestamps();

            // Compound unique constraint for absolute duplicate prevention
            $table->unique(['medication_schedule_id', 'scheduled_at'], 'uq_schedule_slot');
            $table->index('patient_id');
            $table->index('admission_id');
            $table->index('status');
            $table->index('scheduled_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('medication_administrations');
    }
};
