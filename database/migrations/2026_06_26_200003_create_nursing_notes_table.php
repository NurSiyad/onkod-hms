<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('nursing_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->constrained()->onDelete('cascade');
            $table->foreignId('admission_id')->nullable()->constrained()->onDelete('set null');
            $table->foreignId('nurse_id')->nullable()->constrained('users')->onDelete('set null');
            $table->enum('note_type', [
                'nursing_note',
                'bedside_note',
                'shift_report',
                'intake_output',
                'medication_administration',
                'general',
            ])->default('nursing_note');
            $table->enum('shift', ['morning', 'afternoon', 'night'])->default('morning');
            $table->text('note');
            $table->text('intake_output_details')->nullable(); // JSON for I&O
            $table->dateTime('noted_at');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('nursing_notes');
    }
};
