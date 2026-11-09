<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Staff;
use App\Models\Patient;
use App\Models\Department;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // 1. Create Super Admin
        $admin = User::updateOrCreate(['email' => 'admin@hospital.com'], [
            'name' => 'Super Admin',
            'email' => 'admin@hospital.com',
            'password' => Hash::make('password'),
            'role' => 'super_admin',
            'status' => 1
        ]);
        Staff::updateOrCreate(['email' => 'admin@hospital.com'], [
            'user_id' => $admin->id,
            'first_name' => 'Super',
            'last_name' => 'Admin',
            'email' => 'admin@hospital.com',
            'designation' => 'Administrator',
            'has_system_access' => true,
        ]);

        // 2. Create Nurse
        $nurse = User::updateOrCreate(['email' => 'nurse@hospital.com'], [
            'name' => 'Nurse Sarah',
            'email' => 'nurse@hospital.com',
            'password' => Hash::make('password'),
            'role' => 'nurse',
            'status' => 1
        ]);
        Staff::updateOrCreate(['email' => 'nurse@hospital.com'], [
            'user_id' => $nurse->id,
            'first_name' => 'Sarah',
            'last_name' => 'Florence',
            'email' => 'nurse@hospital.com',
            'designation' => 'Nurse',
            'has_system_access' => true,
        ]);

        // 3. Create Receptionist
        $receptionist = User::updateOrCreate(['email' => 'receptionist@hospital.com'], [
            'name' => 'Receptionist Rita',
            'email' => 'receptionist@hospital.com',
            'password' => Hash::make('password'),
            'role' => 'receptionist',
            'status' => 1
        ]);
        Staff::updateOrCreate(['email' => 'receptionist@hospital.com'], [
            'user_id' => $receptionist->id,
            'first_name' => 'Rita',
            'last_name' => 'Smith',
            'email' => 'receptionist@hospital.com',
            'designation' => 'Receptionist',
            'has_system_access' => true,
        ]);

        // 4. Create Accountant
        $accountant = User::updateOrCreate(['email' => 'accountant@hospital.com'], [
            'name' => 'Accountant Alex',
            'email' => 'accountant@hospital.com',
            'password' => Hash::make('password'),
            'role' => 'accountant',
            'status' => 1
        ]);
        Staff::updateOrCreate(['email' => 'accountant@hospital.com'], [
            'user_id' => $accountant->id,
            'first_name' => 'Alex',
            'last_name' => 'Jones',
            'email' => 'accountant@hospital.com',
            'designation' => 'Accountant',
            'has_system_access' => true,
        ]);

        // 5. Create Pharmacist
        $pharmacist = User::updateOrCreate(['email' => 'pharmacist@hospital.com'], [
            'name' => 'Pharmacist Phil',
            'email' => 'pharmacist@hospital.com',
            'password' => Hash::make('password'),
            'role' => 'pharmacist',
            'status' => 1
        ]);
        Staff::updateOrCreate(['email' => 'pharmacist@hospital.com'], [
            'user_id' => $pharmacist->id,
            'first_name' => 'Phil',
            'last_name' => 'Dunphy',
            'email' => 'pharmacist@hospital.com',
            'designation' => 'Pharmacist',
            'has_system_access' => true,
        ]);

        // 6. Create Lab Technician
        $labtech = User::updateOrCreate(['email' => 'labtech@hospital.com'], [
            'name' => 'Lab Tech Luke',
            'email' => 'labtech@hospital.com',
            'password' => Hash::make('password'),
            'role' => 'lab_technician',
            'status' => 1
        ]);
        Staff::updateOrCreate(['email' => 'labtech@hospital.com'], [
            'user_id' => $labtech->id,
            'first_name' => 'Luke',
            'last_name' => 'Skywalker',
            'email' => 'labtech@hospital.com',
            'designation' => 'Lab Technician',
            'has_system_access' => true,
        ]);

        // 7. Create Doctor and corresponding Staff profile
        $doctorUser = User::updateOrCreate(['email' => 'doctor@hospital.com'], [
            'name' => 'Dr. John Doe',
            'email' => 'doctor@hospital.com',
            'password' => Hash::make('password'),
            'role' => 'doctor',
            'status' => 1
        ]);

        $cardiology = Department::where('name', 'Cardiology')->first();
        if (!$cardiology) {
            $cardiology = Department::first();
        }

        if ($cardiology) {
            Staff::updateOrCreate(['user_id' => $doctorUser->id], [
                'user_id' => $doctorUser->id,
                'first_name' => 'John',
                'last_name' => 'Doe',
                'email' => 'doctor@hospital.com',
                'designation' => 'Doctor',
                'department_id' => $cardiology->id,
                'specialization' => 'Cardiology',
                'experience_years' => 8,
                'has_system_access' => true,
                'status' => 1
            ]);
        }

        // 8. Create Patient profile (NO USER ACCOUNT ANYMORE)
        Patient::updateOrCreate(['email' => 'jane.smith@example.com'], [
            'first_name' => 'Jane',
            'last_name' => 'Smith',
            'email' => 'jane.smith@example.com',
            'phone' => '1234567890',
            'address' => '123 Main St, Cityville',
            'dob' => '1992-08-24',
            'gender' => 'Female',
            'blood_group' => 'O+',
            'medical_history' => 'No known drug allergies. History of mild asthma.'
        ]);
    }
}
