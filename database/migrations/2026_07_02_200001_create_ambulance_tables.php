<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Ambulance Drivers Table
        Schema::create('ambulance_drivers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('staff_id')->nullable()->constrained('staff')->onDelete('set null'); // links with Staff Management
            $table->string('name');
            $table->string('employee_id')->nullable();
            $table->string('license_number');
            $table->date('license_expiry');
            $table->string('phone');
            $table->text('address')->nullable();
            $table->string('emergency_contact_name')->nullable();
            $table->string('emergency_contact_phone')->nullable();
            $table->string('status')->default('active'); // active, inactive, suspended
            $table->timestamps();
        });

        // 2. Ambulances (Fleet) Table
        Schema::create('ambulances', function (Blueprint $table) {
            $table->id();
            $table->string('vehicle_number')->unique();
            $table->string('registration_number')->nullable();
            $table->string('vehicle_type'); // Basic, ACLS, Patient Transport
            $table->string('model');
            $table->string('brand');
            $table->integer('year')->nullable();
            $table->foreignId('driver_id')->nullable()->constrained('ambulance_drivers')->onDelete('set null');
            $table->integer('capacity')->nullable();
            $table->string('fuel_type');
            $table->string('insurance_number')->nullable();
            $table->date('registration_expiry')->nullable();
            $table->date('service_due_date')->nullable();
            $table->string('status')->default('available'); // available, on_duty, maintenance, inactive
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        // 3. Ambulance Requests Table
        Schema::create('ambulance_requests', function (Blueprint $table) {
            $table->id();
            $table->string('request_number')->unique();
            $table->foreignId('patient_id')->nullable()->constrained('patients')->onDelete('cascade');
            $table->string('patient_name')->nullable(); // for unregistered emergency calls
            $table->string('pickup_location');
            $table->string('destination');
            $table->string('emergency_level')->default('medium'); // low, medium, high, critical
            $table->foreignId('ambulance_id')->nullable()->constrained('ambulances')->onDelete('set null');
            $table->foreignId('driver_id')->nullable()->constrained('ambulance_drivers')->onDelete('set null');
            $table->foreignId('requested_by_id')->nullable()->constrained('users')->onDelete('set null');
            $table->date('request_date');
            $table->time('request_time');
            $table->string('status')->default('pending'); // pending, assigned, on_route, arrived, completed, cancelled
            $table->timestamps();
        });

        // 4. Ambulance Trips Table
        Schema::create('ambulance_trips', function (Blueprint $table) {
            $table->id();
            $table->string('trip_number')->unique();
            $table->foreignId('ambulance_request_id')->constrained('ambulance_requests')->onDelete('cascade');
            $table->foreignId('patient_id')->nullable()->constrained('patients')->onDelete('set null');
            $table->string('patient_name')->nullable();
            $table->foreignId('ambulance_id')->constrained('ambulances')->onDelete('cascade');
            $table->foreignId('driver_id')->constrained('ambulance_drivers')->onDelete('cascade');
            $table->dateTime('pickup_time')->nullable();
            $table->dateTime('arrival_time')->nullable();
            $table->dateTime('completion_time')->nullable();
            $table->decimal('distance', 8, 2)->nullable(); // in km
            $table->decimal('charges', 10, 2)->default(0.00);
            $table->string('payment_status')->default('unpaid'); // unpaid, paid
            $table->foreignId('bill_id')->nullable()->constrained('bills')->onDelete('set null');
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        // 5. Ambulance Maintenances Table
        Schema::create('ambulance_maintenances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ambulance_id')->constrained('ambulances')->onDelete('cascade');
            $table->date('service_date');
            $table->string('maintenance_type'); // Routine Service, Repair, etc.
            $table->decimal('cost', 10, 2)->default(0.00);
            $table->date('next_service_date')->nullable();
            $table->string('vendor')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        // 6. Ambulance Fuel Logs Table
        Schema::create('ambulance_fuel_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ambulance_id')->constrained('ambulances')->onDelete('cascade');
            $table->decimal('fuel_amount', 8, 2); // Liters
            $table->decimal('cost', 10, 2)->default(0.00);
            $table->date('date');
            $table->integer('odometer_reading')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ambulance_fuel_logs');
        Schema::dropIfExists('ambulance_maintenances');
        Schema::dropIfExists('ambulance_trips');
        Schema::dropIfExists('ambulance_requests');
        Schema::dropIfExists('ambulances');
        Schema::dropIfExists('ambulance_drivers');
    }
};
