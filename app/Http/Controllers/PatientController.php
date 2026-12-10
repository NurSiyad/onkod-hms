<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Patient;
use App\Models\Maternity;
use App\Models\BloodRequest;
use App\Models\BloodIssue;

class PatientController extends Controller
{
    public function index()
    {
        $patients = Patient::with('appointments')->latest()->get();
        return view('patients.index', compact('patients'));
    }

    public function create()
    {
        return view('patients.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'first_name' => 'required|string|max:255',
            'last_name' => 'nullable|string|max:255',
            'email' => 'nullable|email|unique:patients,email',
            'phone' => 'nullable|string|max:50|regex:/^[0-9+\-\s\(\)]+$/',
            'address' => 'nullable|string',
            'age' => 'nullable|integer|min:0|max:150',
            'dob' => 'nullable|date',
            'gender' => 'required|in:Male,Female',
            'blood_group' => 'nullable|string',
        ]);

        // Precedence rule: manually selected/submitted DOB takes absolute precedence.
        // Age is only a fallback helper when age is provided and DOB is empty.
        $dob = $request->dob;
        if (empty($dob) && $request->filled('age')) {
            $age = (int) $request->age;
            $today = now();
            $birthYear = $today->year - $age;
            $month = $today->format('m');
            $day = $today->format('d');
            // Handle leap year edge case (if today is Feb 29 and birth year is not a leap year)
            if ($today->month === 2 && $today->day === 29 && !\Carbon\Carbon::create($birthYear, 1, 1)->isLeapYear()) {
                $day = '28';
            }
            $dob = sprintf('%04d-%s-%s', $birthYear, $month, $day);
        }

        $fullName = trim($request->first_name);
        $lastNameVal = $request->filled('last_name') ? trim($request->last_name) : '';

        // Duplicate prevention: Check matching name + phone OR matching name + DOB
        $dupQuery = Patient::where(function($q) use ($fullName, $lastNameVal) {
            $q->where('first_name', $fullName)
              ->orWhereRaw("TRIM(CONCAT(first_name, ' ', COALESCE(last_name, ''))) = ?", [$fullName]);
        });
        
        $dupExists = $dupQuery->where(function($q) use ($request, $dob) {
            $hasCondition = false;
            if ($request->filled('phone')) {
                $q->where('phone', trim($request->phone));
                $hasCondition = true;
            }
            if (!empty($dob)) {
                if ($hasCondition) {
                    $q->orWhere('dob', $dob);
                } else {
                    $q->where('dob', $dob);
                    $hasCondition = true;
                }
            }
            if (!$hasCondition) {
                // If neither phone nor DOB is provided, prevent exact match on same address if address exists
                if ($request->filled('address')) {
                    $q->where('address', trim($request->address));
                } else {
                    $q->whereRaw('1 = 0'); // Don't block solely on name if no other identifiers exist
                }
            }
        })->exists();

        if ($dupExists) {
            return back()->withInput()->withErrors([
                'first_name' => 'A patient with this name and identifying details (phone/DOB) already exists in the system.'
            ]);
        }

        Patient::create([
            'first_name' => $fullName,
            'last_name' => $lastNameVal,
            'email' => $request->email,
            'phone' => $request->phone,
            'address' => $request->address,
            'dob' => $dob,
            'gender' => $request->gender,
            'blood_group' => $request->blood_group,
            'medical_history' => $request->medical_history,
        ]);

        return redirect()->route('patients.index')->with('success', 'Patient registered successfully.');
    }

    public function show(Patient $patient)
    {
        $user = auth()->user();

        $tabConfig = [
            'appointments'   => ['action' => 'patients.tab_appointments',   'target_perm' => 'appointments.view'],
            'admissions'     => ['action' => 'patients.tab_admissions',     'target_perm' => 'admissions.view'],
            'emergency'      => ['action' => 'patients.tab_emergency',      'target_perm' => 'emergency.view'],
            'bills'          => ['action' => 'patients.tab_bills',          'target_perm' => 'billing.view'],
            'prescriptions'  => ['action' => 'patients.tab_prescriptions',  'target_perm' => 'prescriptions.view'],
            'pharmacy'       => ['action' => 'patients.tab_pharmacy',       'target_perm' => 'pharmacy_sales.view'],
            'labs'           => ['action' => 'patients.tab_labs',           'target_perm' => 'lab_reports.view'],
            'radiology'      => ['action' => 'patients.tab_radiology',      'target_perm' => 'radiology.view'],
            'operations'     => ['action' => 'patients.tab_operations',     'target_perm' => 'operations.view'],
            'referrals'      => ['action' => 'patients.tab_referrals',      'target_perm' => 'referrals.view'],
            'ambulance'      => ['action' => 'patients.tab_ambulance',      'target_perm' => 'ambulance.view'],
            'maternity'      => ['action' => 'patients.tab_maternity',      'target_perm' => 'maternity.view'],
            'blood_requests' => ['action' => 'patients.tab_blood_requests', 'target_perm' => 'blood_bank.view'],
            'blood_issues'   => ['action' => 'patients.tab_blood_issues',   'target_perm' => 'blood_bank.view'],
        ];

        $visibleTabs = [];
        $canOpenTabRecord = [];
        foreach ($tabConfig as $tabKey => $cfg) {
            $visibleTabs[$tabKey] = $user->isRootAdmin() || $user->canShowAction($cfg['action']);
            $canOpenTabRecord[$tabKey] = $user->isRootAdmin() || $user->hasPermission($cfg['target_perm']);
        }

        $appointments      = $visibleTabs['appointments']   ? $patient->appointments()->with(['staff', 'department'])->latest()->get() : collect();
        $admissions        = $visibleTabs['admissions']     ? $patient->admissions()->with(['ward', 'bed', 'staff'])->latest()->get() : collect();
        $emergencyCases    = $visibleTabs['emergency']      ? $patient->emergencyCases()->with(['staff'])->latest()->get() : collect();
        $bills             = $visibleTabs['bills']          ? \App\Models\Bill::where('patient_id', $patient->id)->latest()->get() : collect();
        $prescriptions     = $visibleTabs['prescriptions']  ? \App\Models\Prescription::where('patient_id', $patient->id)->with('staff')->latest()->get() : collect();
        $pharmacySales     = $visibleTabs['pharmacy']       ? \App\Models\PharmacySale::where('patient_id', $patient->id)->latest()->get() : collect();
        $labReports        = $visibleTabs['labs']
            ? \App\Models\LabReport::where('patient_id', $patient->id)
                ->when($user->isLabTechnician(), fn($q) => $q->where('is_released', true))
                ->with(['bill', 'staff', 'labTest'])->latest()->get()
            : collect();
        $applyRadiologyTechScope = !$user->isAdmin()
            && !$user->isRootAdmin()
            && ($user->isRadiologyTechnician()
                || (!$user->isReceptionist() && !$user->isDoctor() && $user->hasPermission('radiology.assignable')));
        $radRequests       = $visibleTabs['radiology']
            ? \App\Models\RadiologyRequest::where('patient_id', $patient->id)
                ->when($applyRadiologyTechScope, fn($q) => $q->visibleToTechnician($user))
                ->with(['bill'])->latest()->get()
            : collect();
        $operations        = $visibleTabs['operations']     ? $patient->operations()->with(['surgeon'])->latest()->get() : collect();
        $referrals         = $visibleTabs['referrals']      ? $patient->referrals()->with(['referringStaff', 'receivingStaff'])->latest()->get() : collect();
        $ambulanceRequests = $visibleTabs['ambulance']      ? \App\Models\AmbulanceRequest::where('patient_id', $patient->id)->latest()->get() : collect();
        $maternities       = $visibleTabs['maternity']      ? Maternity::where('patient_id', $patient->id)->with(['attendingDoctor', 'ancVisits', 'deliveries'])->latest()->get() : collect();
        $bloodRequests     = $visibleTabs['blood_requests'] ? BloodRequest::where('patient_id', $patient->id)->with(['doctor', 'department', 'issues'])->latest()->get() : collect();
        $bloodIssues       = $visibleTabs['blood_issues']   ? BloodIssue::where('patient_id', $patient->id)->with(['bloodRequest', 'issuedBy', 'bill'])->latest()->get() : collect();

        return view('patients.show', compact(
            'patient',
            'visibleTabs',
            'canOpenTabRecord',
            'appointments',
            'admissions',
            'emergencyCases',
            'bills',
            'prescriptions',
            'pharmacySales',
            'labReports',
            'radRequests',
            'operations',
            'referrals',
            'ambulanceRequests',
            'maternities',
            'bloodRequests',
            'bloodIssues'
        ));
    }

    public function edit(Patient $patient)
    {
        return view('patients.edit', compact('patient'));
    }

    public function update(Request $request, Patient $patient)
    {
        $request->validate([
            'first_name' => 'required|string|max:255',
            'last_name' => 'nullable|string|max:255',
            'email' => 'nullable|email|unique:patients,email,' . $patient->id,
            'phone' => 'nullable|string|max:50|regex:/^[0-9+\-\s\(\)]+$/',
            'address' => 'nullable|string',
            'dob' => 'nullable|date',
            'gender' => 'required|in:Male,Female,Other',
            'blood_group' => 'nullable|string',
        ]);

        $fullName = trim($request->first_name);
        $lastNameVal = $request->filled('last_name') ? trim($request->last_name) : '';

        // Duplicate prevention: Check matching name + phone OR matching name + DOB (excluding self)
        $dupQuery = Patient::where('id', '!=', $patient->id)
            ->where(function($q) use ($fullName, $lastNameVal) {
                $q->where('first_name', $fullName)
                  ->orWhereRaw("TRIM(CONCAT(first_name, ' ', COALESCE(last_name, ''))) = ?", [$fullName]);
            });
        
        $dupExists = $dupQuery->where(function($q) use ($request) {
            $hasCondition = false;
            if ($request->filled('phone')) {
                $q->where('phone', trim($request->phone));
                $hasCondition = true;
            }
            if ($request->filled('dob')) {
                if ($hasCondition) {
                    $q->orWhere('dob', $request->dob);
                } else {
                    $q->where('dob', $request->dob);
                    $hasCondition = true;
                }
            }
            if (!$hasCondition) {
                if ($request->filled('address')) {
                    $q->where('address', trim($request->address));
                } else {
                    $q->whereRaw('1 = 0');
                }
            }
        })->exists();

        if ($dupExists) {
            return back()->withInput()->withErrors([
                'first_name' => 'Another patient with this name and identifying details (phone/DOB) already exists in the system.'
            ]);
        }

        $patient->update([
            'first_name' => $fullName,
            'last_name' => $lastNameVal,
            'email' => $request->email,
            'phone' => $request->phone,
            'address' => $request->address,
            'dob' => $request->dob,
            'gender' => $request->gender,
            'blood_group' => $request->blood_group,
            'medical_history' => $request->medical_history,
        ]);

        return redirect()->route('patients.show', $patient->id)->with('success', 'Patient updated successfully.');
    }

    public function destroy(Patient $patient)
    {
        if ($patient->hasMeaningfulHistory()) {
            return back()->with('error', 'Cannot delete patient because related clinical, financial, or historical records exist.');
        }

        $releasedId = $patient->id;

        \Illuminate\Support\Facades\DB::transaction(function () use ($patient, $releasedId) {
            $patient->delete();
            \App\Models\ReusablePatientId::firstOrCreate([
                'patient_id' => $releasedId,
            ], [
                'reason' => 'Released on safe immediate deletion',
            ]);
        });

        return redirect()->route('patients.index')->with('success', 'Patient record deleted successfully.');
    }

    public function viewFile(Request $request)
    {
        $fileParam = $request->query('file') ?? $request->query('path');
        if (!$fileParam) {
            abort(400, 'File parameter is missing.');
        }

        $cleanPath = ltrim(str_replace(['..', '\\'], ['', '/'], $fileParam), '/');
        
        $storagePath = storage_path('app/public/' . $cleanPath);
        if (!file_exists($storagePath)) {
            $storagePath = storage_path('app/' . $cleanPath);
        }
        if (!file_exists($storagePath)) {
            $storagePath = public_path('storage/' . $cleanPath);
        }

        if (!file_exists($storagePath) || !is_file($storagePath)) {
            abort(404, 'Requested patient file does not exist.');
        }

        $mimeType = mime_content_type($storagePath) ?: 'application/octet-stream';

        return response()->file($storagePath, [
            'Content-Type' => $mimeType,
            'Content-Disposition' => 'inline; filename="' . basename($storagePath) . '"',
        ]);
    }

    public function downloadFile(Request $request)
    {
        $fileParam = $request->query('file') ?? $request->query('path');
        if (!$fileParam) {
            abort(400, 'File parameter is missing.');
        }

        $cleanPath = ltrim(str_replace(['..', '\\'], ['', '/'], $fileParam), '/');
        
        $storagePath = storage_path('app/public/' . $cleanPath);
        if (!file_exists($storagePath)) {
            $storagePath = storage_path('app/' . $cleanPath);
        }
        if (!file_exists($storagePath)) {
            $storagePath = public_path('storage/' . $cleanPath);
        }

        if (!file_exists($storagePath) || !is_file($storagePath)) {
            abort(404, 'Requested patient file does not exist.');
        }

        return response()->download($storagePath, basename($storagePath));
    }

    public function downloadTemplate()
    {
        if (auth()->check() && !auth()->user()->isRootAdmin() && !auth()->user()->hasPermission('patients.create')) {
            abort(403, 'Unauthorized action. You do not have permission to import patients.');
        }

        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="patients_bulk_import_template.csv"',
        ];

        $columns = [
            'First Name', 'Last Name', 'Gender', 'Date of Birth', 'Age', 'Phone', 'Email', 'Blood Group', 'Address', 'Medical History'
        ];

        $callback = function() use ($columns) {
            $file = fopen('php://output', 'w');
            fputcsv($file, $columns);
            fputcsv($file, ['John', 'Doe', 'Male', '1990-05-15', '', '+1234567890', 'john.doe@example.com', 'O+', '123 Main St', 'No known allergies']);
            fputcsv($file, ['Jane', 'Smith', 'Female', '', '32', '+1987654321', 'jane.smith@example.com', 'A+', '456 Elm St', 'Asthma']);
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function import(Request $request)
    {
        if (auth()->check() && !auth()->user()->isRootAdmin() && !auth()->user()->hasPermission('patients.create')) {
            abort(403, 'Unauthorized action. You do not have permission to import patients.');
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
            'first_name'      => ['first name', 'first_name', 'firstname', 'first'],
            'last_name'       => ['last name', 'last_name', 'lastname', 'surname', 'last'],
            'gender'          => ['gender', 'sex'],
            'dob'             => ['date of birth', 'dob', 'birth date', 'birthdate', 'date of birth (yyyy-mm-dd)'],
            'age'             => ['age'],
            'phone'           => ['phone', 'phone number', 'contact', 'telephone', 'mobile'],
            'email'           => ['email', 'email address'],
            'blood_group'     => ['blood group', 'blood_group', 'blood type', 'bloodtype'],
            'address'         => ['address', 'residential address'],
            'medical_history' => ['medical history', 'medical_history', 'history', 'notes'],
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
        if (!isset($indexMap['first_name'])) $missingHeaders[] = 'First Name';
        if (!isset($indexMap['last_name']))  $missingHeaders[] = 'Last Name';
        if (!isset($indexMap['gender']))     $missingHeaders[] = 'Gender';

        if (!empty($missingHeaders)) {
            fclose($handle);
            return redirect()->back()->with('error', 'The CSV file is missing required header(s): ' . implode(', ', $missingHeaders) . '.');
        }

        $errors = [];
        $rowCount = 1;
        $importedCount = 0;
        $seenInFile = [];
        $seenEmails = [];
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

                $firstName = isset($indexMap['first_name']) && isset($row[$indexMap['first_name']]) ? trim($row[$indexMap['first_name']]) : '';
                $lastName  = isset($indexMap['last_name']) && isset($row[$indexMap['last_name']]) ? trim($row[$indexMap['last_name']]) : '';
                $genderRaw = isset($indexMap['gender']) && isset($row[$indexMap['gender']]) ? trim($row[$indexMap['gender']]) : '';
                $dobRaw    = isset($indexMap['dob']) && isset($row[$indexMap['dob']]) ? trim($row[$indexMap['dob']]) : '';
                $ageRaw    = isset($indexMap['age']) && isset($row[$indexMap['age']]) ? trim($row[$indexMap['age']]) : '';
                $phone     = isset($indexMap['phone']) && isset($row[$indexMap['phone']]) ? trim($row[$indexMap['phone']]) : null;
                $email     = isset($indexMap['email']) && isset($row[$indexMap['email']]) ? trim($row[$indexMap['email']]) : null;
                $bloodGroup= isset($indexMap['blood_group']) && isset($row[$indexMap['blood_group']]) ? trim($row[$indexMap['blood_group']]) : null;
                $address   = isset($indexMap['address']) && isset($row[$indexMap['address']]) ? trim($row[$indexMap['address']]) : null;
                $medHistory= isset($indexMap['medical_history']) && isset($row[$indexMap['medical_history']]) ? trim($row[$indexMap['medical_history']]) : null;

                if ($phone === '') $phone = null;
                if ($email === '') $email = null;
                if ($bloodGroup === '') $bloodGroup = null;
                if ($address === '') $address = null;
                if ($medHistory === '') $medHistory = null;

                if ($firstName === '') {
                    $errors[] = "Row {$rowCount}: First Name is required.";
                }
                if ($lastName === '') {
                    $errors[] = "Row {$rowCount}: Last Name is required.";
                }

                $gender = ucfirst(strtolower($genderRaw));
                if (!in_array($gender, ['Male', 'Female'])) {
                    $errors[] = "Row {$rowCount}: Gender must be 'Male' or 'Female'.";
                }

                $dob = null;
                if ($dobRaw !== '') {
                    $parsedTime = strtotime($dobRaw);
                    if ($parsedTime === false || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $dobRaw)) {
                        $errors[] = "Row {$rowCount}: Date of Birth format is invalid. Use YYYY-MM-DD.";
                    } elseif (date('Y-m-d', $parsedTime) > date('Y-m-d')) {
                        $errors[] = "Row {$rowCount}: Date of Birth cannot be in the future.";
                    } else {
                        $dob = date('Y-m-d', $parsedTime);
                    }
                } elseif ($ageRaw !== '') {
                    if (!ctype_digit($ageRaw) || (int)$ageRaw < 0 || (int)$ageRaw > 150) {
                        $errors[] = "Row {$rowCount}: Age must be an integer between 0 and 150.";
                    } else {
                        $age = (int) $ageRaw;
                        $today = now();
                        $birthYear = $today->year - $age;
                        $month = $today->format('m');
                        $day = $today->format('d');
                        if ($today->month === 2 && $today->day === 29 && !\Carbon\Carbon::create($birthYear, 1, 1)->isLeapYear()) {
                            $day = '28';
                        }
                        $dob = sprintf('%04d-%s-%s', $birthYear, $month, $day);
                    }
                }

                if ($phone !== null) {
                    if (strlen($phone) > 50 || !preg_match('/^[0-9+\-\s\(\)]+$/', $phone)) {
                        $errors[] = "Row {$rowCount}: Phone number format is invalid.";
                    }
                }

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
                        if (Patient::where('email', $email)->exists()) {
                            $errors[] = "Row {$rowCount}: A patient with email '{$email}' already exists in the system.";
                        }
                    }
                }

                if ($bloodGroup !== null) {
                    $normalizedBg = strtoupper($bloodGroup);
                    if (!in_array($normalizedBg, ['A+','A-','B+','B-','O+','O-','AB+','AB-'])) {
                        $errors[] = "Row {$rowCount}: Invalid blood group '{$bloodGroup}'. Allowed values: A+, A-, B+, B-, O+, O-, AB+, AB-.";
                    } else {
                        $bloodGroup = $normalizedBg;
                    }
                }

                if ($firstName !== '' && $lastName !== '') {
                    $dupKey = null;
                    if ($phone !== null) {
                        $dupKey = strtolower($firstName . '|' . $lastName . '|phone:' . $phone);
                    } elseif ($dob !== null) {
                        $dupKey = strtolower($firstName . '|' . $lastName . '|dob:' . $dob);
                    } elseif ($address !== null) {
                        $dupKey = strtolower($firstName . '|' . $lastName . '|addr:' . $address);
                    }
                    if ($dupKey !== null) {
                        if (in_array($dupKey, $seenInFile)) {
                            $errors[] = "Row {$rowCount}: Duplicate patient record '{$firstName} {$lastName}' within the uploaded file.";
                        } else {
                            $seenInFile[] = $dupKey;
                        }
                    }

                    $dupQuery = Patient::where('first_name', $firstName)
                        ->where('last_name', $lastName);
                    
                    $dupExists = $dupQuery->where(function($q) use ($phone, $dob, $address) {
                        $hasCondition = false;
                        if ($phone !== null) {
                            $q->where('phone', $phone);
                            $hasCondition = true;
                        }
                        if ($dob !== null) {
                            if ($hasCondition) {
                                $q->orWhere('dob', $dob);
                            } else {
                                $q->where('dob', $dob);
                                $hasCondition = true;
                            }
                        }
                        if (!$hasCondition) {
                            if ($address !== null) {
                                $q->where('address', $address);
                            } else {
                                $q->whereRaw('1 = 0');
                            }
                        }
                    })->exists();

                    if ($dupExists) {
                        $errors[] = "Row {$rowCount}: A patient with name '{$firstName} {$lastName}' and identifying details (phone/DOB) already exists.";
                    }
                }

                if (empty($errors)) {
                    Patient::create([
                        'first_name'      => $firstName,
                        'last_name'       => $lastName,
                        'email'           => $email,
                        'phone'           => $phone,
                        'address'         => $address,
                        'dob'             => $dob,
                        'gender'          => $gender,
                        'blood_group'     => $bloodGroup,
                        'medical_history' => $medHistory,
                    ]);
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

            return redirect()->route('patients.index')->with('success', "Bulk import completed successfully! {$importedCount} patients imported.");

        } catch (\Throwable $e) {
            fclose($handle);
            \Illuminate\Support\Facades\DB::rollBack();
            return redirect()->back()->with('error', 'Database error during import: ' . $e->getMessage());
        }
    }
}
