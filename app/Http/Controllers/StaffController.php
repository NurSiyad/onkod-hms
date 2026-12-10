<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Staff;
use App\Models\User;
use App\Models\Department;
use App\Models\Designation;
use App\Models\Role;
use Illuminate\Support\Facades\Hash;

class StaffController extends Controller
{
    public function index()
    {
        $staffMembers = Staff::with(['department', 'user'])->latest('id')->get();
        return view('staff.index', compact('staffMembers'));
    }

    public function create()
    {
        $departments  = Department::where('status', 1)->get();
        $designations = Designation::where('status', 'active')->orderBy('name')->pluck('name');
        $roles        = Role::where('is_active', true)
                            ->whereNotIn('slug', ['root_admin'])
                            ->orderBy('name')
                            ->get(['id', 'name', 'slug']);
        return view('staff.create', compact('departments', 'designations', 'roles'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'first_name'        => 'required|string|max:255',
            'last_name'         => 'nullable|string|max:255',
            'email'             => 'nullable|email|unique:staff,email',
            'phone'             => 'nullable|string|max:50|regex:/^[0-9+\-\s\(\)]+$/',
            'designation'       => 'required|string',
            'system_role'       => 'nullable|string|exists:roles,slug',
            'department_id'     => 'nullable|exists:departments,id',
            'specialization'    => 'nullable|string',
            'experience_years'  => 'nullable|integer|min:0',
            'basic_salary'      => 'nullable|numeric|min:0',
            'clock_in_time'     => 'nullable|string',
            'clock_out_time'    => 'nullable|string',
            'late_grace_period' => 'nullable|integer|min:0|max:180',
            'has_system_access' => 'boolean',
        ]);

        $fullName = trim($request->first_name);
        $lastNameVal = $request->filled('last_name') ? trim($request->last_name) : '';

        $userId = null;
        if ($request->has_system_access && $request->email) {
            // Use explicitly chosen system role, or derive slug from designation name
            $roleSlug = $request->system_role
                        ?? strtolower(str_replace([' ', '-'], '_', $request->designation));

            // Enforce subscription user limit before creating operational user account
            if ($limitError = \App\Services\SubscriptionLimitService::checkUserCreationLimit($roleSlug)) {
                return redirect()->back()
                    ->withInput()
                    ->withErrors(['subscription' => $limitError])
                    ->with('error', $limitError);
            }

            $user = User::create([
                'name'     => $fullName . ($lastNameVal !== '' ? ' ' . $lastNameVal : ''),
                'email'    => $request->email,
                'password' => Hash::make('password'), // Default password
                'must_change_password' => true,
                'role'     => $roleSlug,
                'phone'    => $request->phone,
            ]);
            $userId = $user->id;
        }

        if ($request->filled('designation')) {
            Designation::firstOrCreate(['name' => trim($request->designation)], ['status' => 'active']);
        }

        app(\App\Services\IdReuseService::class)->create(
            Staff::class,
            [
                'user_id'           => $userId,
                'first_name'        => $fullName,
                'last_name'         => $lastNameVal,
                'email'             => $request->email,
                'phone'             => $request->phone,
                'designation'       => $request->designation,
                'department_id'     => $request->department_id,
                'specialization'    => $request->specialization,
                'experience_years'  => $request->experience_years ?? 0,
                'basic_salary'      => $request->basic_salary ?? 0,
                'clock_in_time'     => $request->clock_in_time,
                'clock_out_time'    => $request->clock_out_time,
                'late_grace_period' => $request->input('late_grace_period', 15),
                'has_system_access' => $request->has('has_system_access'),
            ],
            'Staff member created via StaffController@store'
        );

        return redirect()->route('staff.index')->with('success', 'Staff member added successfully.');
    }

    public function show(Staff $staff)
    {
        $staff->load(['department', 'user']);
        $appointments = $staff->appointments()->with('patient')->latest()->limit(10)->get();
        $prescriptions = $staff->prescriptions()->with('patient')->latest()->limit(10)->get();
        return view('staff.show', compact('staff', 'appointments', 'prescriptions'));
    }

    public function edit(Staff $staff)
    {
        $departments  = Department::where('status', 1)->get();
        $designations = Designation::where('status', 'active')->orderBy('name')->pluck('name');
        $roles        = Role::where('is_active', true)
                            ->whereNotIn('slug', ['root_admin'])
                            ->orderBy('name')
                            ->get(['id', 'name', 'slug']);
        return view('staff.edit', compact('staff', 'departments', 'designations', 'roles'));
    }

    public function update(Request $request, Staff $staff)
    {
        $request->validate([
            'first_name'       => 'required|string|max:255',
            'last_name'        => 'nullable|string|max:255',
            'email'            => 'nullable|email|unique:staff,email,'.$staff->id,
            'phone'            => 'nullable|string|max:50|regex:/^[0-9+\-\s\(\)]+$/',
            'designation'      => 'required|string',
            'department_id'    => 'nullable|exists:departments,id',
            'basic_salary'     => 'nullable|numeric|min:0',
            'clock_in_time'     => 'nullable|string',
            'clock_out_time'    => 'nullable|string',
            'late_grace_period' => 'nullable|integer|min:0|max:180',
            'status'            => 'nullable|boolean',
            'new_password'     => 'nullable|string|min:8|confirmed',
        ]);

        $fullName = trim($request->first_name);
        $lastNameVal = $request->filled('last_name') ? trim($request->last_name) : '';

        $hasAccess = $request->boolean('has_system_access');
        $status    = $request->input('status', 1);

        if ($request->filled('designation')) {
            Designation::firstOrCreate(['name' => trim($request->designation)], ['status' => 'active']);
        }

        $staff->update([
            'first_name'        => $fullName,
            'last_name'         => $lastNameVal,
            'email'             => $request->email,
            'phone'             => $request->phone,
            'designation'       => $request->designation,
            'department_id'     => $request->department_id,
            'specialization'    => $request->specialization,
            'experience_years'  => $request->experience_years ?? 0,
            'basic_salary'      => $request->basic_salary ?? 0,
            'clock_in_time'     => $request->clock_in_time,
            'clock_out_time'    => $request->clock_out_time,
            'late_grace_period' => $request->input('late_grace_period', $staff->late_grace_period ?? 15),
            'has_system_access' => $hasAccess,
            'status'            => $status,
        ]);

        // Handle system login access
        if ($hasAccess && $request->email) {
            if ($staff->user_id && $staff->user) {
                // Update existing user
                $newRole = $request->system_role ?? $staff->user->role;
                // Preserve super_admin / root_admin roles unless explicitly set
                if ($staff->user->isSuperAdmin() && !$request->filled('system_role')) {
                    $newRole = $staff->user->role;
                }

                // If user was previously deactivated, check subscription limit before reactivating
                if ((int) $staff->user->status === 0) {
                    if ($limitError = \App\Services\SubscriptionLimitService::checkUserCreationLimit($newRole)) {
                        return redirect()->back()
                            ->withInput()
                            ->withErrors(['subscription' => $limitError])
                            ->with('error', $limitError);
                    }
                }

                $updates = [
                    'name'   => $fullName . ($lastNameVal !== '' ? ' ' . $lastNameVal : ''),
                    'email'  => $request->email,
                    'role'   => $newRole,
                    'status' => 1,
                ];
                if ($request->filled('new_password')) {
                    $updates['password'] = Hash::make($request->new_password);
                }
                $staff->user->update($updates);
            } else {
                $roleSlug = $request->system_role ?? strtolower(str_replace(' ', '_', $request->designation));

                // Enforce subscription user limit before creating operational user account
                if ($limitError = \App\Services\SubscriptionLimitService::checkUserCreationLimit($roleSlug)) {
                    return redirect()->back()
                        ->withInput()
                        ->withErrors(['subscription' => $limitError])
                        ->with('error', $limitError);
                }

                // Create new user account
                $user = User::create([
                    'name'     => $fullName . ($lastNameVal !== '' ? ' ' . $lastNameVal : ''),
                    'email'    => $request->email,
                    'password' => Hash::make($request->new_password ?? 'password'),
                    'role'     => $roleSlug,
                    'phone'    => $request->phone,
                    'status'   => 1,
                ]);
                $staff->update(['user_id' => $user->id]);
            }
        } elseif (!$hasAccess && $staff->user_id && $staff->user) {
            // Revoke access — deactivate user account EXCEPT for super_admin or root_admin
            // Keeps user identity, historical attribution, and staff link intact
            if (!$staff->user->isSuperAdmin()) {
                $staff->user->update(['status' => 0]);
            }
        } elseif ($staff->user_id && $request->filled('new_password')) {
            // Password change only
            $staff->user->update(['password' => Hash::make($request->new_password)]);
        }

        return redirect()->route('staff.index')->with('success', 'Staff member updated successfully.');
    }

    public function destroy(Staff $staff)
    {
        if ($staff->hasHistoricalActivity()) {
            return back()->with('error', 'Cannot delete staff member because related clinical, payroll, attendance, or operational records exist.');
        }

        return \DB::transaction(function () use ($staff) {
            $lockedStaff = Staff::where('id', $staff->id)->lockForUpdate()->first();
            if (!$lockedStaff) {
                return redirect()->route('staff.index')->with('error', 'Staff member not found.');
            }

            if ($lockedStaff->hasHistoricalActivity()) {
                return back()->with('error', 'Cannot delete staff member because related clinical, payroll, attendance, or operational records exist.');
            }

            $user = $lockedStaff->user;

            // Decouple staff user_id first to prevent cascade delete on users table
            $lockedStaff->update(['user_id' => null]);

            // Release primary key to ID reuse pool prior to deletion
            app(\App\Services\IdReuseService::class)->release(
                $lockedStaff,
                'Staff member deleted via StaffController@destroy'
            );

            $lockedStaff->delete();

            if ($user) {
                // If user has any historical, financial, clinical, or audit activity, deactivate instead of deleting
                if ($user->hasHistoricalActivity() || $user->isSuperAdmin()) {
                    $user->update(['status' => 0]);
                } else {
                    $user->delete();
                }
            }

            return redirect()->route('staff.index')->with('success', 'Staff member deleted successfully.');
        });
    }

    public function downloadTemplate()
    {
        if (auth()->check() && !auth()->user()->isRootAdmin() && !auth()->user()->hasPermission('staff.create')) {
            abort(403, 'Unauthorized action. You do not have permission to import staff members.');
        }

        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="staff_bulk_import_template.csv"',
        ];

        $columns = [
            'First Name', 'Last Name', 'Designation', 'Department', 'Phone', 'Email', 'Specialization', 'Experience Years', 'Basic Salary', 'Joining Date', 'Employment Type', 'Address'
        ];

        $callback = function() use ($columns) {
            $file = fopen('php://output', 'w');
            fputcsv($file, $columns);
            fputcsv($file, ['Robert', 'Johnson', 'Doctor', 'Cardiology', '+12223334', 'robert.j@hospital.com', 'Interventional Cardiology', '8', '8500.00', '2024-01-15', 'full_time', '88 Maple Ave']);
            fputcsv($file, ['Emily', 'Davis', 'Nurse', 'Emergency', '+14445556', 'emily.d@hospital.com', 'Trauma Care', '4', '4200.00', '2024-03-01', 'full_time', '12 Oak Rd']);
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function import(Request $request)
    {
        if (auth()->check() && !auth()->user()->isRootAdmin() && !auth()->user()->hasPermission('staff.create')) {
            abort(403, 'Unauthorized action. You do not have permission to import staff members.');
        }

        $request->validate([
            'import_file' => 'required|file|mimes:csv,txt|max:2048',
        ]);

        $file = $request->file('import_file');
        $filePath = $file->getRealPath();

        $handle = fopen($filePath, 'r');
        if ($handle === false) {
            return redirect()->back()->with('error', 'Unable to open the uploaded file.');
        }

        $headers = fgetcsv($handle);
        if ($headers === false || empty($headers) || (count($headers) === 1 && trim((string)$headers[0]) === '')) {
            fclose($handle);
            return redirect()->back()->with('error', 'The uploaded file is empty.');
        }

        $headers = array_map(function($h) {
            return trim(preg_replace('/[\x00-\x1F\x7F-\x9F\xEF\xBB\xBF]/', '', (string)$h));
        }, $headers);

        $expected = [
            'first_name'       => ['first name', 'first_name', 'firstname', 'first'],
            'last_name'        => ['last name', 'last_name', 'lastname', 'surname', 'last'],
            'designation'      => ['designation', 'job title', 'title', 'role'],
            'department'       => ['department', 'dept', 'department name'],
            'phone'            => ['phone', 'phone number', 'contact', 'telephone', 'mobile'],
            'email'            => ['email', 'email address'],
            'specialization'   => ['specialization', 'specialty'],
            'experience_years' => ['experience years', 'experience_years', 'experience', 'experience (years)'],
            'basic_salary'     => ['basic salary', 'basic_salary', 'salary'],
            'joining_date'     => ['joining date', 'joining_date', 'date of joining', 'joining date (yyyy-mm-dd)'],
            'employment_type'  => ['employment type', 'employment_type', 'type'],
            'address'          => ['address', 'residential address'],
        ];

        $indexMap = [];
        foreach ($expected as $field => $synonyms) {
            foreach ($headers as $idx => $header) {
                if (in_array(strtolower($header), $synonyms)) {
                    $indexMap[$field] = $idx;
                    break;
                }
            }
        }

        $missingHeaders = [];
        if (!isset($indexMap['first_name']))  $missingHeaders[] = 'First Name';
        if (!isset($indexMap['last_name']))   $missingHeaders[] = 'Last Name';
        if (!isset($indexMap['designation'])) $missingHeaders[] = 'Designation';

        if (!empty($missingHeaders)) {
            fclose($handle);
            return redirect()->back()->with('error', 'The CSV file is missing required header(s): ' . implode(', ', $missingHeaders) . '.');
        }

        $errors = [];
        $rowCount = 1;
        $importedCount = 0;
        $seenEmails = [];
        $seenNamePhone = [];
        $maxRows = 1000;

        \Illuminate\Support\Facades\DB::beginTransaction();

        try {
            while (($row = fgetcsv($handle)) !== false) {
                $rowCount++;
                if ($rowCount > ($maxRows + 1)) {
                    $errors[] = "File exceeds the maximum allowed limit of {$maxRows} data rows.";
                    break;
                }

                if (empty(array_filter($row, fn($val) => trim((string)$val) !== ''))) {
                    continue;
                }

                $firstName       = isset($indexMap['first_name']) && isset($row[$indexMap['first_name']]) ? trim($row[$indexMap['first_name']]) : '';
                $lastName        = isset($indexMap['last_name']) && isset($row[$indexMap['last_name']]) ? trim($row[$indexMap['last_name']]) : '';
                $designation     = isset($indexMap['designation']) && isset($row[$indexMap['designation']]) ? trim($row[$indexMap['designation']]) : '';
                $departmentName  = isset($indexMap['department']) && isset($row[$indexMap['department']]) ? trim($row[$indexMap['department']]) : '';
                $phone           = isset($indexMap['phone']) && isset($row[$indexMap['phone']]) ? trim($row[$indexMap['phone']]) : null;
                $email           = isset($indexMap['email']) && isset($row[$indexMap['email']]) ? trim($row[$indexMap['email']]) : null;
                $specialization  = isset($indexMap['specialization']) && isset($row[$indexMap['specialization']]) ? trim($row[$indexMap['specialization']]) : null;
                $experienceRaw   = isset($indexMap['experience_years']) && isset($row[$indexMap['experience_years']]) ? trim($row[$indexMap['experience_years']]) : '0';
                $salaryRaw       = isset($indexMap['basic_salary']) && isset($row[$indexMap['basic_salary']]) ? trim($row[$indexMap['basic_salary']]) : '0';
                $joiningDateRaw  = isset($indexMap['joining_date']) && isset($row[$indexMap['joining_date']]) ? trim($row[$indexMap['joining_date']]) : '';
                $employmentTypeRaw = isset($indexMap['employment_type']) && isset($row[$indexMap['employment_type']]) ? trim($row[$indexMap['employment_type']]) : 'full_time';
                $address         = isset($indexMap['address']) && isset($row[$indexMap['address']]) ? trim($row[$indexMap['address']]) : null;

                if ($phone === '') $phone = null;
                if ($email === '') $email = null;
                if ($specialization === '') $specialization = null;
                if ($address === '') $address = null;

                // 1. Required fields
                if ($firstName === '') {
                    $errors[] = "Row {$rowCount}: First Name is required.";
                }
                if ($lastName === '') {
                    $errors[] = "Row {$rowCount}: Last Name is required.";
                }
                if ($designation === '') {
                    $errors[] = "Row {$rowCount}: Designation is required.";
                }

                // 2. Department resolution
                $departmentId = null;
                if ($departmentName !== '') {
                    $dept = Department::whereRaw('LOWER(name) = ?', [strtolower($departmentName)])->first();
                    if (!$dept) {
                        $errors[] = "Row {$rowCount}: Department '{$departmentName}' does not exist in the system.";
                    } else {
                        $departmentId = $dept->id;
                    }
                }

                // 3. Employment type validation
                $employmentType = strtolower($employmentTypeRaw ?: 'full_time');
                if (!in_array($employmentType, ['full_time', 'part_time', 'contract', 'intern'])) {
                    $errors[] = "Row {$rowCount}: Invalid employment type '{$employmentTypeRaw}'. Allowed values: full_time, part_time, contract, intern.";
                }

                // 4. Experience years validation
                $experienceYears = 0;
                if ($experienceRaw !== '' && $experienceRaw !== '0') {
                    if (!ctype_digit($experienceRaw) || (int)$experienceRaw < 0) {
                        $errors[] = "Row {$rowCount}: Experience years must be a non-negative integer.";
                    } else {
                        $experienceYears = (int)$experienceRaw;
                    }
                }

                // 5. Basic salary validation
                $basicSalary = 0.00;
                if ($salaryRaw !== '' && $salaryRaw !== '0') {
                    if (!is_numeric($salaryRaw) || (float)$salaryRaw < 0) {
                        $errors[] = "Row {$rowCount}: Basic salary must be a non-negative number.";
                    } else {
                        $basicSalary = (float)$salaryRaw;
                    }
                }

                // 6. Joining date validation
                $joiningDate = null;
                if ($joiningDateRaw !== '') {
                    $parsedTime = strtotime($joiningDateRaw);
                    if ($parsedTime === false || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $joiningDateRaw)) {
                        $errors[] = "Row {$rowCount}: Joining date format is invalid. Use YYYY-MM-DD.";
                    } else {
                        $joiningDate = date('Y-m-d', $parsedTime);
                    }
                }

                // 7. Phone validation
                if ($phone !== null) {
                    if (strlen($phone) > 50 || !preg_match('/^[0-9+\-\s\(\)]+$/', $phone)) {
                        $errors[] = "Row {$rowCount}: Phone number format is invalid.";
                    }
                }

                // 8. Email validation & duplicate check
                if ($email !== null) {
                    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                        $errors[] = "Row {$rowCount}: Email format is invalid.";
                    } else {
                        $lowerEmail = strtolower($email);
                        if (in_array($lowerEmail, $seenEmails)) {
                            $errors[] = "Row {$rowCount}: Duplicate email '{$email}' within the uploaded file.";
                        } else {
                            $seenEmails[] = $lowerEmail;
                        }
                        if (Staff::where('email', $email)->exists()) {
                            $errors[] = "Row {$rowCount}: A staff member with email '{$email}' already exists in the system.";
                        }
                    }
                }

                // 9. Name + Phone duplicate check
                if ($firstName !== '' && $lastName !== '' && $phone !== null) {
                    $npKey = strtolower($firstName . '|' . $lastName . '|' . $phone);
                    if (in_array($npKey, $seenNamePhone)) {
                        $errors[] = "Row {$rowCount}: Duplicate staff member '{$firstName} {$lastName}' with phone '{$phone}' within the uploaded file.";
                    } else {
                        $seenNamePhone[] = $npKey;
                    }
                    if (Staff::where('first_name', $firstName)->where('last_name', $lastName)->where('phone', $phone)->exists()) {
                        $errors[] = "Row {$rowCount}: A staff member with name '{$firstName} {$lastName}' and phone '{$phone}' already exists.";
                    }
                }

                // If no errors so far, auto-create designation and insert staff profile
                if (empty($errors)) {
                    Designation::firstOrCreate(['name' => trim($designation)], ['status' => 'active']);

                    // Directory-only record: user_id is strictly null, has_system_access is strictly false
                    app(\App\Services\IdReuseService::class)->create(
                        Staff::class,
                        [
                            'user_id'           => null,
                            'has_system_access' => false,
                            'status'            => true,
                            'first_name'        => $firstName,
                            'last_name'         => $lastName,
                            'designation'       => $designation,
                            'department_id'     => $departmentId,
                            'phone'             => $phone,
                            'email'             => $email,
                            'specialization'    => $specialization,
                            'experience_years'  => $experienceYears,
                            'basic_salary'      => $basicSalary,
                            'joining_date'      => $joiningDate,
                            'employment_type'   => $employmentType,
                            'address'           => $address,
                        ],
                        'Staff member created via bulk import'
                    );
                    $importedCount++;
                }
            }

            fclose($handle);

            if (!empty($errors)) {
                \Illuminate\Support\Facades\DB::rollBack();
                return redirect()->back()->withErrors($errors)->with('error', 'Bulk import failed due to validation errors.');
            }

            if ($importedCount === 0) {
                \Illuminate\Support\Facades\DB::rollBack();
                return redirect()->back()->with('error', 'The uploaded file contains no data rows.');
            }

            \Illuminate\Support\Facades\DB::commit();

            return redirect()->route('staff.index')->with('success', "Bulk import completed successfully! {$importedCount} staff members imported.");

        } catch (\Throwable $e) {
            fclose($handle);
            \Illuminate\Support\Facades\DB::rollBack();
            return redirect()->back()->with('error', 'Database error during import: ' . $e->getMessage());
        }
    }
}
