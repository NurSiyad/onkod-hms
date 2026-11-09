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
        Schema::create('attendance_devices', function (Blueprint $table) {
            $table->id();
            $table->string('device_identifier')->unique()->comment('Stable hardware identity (e.g. Serial Number)');
            $table->string('device_name')->comment('Human-readable label/alias');
            $table->string('model_name')->nullable()->comment('Hardware manufacturer/model');
            $table->enum('status', ['active', 'inactive'])->default('active')->index();
            $table->timestamps();
        });

        Schema::create('staff_device_mappings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('staff_id')->constrained('staff')->onDelete('cascade');
            $table->foreignId('attendance_device_id')->constrained('attendance_devices')->onDelete('cascade');
            $table->string('external_user_id')->comment('Device user PIN/ID as string (preserves leading zeros)');
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();

            // Enforce that on any single device, an external user ID cannot be assigned ambiguously
            $table->unique(['attendance_device_id', 'external_user_id'], 'uniq_device_external_user');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('staff_device_mappings');
        Schema::dropIfExists('attendance_devices');
    }
};
