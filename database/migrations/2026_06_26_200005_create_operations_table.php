<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('operations', function (Blueprint $table) {
            $table->id();
            $table->string('operation_number')->unique();
            $table->foreignId('patient_id')->constrained()->onDelete('cascade');
            $table->foreignId('surgeon_id')->nullable()->constrained('staff')->onDelete('set null');
            $table->foreignId('assistant_surgeon_id')->nullable()->constrained('staff')->onDelete('set null');
            $table->foreignId('anesthetist_id')->nullable()->constrained('staff')->onDelete('set null');
            $table->json('nurse_team')->nullable();   // array of user IDs
            $table->foreignId('admission_id')->nullable()->constrained()->onDelete('set null');
            $table->foreignId('bill_id')->nullable()->constrained()->onDelete('set null');
            $table->foreignId('department_id')->nullable()->constrained()->onDelete('set null');
            $table->dateTime('operation_date');
            $table->string('operation_type');          // e.g. "Appendectomy", "Caesarean"
            $table->enum('status', ['scheduled', 'in_progress', 'completed', 'cancelled'])->default('scheduled');
            $table->text('pre_op_notes')->nullable();
            $table->text('post_op_notes')->nullable();
            $table->text('notes')->nullable();
            $table->dateTime('completed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('operations');
    }
};
