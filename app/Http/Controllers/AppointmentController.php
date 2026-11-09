<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Appointment;
use App\Models\Staff;
use App\Models\Patient;
use App\Models\Department;
use App\Models\Account;
use App\Models\Role;
use App\Observers\AccountingObserver;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;

class AppointmentController extends Controller
{
    public function index()
    {
        $user  = auth()->user();
        $query = Appointment::with(['patient', 'staff.user', 'department', 'bills']);

        if ($user->isDoctor()) {
            $query->whereHas('staff', function ($q) use ($user) {
                $q->where('user_id', $user->id);
            });
        }

        $appointments = $query->latest()->get();

        // Compute the initial hash of the rendered rows using the same md5 as liveJson().
        // This is passed to the blade so the client-side poll can compare against
        // the server-side hash without needing a separate hash algorithm.
        $initialRowsHtml = view('appointments.partials.rows', compact('appointments'))->render();
        $initialHash = md5($initialRowsHtml);

        // Data for the Quick Appointment modal
        $doctorSlugs = Role::slugsForSystemRole('doctor');
        $doctors     = Staff::with('user')
            ->where('status', 1)
            ->where(function ($q) use ($doctorSlugs) {
                $q->where('designation', 'Doctor')
                  ->orWhere('designation', 'Consultant')
                  ->orWhere('designation', 'Specialist')
                  ->orWhereHas('user', function ($uq) use ($doctorSlugs) {
                      $uq->whereIn('role', $doctorSlugs);
                  });
            })
            ->orderBy('first_name')
            ->get();
        $departments = Department::where('status', 1)->get();
        $accounts    = Account::orderBy('name')->get();

        return view('appointments.index', compact('appointments', 'doctors', 'departments', 'accounts', 'initialHash'));
    }

    public function liveJson()
    {
        $user  = auth()->user();
        $query = Appointment::with(['patient', 'staff.user', 'department', 'bills']);

        if ($user->isDoctor()) {
            $query->whereHas('staff', function ($q) use ($user) {
                $q->where('user_id', $user->id);
            });
        }

        $appointments = $query->latest()->get();
        $html = view('appointments.partials.rows', compact('appointments'))->render();

        return response()->json([
            'hash' => md5($html),
            'html' => $html,
        ]);
    }

    public function getNextToken(Request $request)
    {
        $date    = $request->query('date', date('Y-m-d'));
        $staffId = $request->query('staff_id') ? (int) $request->query('staff_id') : null;
        $enabled = (bool) \App\Models\Setting::get('appointment_token_enabled', '1');

        if (!$enabled) {
            return response()->json(['next_token' => null, 'enabled' => false]);
        }

        $nextToken = Appointment::getNextTokenCardNo($date, $staffId);
        return response()->json(['next_token' => $nextToken, 'enabled' => true]);
    }

    public function create()
    {
        $patients       = Patient::get();
        $doctorSlugs    = Role::slugsForSystemRole('doctor');
        $doctors        = Staff::with('user')
            ->where('status', 1)
            ->where(function ($q) use ($doctorSlugs) {
                $q->where('designation', 'Doctor')
                  ->orWhere('designation', 'Consultant')
                  ->orWhere('designation', 'Specialist')
                  ->orWhereHas('user', function ($uq) use ($doctorSlugs) {
                      $uq->whereIn('role', $doctorSlugs);
                  });
            })
            ->orderBy('first_name')
            ->get();
        $departments    = Department::where('status', 1)->get();
        $accounts       = Account::orderBy('name')->get();
        $defaultDate    = old('appointment_date', date('Y-m-d'));
        $tokenEnabled   = (bool) \App\Models\Setting::get('appointment_token_enabled', '1');
        $suggestedToken = $tokenEnabled ? Appointment::getNextTokenCardNo($defaultDate) : null;
        return view('appointments.create', compact('patients', 'doctors', 'departments', 'accounts', 'suggestedToken', 'tokenEnabled'));
    }

    public function store(Request $request)
    {
        $cardFee = (float) $request->input('card_fee', 0);
        $paidAmountInput = $request->has('paid_amount') ? (float) $request->input('paid_amount', 0) : $cardFee;
        if ($paidAmountInput > $cardFee) {
            $paidAmountInput = $cardFee;
        }
        if ($paidAmountInput < 0) {
            $paidAmountInput = 0;
        }

        $accountRule = ($paidAmountInput > 0) ? 'required' : 'nullable';

        $tokenEnabled = (bool) \App\Models\Setting::get('appointment_token_enabled', '1');

        if ($tokenEnabled) {
            $tokenRules = [
                'required',
                'integer',
                'min:1',
                \Illuminate\Validation\Rule::unique('appointments', 'token_card_no')->where(function ($query) use ($request) {
                    return $query->where('appointment_date', $request->appointment_date)
                                 ->where('staff_id', $request->staff_id);
                }),
            ];
        } else {
            $tokenRules = ['nullable', 'integer', 'min:1'];
        }

        $request->validate([
            'patient_id'       => 'required|exists:patients,id',
            'department_id'    => 'required|exists:departments,id',
            'staff_id'         => 'required|exists:staff,id',
            'appointment_date' => 'required|date|after_or_equal:today',
            'token_card_no'    => $tokenRules,
            'time_slot'        => 'nullable',
            'card_fee'         => 'nullable|numeric|min:0',
            'paid_amount'      => 'nullable|numeric|min:0|max:' . $cardFee,
            'account_id'       => "$accountRule|exists:accounts,id",
            'payment_method'   => 'nullable|in:cash,card,insurance,bank_transfer',
            'notes'            => 'nullable|string',
        ], [
            'token_card_no.unique' => 'Token Card No. ' . $request->token_card_no . ' is already in use for Dr. on ' . $request->appointment_date . '. Please choose another number.',
        ]);

        $appointment = null;
        DB::transaction(function () use ($request, $cardFee, $paidAmountInput, $tokenEnabled, &$appointment) {
            // Resolve token: when enabled, use submitted value; when disabled, force null
            $tokenVal = $tokenEnabled ? (int) $request->token_card_no : null;

            $appointment = Appointment::create([
                'patient_id'       => $request->patient_id,
                'department_id'    => $request->department_id,
                'staff_id'         => $request->staff_id,
                'appointment_date' => $request->appointment_date,
                'token_card_no'    => $tokenVal,
                'time_slot'        => $request->time_slot ?: null,
                'card_fee'         => $cardFee,
                'account_id'       => $paidAmountInput > 0 ? $request->account_id : null,
                'status'           => 'pending',
                'notes'            => $request->notes,
            ]);

            $this->processConsultationBill(
                $appointment,
                $cardFee,
                $paidAmountInput,
                $request->account_id ? (int) $request->account_id : null,
                $request->payment_method ?? 'cash'
            );
        });

        if ($request->input('redirect_to') === 'print') {
            return redirect()->route('appointments.show', ['appointment' => $appointment->id, 'print' => 'true'])->with('success', 'Appointment booked successfully.');
        }

        return redirect()->route('appointments.index')->with('success', 'Appointment booked successfully.');
    }

    public function show(Appointment $appointment)
    {
        $appointment->load(['patient', 'staff.user', 'department', 'account', 'bills']);
        return view('appointments.show', compact('appointment'));
    }

    public function edit(Appointment $appointment)
    {
        $patients    = Patient::get();
        $doctorSlugs = Role::slugsForSystemRole('doctor');
        $doctors     = Staff::with('user')
            ->where('status', 1)
            ->where(function ($q) use ($doctorSlugs) {
                $q->where('designation', 'Doctor')
                  ->orWhere('designation', 'Consultant')
                  ->orWhere('designation', 'Specialist')
                  ->orWhereHas('user', function ($uq) use ($doctorSlugs) {
                      $uq->whereIn('role', $doctorSlugs);
                  });
            })
            ->orderBy('first_name')
            ->get();
        $departments = Department::where('status', 1)->get();
        $accounts    = Account::orderBy('name')->get();

        $existingBill = \App\Models\Bill::where('appointment_id', $appointment->id)->first();

        return view('appointments.edit', compact('appointment', 'patients', 'doctors', 'departments', 'accounts', 'existingBill'));
    }

    public function update(Request $request, Appointment $appointment)
    {
        $cardFee = (float) $request->input('card_fee', 0);
        $paidAmountInput = $request->has('paid_amount') ? (float) $request->input('paid_amount', 0) : $cardFee;
        if ($paidAmountInput > $cardFee) {
            $paidAmountInput = $cardFee;
        }
        if ($paidAmountInput < 0) {
            $paidAmountInput = 0;
        }

        $accountRule = ($paidAmountInput > 0) ? 'required' : 'nullable';

        $tokenEnabledUpd = (bool) \App\Models\Setting::get('appointment_token_enabled', '1');

        if ($tokenEnabledUpd) {
            $tokenUpdateRules = [
                'nullable',
                'integer',
                'min:1',
                \Illuminate\Validation\Rule::unique('appointments', 'token_card_no')
                    ->ignore($appointment->id)
                    ->where(function ($query) use ($request) {
                        return $query->where('appointment_date', $request->appointment_date)
                                     ->where('staff_id', $request->staff_id);
                    }),
            ];
        } else {
            $tokenUpdateRules = ['nullable', 'integer', 'min:1'];
        }

        $request->validate([
            'patient_id'       => 'required|exists:patients,id',
            'department_id'    => 'required|exists:departments,id',
            'staff_id'         => 'required|exists:staff,id',
            'appointment_date' => 'required|date',
            'token_card_no'    => $tokenUpdateRules,
            'time_slot'        => 'nullable',
            'status'           => 'required|in:pending,confirmed,in_progress,completed,cancelled',
            'card_fee'         => 'nullable|numeric|min:0',
            'paid_amount'      => 'nullable|numeric|min:0|max:' . $cardFee,
            'account_id'       => "$accountRule|exists:accounts,id",
            'payment_method'   => 'nullable|in:cash,card,insurance,bank_transfer',
            'notes'            => 'nullable|string',
        ], [
            'token_card_no.unique' => 'Token Card No. ' . $request->token_card_no . ' is already in use for ' . $request->appointment_date . '. Please choose another number.',
        ]);

        $tokenVal = $request->has('token_card_no')
            ? ($request->filled('token_card_no') ? (int)$request->token_card_no : null)
            : $appointment->token_card_no;

        // If token numbering is disabled, preserve the existing historical token rather than nulling it.
        // Only new appointments (store/quickStore) receive NULL when OFF; edits must not erase recorded history.
        if (!$tokenEnabledUpd) {
            $tokenVal = $appointment->token_card_no;
        }

        DB::transaction(function () use ($request, $appointment, $cardFee, $paidAmountInput, $tokenVal) {
            // Find and reverse/delete any existing card fee bill for this appointment
            $existingBill = \App\Models\Bill::where('appointment_id', $appointment->id)->first();
            if ($existingBill) {
                if (($existingBill->payment_status === 'paid' || $existingBill->payment_status === 'partial') && $existingBill->account_id && $existingBill->paid_amount > 0) {
                    $oldAccount = Account::find($existingBill->account_id);
                    if ($oldAccount) {
                        $oldAccount->decrement('balance', $existingBill->paid_amount);
                    }
                }
                \App\Models\AccountTransaction::where('reference_type', \App\Models\Bill::class)
                    ->where('reference_id', $existingBill->id)
                    ->delete();
                $existingBill->delete();
            }

            // Cleanup legacy transactions if they exist
            \App\Models\AccountTransaction::where('reference_type', Appointment::class)
                ->where('reference_id', $appointment->id)
                ->delete();

            // Update appointment
            $appointment->update([
                'patient_id'       => $request->patient_id,
                'department_id'    => $request->department_id,
                'staff_id'         => $request->staff_id,
                'appointment_date' => $request->appointment_date,
                'token_card_no'    => $tokenVal,
                'time_slot'        => $request->time_slot ?: null,
                'status'           => $request->status,
                'card_fee'         => $cardFee,
                'account_id'       => $paidAmountInput > 0 ? $request->account_id : null,
                'notes'            => $request->notes,
            ]);

            // Apply new transaction and create new Bill
            $this->processConsultationBill(
                $appointment,
                $cardFee,
                $paidAmountInput,
                $request->account_id ? (int) $request->account_id : null,
                $request->payment_method ?? 'cash'
            );
        });

        return redirect()->route('appointments.index')->with('success', 'Appointment updated successfully.');
    }

    /**
     * Quick Appointment: Create a new patient + appointment in a single AJAX request.
     * Returns JSON so the modal can show success/error without a page redirect.
     */
    public function quickStore(Request $request)
    {
        // ── Validate Patient fields ──────────────────────────────────────────
        $patientRules = [
            'first_name'   => 'required|string|max:255',
            'last_name'    => 'required|string|max:255',
            'gender'       => 'required|in:Male,Female',
            'phone'        => 'nullable|string|max:50|regex:/^[0-9+\-\s\(\)]+$/',
            'email'        => 'nullable|email|max:255|unique:patients,email',
            'age'          => 'nullable|integer|min:0|max:150',
            'dob'          => 'nullable|date',
            'blood_group'  => 'nullable|string|max:10',
            'address'      => 'nullable|string',
        ];

        // ── Validate Appointment fields ──────────────────────────────────────
        $cardFee = (float) $request->input('card_fee', 0);
        $paidAmountInput = $request->has('paid_amount') ? (float) $request->input('paid_amount', 0) : $cardFee;
        if ($paidAmountInput > $cardFee) {
            $paidAmountInput = $cardFee;
        }
        if ($paidAmountInput < 0) {
            $paidAmountInput = 0;
        }

        $accountRule = ($paidAmountInput > 0) ? 'required' : 'nullable';

        $tokenEnabledQS = (bool) \App\Models\Setting::get('appointment_token_enabled', '1');

        if ($tokenEnabledQS) {
            $qsTokenRules = [
                'nullable',
                'integer',
                'min:1',
                \Illuminate\Validation\Rule::unique('appointments', 'token_card_no')->where(function ($query) use ($request) {
                    return $query->where('appointment_date', $request->appointment_date)
                                 ->where('staff_id', $request->staff_id);
                }),
            ];
        } else {
            $qsTokenRules = ['nullable', 'integer', 'min:1'];
        }

        $appointmentRules = [
            'department_id'    => 'required|exists:departments,id',
            'staff_id'         => 'required|exists:staff,id',
            'appointment_date' => 'required|date|after_or_equal:today',
            'token_card_no'    => $qsTokenRules,
            'time_slot'        => 'nullable',
            'status'           => 'nullable|in:pending,confirmed,in_progress,completed,cancelled',
            'card_fee'         => 'nullable|numeric|min:0',
            'paid_amount'      => 'nullable|numeric|min:0|max:' . $cardFee,
            'account_id'       => "$accountRule|exists:accounts,id",
            'payment_method'   => 'nullable|in:cash,card,insurance,bank_transfer',
            'notes'            => 'nullable|string',
        ];

        $validator = Validator::make(
            $request->all(),
            array_merge($patientRules, $appointmentRules)
        );

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors'  => $validator->errors(),
            ], 422);
        }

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

        // Duplicate prevention: Check matching name + phone OR matching name + DOB
        $dupQuery = Patient::where('first_name', trim($request->first_name))
            ->where('last_name', trim($request->last_name));
        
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
                if ($request->filled('address')) {
                    $q->where('address', trim($request->address));
                } else {
                    $q->whereRaw('1 = 0');
                }
            }
        })->exists();

        if ($dupExists) {
            return response()->json([
                'success' => false,
                'errors'  => ['first_name' => ['A patient with this name and identifying details (phone/DOB) already exists in the system.']],
            ], 422);
        }

        $appointment = null;

        try {
            DB::transaction(function () use ($request, $cardFee, $paidAmountInput, $dob, $tokenEnabledQS, &$appointment) {
                // Resolve token_card_no inside transaction for concurrency safety
                if (!$tokenEnabledQS) {
                    $tokenCardNo = null;
                } elseif ($request->filled('token_card_no')) {
                    $tokenCardNo = (int) $request->token_card_no;
                } else {
                    $staffId = $request->staff_id ? (int) $request->staff_id : null;
                    $tokenCardNo = Appointment::getNextTokenCardNo($request->appointment_date, $staffId);
                }

                // 1. Create Patient
                $patient = Patient::create([
                    'first_name'     => $request->first_name,
                    'last_name'      => $request->last_name,
                    'gender'         => $request->gender,
                    'phone'          => $request->phone,
                    'email'          => $request->email ?: null,
                    'dob'            => $dob ?: null,
                    'blood_group'    => $request->blood_group ?: null,
                    'address'        => $request->address,
                    'medical_history'=> $request->medical_history,
                ]);

                // 2. Create Appointment linked to new patient
                $appointment = Appointment::create([
                    'patient_id'       => $patient->id,
                    'department_id'    => $request->department_id,
                    'staff_id'         => $request->staff_id,
                    'appointment_date' => $request->appointment_date,
                    'token_card_no'    => $tokenCardNo,
                    'time_slot'        => $request->time_slot ?: null,
                    'card_fee'         => $cardFee,
                    'account_id'       => $paidAmountInput > 0 ? $request->account_id : null,
                    'status'           => $request->status ?? 'pending',
                    'notes'            => $request->notes,
                ]);

                // 3. Record consultation bill/payment if applicable
                $this->processConsultationBill(
                    $appointment,
                    $cardFee,
                    $paidAmountInput,
                    $request->account_id ? (int) $request->account_id : null,
                    $request->payment_method ?? 'cash'
                );
            });
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'A server error occurred. Please try again: ' . $e->getMessage(),
            ], 500);
        }

        return response()->json([
            'success'        => true,
            'message'        => 'Patient registered and appointment booked successfully!',
            'appointment_id' => $appointment->id,
            'token_card_no'  => $appointment->token_card_no,
        ]);
    }

    public function destroy(Appointment $appointment)
    {
        DB::transaction(function () use ($appointment) {
            $existingBill = \App\Models\Bill::where('appointment_id', $appointment->id)->first();
            if ($existingBill) {
                if (($existingBill->payment_status === 'paid' || $existingBill->payment_status === 'partial') && $existingBill->account_id && $existingBill->paid_amount > 0) {
                    $account = Account::find($existingBill->account_id);
                    if ($account) {
                        $account->decrement('balance', $existingBill->paid_amount);
                    }
                }
                \App\Models\AccountTransaction::where('reference_type', \App\Models\Bill::class)
                    ->where('reference_id', $existingBill->id)
                    ->delete();
                $existingBill->delete();
            }

            // Cleanup legacy transactions if they exist
            \App\Models\AccountTransaction::where('reference_type', Appointment::class)
                ->where('reference_id', $appointment->id)
                ->delete();

            $appointment->delete();
        });

        return redirect()->route('appointments.index')->with('success', 'Appointment deleted successfully.');
    }

    /**
     * Helper to process appointment consultation fee bill & payment.
     * Supports: Full Payment, Partial Payment, No Payment (Unpaid/Pending).
     */
    private function processConsultationBill(Appointment $appointment, float $cardFee, float $paidAmount, ?int $accountId, ?string $paymentMethod = 'cash'): void
    {
        if ($cardFee <= 0) {
            return;
        }

        if ($paidAmount > $cardFee) {
            $paidAmount = $cardFee;
        }
        if ($paidAmount < 0) {
            $paidAmount = 0;
        }

        $paymentStatus = 'pending';
        if ($paidAmount >= $cardFee) {
            $paymentStatus = 'paid';
        } elseif ($paidAmount > 0) {
            $paymentStatus = 'partial';
        }

        $bill = \App\Models\Bill::create([
            'patient_id'     => $appointment->patient_id,
            'appointment_id' => $appointment->id,
            'bill_number'    => \App\Models\Bill::generateBillNumber(),
            'bill_date'      => $appointment->appointment_date ? \Carbon\Carbon::parse($appointment->appointment_date)->toDateString() : date('Y-m-d'),
            'amount'         => $cardFee,
            'discount'       => 0,
            'tax'            => 0,
            'total'          => $cardFee,
            'paid_amount'    => $paidAmount,
            'payment_status' => $paymentStatus,
            'payment_method' => $paidAmount > 0 ? ($paymentMethod ?? 'cash') : null,
            'account_id'     => $paidAmount > 0 ? $accountId : null,
            'due_date'       => $appointment->appointment_date,
            'notes'          => "Consultation/Card Fee for Appointment (APT-{$appointment->id})",
        ]);

        if ($paidAmount > 0 && $accountId) {
            $account = Account::findOrFail($accountId);
            $account->increment('balance', $paidAmount);

            $desc = ($paymentStatus === 'paid')
                ? 'Payment for Consultation/Card Fee: ' . $bill->bill_number
                : 'Partial Payment for Consultation/Card Fee: ' . $bill->bill_number;

            \App\Models\AccountTransaction::create([
                'account_id'     => $accountId,
                'type'           => 'income',
                'amount'         => $paidAmount,
                'reference_type' => \App\Models\Bill::class,
                'reference_id'   => $bill->id,
                'description'    => $desc,
                'created_by'     => auth()->id(),
            ]);
        }
    }
}
