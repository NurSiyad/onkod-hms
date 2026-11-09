<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Role;
use App\Models\Permission;
use App\Models\Setting;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;

class RootAdminSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // 1. Seed Roles
        $rolesData = [
            [
                'name' => 'Root Administrator',
                'slug' => 'root_admin',
                'description' => 'System Owner with unrestricted access and dynamic system governance capabilities.',
                'sidebar_menus' => ['dashboard', 'patients', 'appointments', 'admissions', 'billing', 'pharmacy', 'lab_reports', 'wards_beds', 'hrm', 'vendors', 'financial_accounts', 'reports', 'settings', 'audit_logs', 'user_management', 'role_management'],
                'is_active' => true,
                'is_system' => true,
            ],
            [
                'name' => 'Super Administrator',
                'slug' => 'super_admin',
                'description' => 'Super Administrator with access to all hospital functional modules.',
                'sidebar_menus' => ['dashboard', 'patients', 'appointments', 'admissions', 'billing', 'pharmacy', 'lab_reports', 'wards_beds', 'hrm', 'vendors', 'financial_accounts', 'reports', 'settings', 'audit_logs', 'user_management', 'role_management'],
                'is_active' => true,
                'is_system' => true,
            ],
            [
                'name' => 'Administrator',
                'slug' => 'admin',
                'description' => 'General Administrator managing day-to-day operations.',
                'sidebar_menus' => ['dashboard', 'patients', 'appointments', 'admissions', 'billing', 'pharmacy', 'lab_reports', 'wards_beds', 'hrm', 'vendors', 'financial_accounts', 'reports', 'settings', 'audit_logs', 'user_management', 'role_management'],
                'is_active' => true,
                'is_system' => true,
            ],
            [
                'name' => 'Doctor',
                'slug' => 'doctor',
                'description' => 'Medical doctor managing patient appointments, consultations, and prescriptions.',
                'sidebar_menus' => ['dashboard', 'patients', 'appointments', 'admissions', 'pharmacy', 'lab_reports', 'wards_beds'],
                'is_active' => true,
                'is_system' => true,
            ],
            [
                'name' => 'Nurse',
                'slug' => 'nurse',
                'description' => 'Clinical nurse managing ward admissions, bed allocations, and patient care.',
                'sidebar_menus' => ['dashboard', 'patients', 'appointments', 'admissions', 'pharmacy', 'wards_beds', 'lab_reports'],
                'is_active' => true,
                'is_system' => true,
            ],
            [
                'name' => 'Receptionist',
                'slug' => 'receptionist',
                'description' => 'Front-desk receptionist managing patient registration, queue, and scheduling.',
                'sidebar_menus' => ['dashboard', 'patients', 'appointments', 'admissions', 'billing'],
                'is_active' => true,
                'is_system' => true,
            ],
            [
                'name' => 'Pharmacist',
                'slug' => 'pharmacist',
                'description' => 'Pharmacy manager overseeing medicine inventory and selling items.',
                'sidebar_menus' => ['dashboard', 'patients', 'pharmacy'],
                'is_active' => true,
                'is_system' => true,
            ],
            [
                'name' => 'Lab Technician',
                'slug' => 'lab_technician',
                'description' => 'Laboratory technician conducting tests and issuing lab reports.',
                'sidebar_menus' => ['dashboard', 'patients', 'lab_reports'],
                'is_active' => true,
                'is_system' => true,
            ],
            [
                'name' => 'Accountant',
                'slug' => 'accountant',
                'description' => 'Financial officer managing hospital billing, expenses, and accounts.',
                'sidebar_menus' => ['dashboard', 'patients', 'billing', 'vendors', 'financial_accounts', 'reports'],
                'is_active' => true,
                'is_system' => true,
            ],
            [
                'name' => 'Radiology Technician',
                'slug' => 'radiology_technician',
                'description' => 'Radiology staff member who performs imaging procedures and uploads reports.',
                'sidebar_menus' => ['dashboard', 'patients', 'radiology'],
                'is_active' => true,
                'is_system' => true,
            ],
            [
                'name' => 'HR',
                'slug' => 'hr',
                'description' => 'Human Resources manager managing staff, attendance, and payroll.',
                'sidebar_menus' => ['dashboard', 'hrm'],
                'is_active' => true,
                'is_system' => true,
            ],
        ];

        $roles = [];
        foreach ($rolesData as $r) {
            $roles[$r['slug']] = Role::updateOrCreate(['slug' => $r['slug']], $r);
        }

        // 2. Seed Permissions
        $modules = [
            'patients'         => 'Patient Management',
            'staff'            => 'Staff Profiles',
            'departments'      => 'Department Settings',
            'appointments'     => 'OPD Appointments',
            'queue'            => 'Today\'s Patient Queue',
            'billing'          => 'Billing & Invoicing',
            'expenses'         => 'Hospital Expenses',
            'accounts'         => 'Financial Accounts',
            'medicines'        => 'Medicine Inventory',
            'units'            => 'Medicine Measurement Units',
            'pharmacy_sales'   => 'Pharmacy POS & Sales',
            'prescriptions'    => 'Medical Prescriptions',
            'admissions'       => 'IPD Admissions',
            'wards'            => 'Wards & Rooms',
            'beds'             => 'Beds Allocation',
            'lab_reports'      => 'Lab Reports & Summaries',
            'lab_tests'        => 'Master Lab Tests Directory',
            'hrm'              => 'Human Resources & Payroll',
            'finance_reports'  => 'Finance Dashboard & Reports',
            'procurement'      => 'Vendors & Purchase Orders',
            'user_management'  => 'User Account Management',
            'settings'         => 'System Settings Management',
            'audit_logs'       => 'System Audit & Activity Logs',
            'medical_reports'  => 'Medical Reports',
            'emergency'        => 'Emergency Dept',
            'nursing'          => 'Nursing Station',
            'radiology'        => 'Radiology',
            'operations'       => 'Operation Theatre',
            'referrals'        => 'Referrals',
            'blood_bank'       => 'Blood Bank',
            'ambulance'        => 'Ambulance',
            'assets'           => 'Fixed Assets ERP',
            'erp'              => 'ERP Finance',
            'doctor_analytics' => 'Doctor Analytics',
            'designations'     => 'Staff Designations',
            'shifts'           => 'Staff Shifts',
            'leave_types'      => 'Leave Types',
            'leaves'           => 'Leave Requests',
            'payroll'          => 'Staff Payroll',
            'advances'         => 'Salary Advances',
        ];

        $actions = [
            'view'    => 'View records',
            'create'  => 'Create new records',
            'edit'    => 'Edit existing records',
            'delete'  => 'Delete records',
            'approve' => 'Approve/Process transactions',
            'print'   => 'Print details',
            'export'  => 'Export data (PDF/Excel)',
            'manage'  => 'Full administrative access',
        ];

        $permissions = [];
        foreach ($modules as $modSlug => $modName) {
            foreach ($actions as $actSlug => $actName) {
                $slug = "$modSlug.$actSlug";
                $desc = "$actName in $modName module.";
                $permissions[$slug] = Permission::updateOrCreate(
                    ['slug' => $slug],
                    [
                        'module'      => $modName,
                        'action'      => ucfirst($actSlug),
                        'slug'        => $slug,
                        'description' => $desc
                    ]
                );
            }
        }

        // Additional Dedicated Action-Level Permissions
        $customActions = [
            'admissions.discharge'    => ['module' => 'IPD Admissions',          'action' => 'Discharge',             'description' => 'Discharge admitted patients.'],
            'admissions.transfer'     => ['module' => 'IPD Admissions',          'action' => 'Transfer',              'description' => 'Transfer patients to other wards/beds.'],
            'billing.record_payment'  => ['module' => 'Billing & Invoicing',     'action' => 'Record Payment',        'description' => 'Collect and record payments on invoices.'],
            'appointments.cancel'     => ['module' => 'OPD Appointments',        'action' => 'Cancel Appointment',    'description' => 'Cancel scheduled appointments.'],
            'appointments.complete'   => ['module' => 'OPD Appointments',        'action' => 'Complete Appointment',  'description' => 'Mark scheduled appointments as completed.'],
            'leaves.approve'          => ['module' => 'Leave Requests',          'action' => 'Approve/Reject Leave',  'description' => 'Approve or reject employee leave requests.'],
            'advances.approve'        => ['module' => 'Salary Advances',         'action' => 'Approve/Reject Advance','description' => 'Approve or reject salary advance applications.'],
            'emergency.discharge'     => ['module' => 'Emergency Dept',          'action' => 'Discharge ER Case',     'description' => 'Discharge emergency room cases.'],
            'operations.complete'     => ['module' => 'Operation Theatre',       'action' => 'Complete Operation',    'description' => 'Mark surgeries and operations as completed.'],
            'operations.cancel'       => ['module' => 'Operation Theatre',       'action' => 'Cancel Operation',      'description' => 'Cancel surgeries and operations.'],
            'blood_bank.dispense'     => ['module' => 'Blood Bank',              'action' => 'Dispense Blood',        'description' => 'Issue/dispense blood bags.'],
            'radiology.assignable'    => ['module' => 'Radiology',               'action' => 'Assignable Technician', 'description' => 'User can be assigned as a radiology technician.'],
        ];

        foreach ($customActions as $slug => $data) {
            $permissions[$slug] = Permission::updateOrCreate(
                ['slug' => $slug],
                [
                    'module'      => $data['module'],
                    'action'      => $data['action'],
                    'slug'        => $slug,
                    'description' => $data['description']
                ]
            );
        }

        // 3. Assign Role Permissions
        // Helper to assign permission sets
        $assign = function ($roleSlug, $rules) use ($roles, $permissions) {
            $role = $roles[$roleSlug] ?? null;
            if (!$role) return;

            $pIds = [];
            foreach ($rules as $rule) {
                // Rule can be wildcard e.g., 'patients.*' or full name e.g., 'billing.view'
                if ($rule === '*.*') {
                    foreach ($permissions as $slug => $p) {
                        $pIds[] = $p->id;
                    }
                } elseif (strpos($rule, '.*') !== false) {
                    $prefix = str_replace('.*', '.', $rule);
                    foreach ($permissions as $slug => $p) {
                        if (strpos($slug, $prefix) === 0) {
                            $pIds[] = $p->id;
                        }
                    }
                } else {
                    if (isset($permissions[$rule])) {
                        $pIds[] = $permissions[$rule]->id;
                    }
                }
            }
            $role->permissions()->sync($pIds);
        };

        // Root Admin and Super Admin get all permissions
        $allPerms = ['*.*'];
        $assign('root_admin', $allPerms);
        $assign('super_admin', $allPerms);
        $assign('admin', $allPerms);

        // Doctor
        $assign('doctor', [
            'patients.view', 'patients.edit',
            'appointments.view', 'appointments.edit',
            'queue.view', 'queue.edit',
            'prescriptions.*',
            'admissions.view', 'admissions.edit', 'admissions.create', 'admissions.approve',
            'wards.view',
            'beds.view',
            'lab_reports.view', 'lab_reports.create', 'lab_reports.edit', 'lab_reports.print',
            'lab_tests.view',
            'medical_reports.view', 'medical_reports.print', 'medical_reports.export',
        ]);

        // Nurse
        $assign('nurse', [
            'patients.view', 'patients.edit',
            'appointments.view',
            'queue.view',
            'prescriptions.view',
            'admissions.*',
            'wards.*',
            'beds.*',
            'lab_reports.view',
            'medical_reports.view', 'medical_reports.print', 'medical_reports.export',
        ]);

        // Receptionist
        $assign('receptionist', [
            'patients.view', 'patients.create', 'patients.edit',
            'appointments.view', 'appointments.create', 'appointments.edit',
            'queue.view', 'queue.create', 'queue.edit', 'queue.approve',
            'admissions.view', 'admissions.create',
            'billing.view', 'billing.create', 'billing.print',
            'medical_reports.view', 'medical_reports.print', 'medical_reports.export',
        ]);

        // Pharmacist
        $assign('pharmacist', [
            'patients.view',
            'prescriptions.view', 'prescriptions.approve',
            'medicines.*',
            'units.*',
            'pharmacy_sales.*',
            'medical_reports.view', 'medical_reports.print', 'medical_reports.export',
        ]);

        // Lab Technician
        $assign('lab_technician', [
            'patients.view',
            'lab_reports.*',
            'lab_tests.*',
            'medical_reports.view', 'medical_reports.print', 'medical_reports.export',
        ]);

        // Accountant
        $assign('accountant', [
            'patients.view',
            'billing.*',
            'expenses.*',
            'accounts.*',
            'finance_reports.*',
            'procurement.*',
            'medical_reports.view', 'medical_reports.print', 'medical_reports.export',
        ]);

        // 4. Create Root Admin User
        $rootUser = User::updateOrCreate(
            ['email' => 'root@hospital.com'],
            [
                'name' => 'Root Administrator',
                'email' => 'root@hospital.com',
                'password' => Hash::make('password'),
                'role' => 'root_admin',
                'status' => 1,
            ]
        );

        // 5. Seed default system settings
        $settings = [
            'hospital_name' => 'Hope Memorial Hospital',
            'hospital_email' => 'info@hopememorial.com',
            'hospital_phone' => '+1 (555) 019-2834',
            'hospital_address' => '452 Health Science Pkwy, Suite 100, Metro City',
            'currency_symbol' => '$',
            'currency_code' => 'USD',
            'timezone' => 'UTC',
            'date_format' => 'Y-m-d',
            'time_format' => 'H:i',
            'system_lockdown' => '0',
            'lockdown_message' => 'The Hospital Management System is currently undergoing urgent security maintenance. Access is temporarily restricted. Please contact the IT Helpdesk for critical updates.',
            'session_lifetime' => '120',
            'max_login_attempts' => '5',
            'safety_delete_records' => 'root_admin,super_admin',
            'safety_edit_transactions' => 'root_admin',
            'safety_reverse_payments' => 'root_admin',
            'safety_cancel_admissions' => 'root_admin,super_admin',
            'safety_modify_sales' => 'root_admin',
        ];

        foreach ($settings as $key => $val) {
            Setting::updateOrCreate(['key' => $key], ['value' => $val]);
        }
    }
}
