<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // 0. Drop foreign keys BEFORE updating data
        Schema::table('appointments', function (Blueprint $table) {
            $table->dropForeign(['doctor_id']);
        });
        Schema::table('prescriptions', function (Blueprint $table) {
            $table->dropForeign(['doctor_id']);
        });
        Schema::table('lab_reports', function (Blueprint $table) {
            $table->dropForeign(['doctor_id']);
        });

        // 1. Move doctors to staff
        $doctors = DB::table('doctors')->get();
        foreach ($doctors as $doctor) {
            $user = DB::table('users')->where('id', $doctor->user_id)->first();
            if ($user) {
                // Determine first/last name
                $parts = explode(' ', $user->name);
                $firstName = $parts[0] ?? 'Unknown';
                $lastName = isset($parts[1]) ? implode(' ', array_slice($parts, 1)) : '';
                
                $staffId = DB::table('staff')->insertGetId([
                    'user_id' => $user->id,
                    'first_name' => $firstName,
                    'last_name' => $lastName,
                    'email' => $user->email,
                    'phone' => $user->phone ?? null,
                    'designation' => 'Doctor',
                    'department_id' => $doctor->department_id,
                    'specialization' => $doctor->specialization,
                    'experience_years' => $doctor->experience_years,
                    'has_system_access' => true,
                    'status' => $doctor->status,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                // Update appointments pointing to this doctor
                DB::table('appointments')->where('doctor_id', $doctor->id)->update(['doctor_id' => $staffId]);
                // Update prescriptions
                DB::table('prescriptions')->where('doctor_id', $doctor->id)->update(['doctor_id' => $staffId]);
            }
        }

        // Rename columns and add new foreign keys
        Schema::table('appointments', function (Blueprint $table) {
            $table->renameColumn('doctor_id', 'staff_id');
        });
        Schema::table('appointments', function (Blueprint $table) {
            $table->foreign('staff_id')->references('id')->on('staff')->onDelete('cascade');
        });

        Schema::table('prescriptions', function (Blueprint $table) {
            $table->renameColumn('doctor_id', 'staff_id');
        });
        Schema::table('prescriptions', function (Blueprint $table) {
            $table->foreign('staff_id')->references('id')->on('staff')->onDelete('cascade');
        });

        Schema::table('lab_reports', function (Blueprint $table) {
            $table->renameColumn('doctor_id', 'staff_id');
        });
        Schema::table('lab_reports', function (Blueprint $table) {
            $table->foreign('staff_id')->references('id')->on('staff')->onDelete('set null');
        });

        // 2. Drop doctors table now
        Schema::dropIfExists('doctors');

        // 3. Alter Patients (Remove user_id, add details)
        Schema::table('patients', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->dropColumn('user_id');
            $table->string('first_name')->after('id');
            $table->string('last_name')->after('first_name')->nullable();
            $table->string('email')->after('last_name')->nullable();
            $table->string('phone')->after('email')->nullable();
            $table->string('address')->after('phone')->nullable();
        });

        // 4. Alter Lab Reports
        Schema::table('lab_reports', function (Blueprint $table) {
            $table->dropColumn('test_name');
            $table->foreignId('lab_test_id')->nullable()->after('patient_id')->constrained('lab_tests')->onDelete('cascade');
        });

        // 5. Alter Medicines
        Schema::table('medicines', function (Blueprint $table) {
            $table->string('batch_number')->nullable()->after('name');
        });
        
        // 6. Alter Bills & Expenses (add account_id)
        Schema::table('bills', function (Blueprint $table) {
            $table->foreignId('account_id')->nullable()->constrained('accounts')->onDelete('set null');
        });
        Schema::table('expenses', function (Blueprint $table) {
            $table->foreignId('account_id')->nullable()->constrained('accounts')->onDelete('set null');
        });
    }

    public function down(): void
    {
        // Not implementing full down method for this complex overhaul
    }
};
