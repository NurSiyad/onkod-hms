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
        // 1. Attendance Import Batches
        Schema::create('attendance_import_batches', function (Blueprint $table) {
            $table->id();
            $table->string('batch_reference')->unique()->comment('Unique batch ref e.g. IMP-YYYYMMDD-XXXX');
            $table->foreignId('attendance_device_id')->constrained('attendance_devices')->onDelete('cascade');
            $table->string('uploaded_filename');
            $table->string('file_hash', 64)->comment('SHA256 of uploaded file content for duplicate file detection');
            $table->date('date_range_start')->comment('Selected start date filter');
            $table->date('date_range_end')->comment('Selected end date filter');
            $table->unsignedInteger('total_rows')->default(0);
            $table->unsignedInteger('new_punches')->default(0);
            $table->unsignedInteger('duplicate_punches')->default(0);
            $table->unsignedInteger('matched_punches')->default(0);
            $table->unsignedInteger('unmapped_punches')->default(0);
            $table->unsignedInteger('conflict_records')->default(0);
            $table->unsignedInteger('imported_attendances')->default(0);
            $table->enum('status', ['previewed', 'committed', 'failed'])->default('previewed')->index();
            $table->foreignId('imported_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamps();
        });

        // 2. Permanent Raw Biometric Punch Logs
        Schema::create('biometric_punch_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('attendance_import_batch_id')->nullable()->constrained('attendance_import_batches')->onDelete('set null');
            $table->foreignId('attendance_device_id')->constrained('attendance_devices')->onDelete('cascade');
            $table->string('external_user_id')->comment('Device PIN/User ID (string, leading zeros preserved)');
            $table->foreignId('staff_id')->nullable()->constrained('staff')->onDelete('set null');
            $table->dateTime('punch_time');
            $table->date('punch_date')->index();
            $table->time('punch_time_only');
            $table->string('punch_state', 20)->default('unknown')->comment('in, out, break_out, break_in, unknown');
            $table->string('verify_mode', 50)->nullable()->comment('fingerprint, password, card, any, etc.');
            $table->string('workcode', 50)->nullable();
            $table->string('raw_hash', 64)->comment('Deterministic hash for Level 1 deduplication: device + PIN + timestamp');
            $table->json('raw_payload')->nullable()->comment('Original raw row data from adapter');
            $table->enum('mapping_status', [
                'matched',
                'unmapped_pin',
                'unknown_device',
                'ambiguous_map',
                'inactive_staff',
                'invalid_time',
                'duplicate_event',
                'out_of_range',
                'malformed_row'
            ])->default('matched')->index();
            $table->timestamps();

            // Enforce Level 1 deduplication: exactly one unique physical punch per device + external_user_id + punch_time
            $table->unique(['attendance_device_id', 'external_user_id', 'punch_time'], 'uniq_dev_user_time_punch');
            $table->index(['attendance_device_id', 'raw_hash'], 'idx_dev_raw_hash');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('biometric_punch_logs');
        Schema::dropIfExists('attendance_import_batches');
    }
};
