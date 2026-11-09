<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Blood Donors Table
        Schema::create('blood_donors', function (Blueprint $table) {
            $table->id();
            $table->string('donor_id')->unique();
            $table->string('name');
            $table->string('gender');
            $table->integer('age');
            $table->date('dob');
            $table->string('blood_group');
            $table->decimal('weight', 5, 2);
            $table->string('phone');
            $table->string('email')->nullable();
            $table->text('address')->nullable();
            $table->string('national_id')->nullable();
            $table->string('emergency_contact_name')->nullable();
            $table->string('emergency_contact_phone')->nullable();
            $table->date('last_donation_date')->nullable();
            $table->string('eligibility_status')->default('eligible'); // eligible, temporary_ineligible, permanently_ineligible
            $table->text('medical_history')->nullable();
            $table->text('notes')->nullable();
            $table->boolean('status')->default(true); // active/inactive
            $table->timestamps();
        });

        // 2. Blood Donations Table
        Schema::create('blood_donations', function (Blueprint $table) {
            $table->id();
            $table->string('donation_number')->unique();
            $table->foreignId('blood_donor_id')->constrained('blood_donors')->onDelete('cascade');
            $table->string('blood_group');
            $table->date('collection_date');
            $table->time('collection_time');
            $table->integer('quantity'); // in units (bags)
            $table->string('bag_number');
            $table->date('expiry_date');
            $table->foreignId('collection_staff_id')->nullable()->constrained('staff')->onDelete('set null');
            $table->string('collection_location');
            $table->string('status')->default('approved'); // approved, pending, rejected, expired, discarded
            $table->text('remarks')->nullable();
            $table->timestamps();
        });

        // 3. Blood Inventories Table
        Schema::create('blood_inventories', function (Blueprint $table) {
            $table->id();
            $table->string('blood_group')->unique();
            $table->integer('quantity')->default(0); // total units ever received (aggregate)
            $table->integer('available_units')->default(0); // current units in stock
            $table->integer('reserved_units')->default(0); // units locked for requests
            $table->integer('issued_units')->default(0); // units given out
            $table->integer('expired_units')->default(0); // units expired
            $table->string('storage_location')->nullable();
            $table->timestamps();
        });

        // 4. Blood Requests Table
        Schema::create('blood_requests', function (Blueprint $table) {
            $table->id();
            $table->string('request_number')->unique();
            $table->foreignId('patient_id')->constrained('patients')->onDelete('cascade');
            $table->foreignId('doctor_id')->nullable()->constrained('staff')->onDelete('set null');
            $table->string('blood_group');
            $table->integer('required_units');
            $table->string('priority')->default('normal'); // normal, urgent, emergency
            $table->foreignId('department_id')->nullable()->constrained('departments')->onDelete('set null');
            $table->text('diagnosis')->nullable();
            $table->date('request_date');
            $table->string('status')->default('pending'); // pending, approved, rejected, completed
            $table->timestamps();
        });

        // 5. Blood Issues Table
        Schema::create('blood_issues', function (Blueprint $table) {
            $table->id();
            $table->string('issue_number')->unique();
            $table->foreignId('patient_id')->constrained('patients')->onDelete('cascade');
            $table->foreignId('blood_request_id')->nullable()->constrained('blood_requests')->onDelete('set null');
            $table->string('blood_group');
            $table->integer('units_issued');
            $table->date('issue_date');
            $table->foreignId('issued_by_id')->nullable()->constrained('users')->onDelete('set null');
            $table->string('billing_status')->default('billed'); // billed, free, pending
            $table->foreignId('bill_id')->nullable()->constrained('bills')->onDelete('set null');
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        // 6. Blood Transfers Table
        Schema::create('blood_transfers', function (Blueprint $table) {
            $table->id();
            $table->string('transfer_number')->unique();
            $table->string('blood_group');
            $table->string('from_location');
            $table->string('to_location');
            $table->integer('units');
            $table->foreignId('staff_id')->nullable()->constrained('staff')->onDelete('set null');
            $table->date('transfer_date');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('blood_transfers');
        Schema::dropIfExists('blood_issues');
        Schema::dropIfExists('blood_requests');
        Schema::dropIfExists('blood_inventories');
        Schema::dropIfExists('blood_donations');
        Schema::dropIfExists('blood_donors');
    }
};
