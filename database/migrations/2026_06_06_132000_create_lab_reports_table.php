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
        Schema::create('lab_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->constrained('patients')->onDelete('cascade');
            $table->foreignId('doctor_id')->nullable()->constrained('doctors')->onDelete('set null');
            $table->string('test_name');
            $table->date('test_date');
            $table->text('result_summary')->nullable();
            $table->string('status')->default('pending'); // pending, completed
            $table->string('report_file')->nullable(); // for file paths if uploaded
            $table->foreignId('created_by')->nullable()->constrained('users')->onDelete('set null'); // Lab Technician
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('lab_reports');
    }
};
