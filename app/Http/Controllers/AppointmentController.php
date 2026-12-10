<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Appointment;
use App\Models\Staff;
use App\Models\Patient;
use App\Models\Department;
use App\Models\Account;
use App\Models\AccountTransaction;
use App\Models\Bill;
use App\Models\DiscountRequest;
use App\Models\ErpJournalEntry;
use App\Models\Role;
use App\Models\TransactionLog;
use App\Observers\AccountingObserver;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AppointmentController extends Controller
{
    public function index()
    {
        $user  = auth()->user();
        $query = Appointment::with(['patient', 'staff.user', 'department', 'bills.discountRequests']);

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
        $accounts    = Account::selectableActive()->orderBy('name')->get();
        $discountAccounts = Account::withoutGlobalScope('payment_methods_only')
            ->where('is_coa_only', true)
            ->selectableActive()
            ->whereIn('type', ['expense', 'revenue'])
            ->orderBy('code')
            ->get();

        $discountService = app(\App\Services\DiscountControlService::class);
        $userLimit = $discountService->getUserLimit(auth()->user());
        $userDiscountLimitPercent = $userLimit ? (float)$userLimit->max_discount_percent : null;

        return view('appointments.index', compact('appointments', 'doctors', 'departments', 'accounts', 'discountAccounts', 'userDiscountLimitPercent', 'initialHash'));
    }

    public function liveJson()
    {
        $user  = auth()->user();
        $query = Appointment::with(['patient', 'staff.user', 'department', 'bills.discountRequests']);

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
        $accounts       = Account::selectableActive()->orderBy('name')->get();
        $discountAccounts = Account::withoutGlobalScope('payment_methods_only')
            ->where('is_coa_only', true)
            ->selectableActive()
            ->whereIn('type', ['expense', 'revenue'])
            ->orderBy('code')
            ->get();
        $defaultDate    = old('appointment_date', date('Y-m-d'));
        $tokenEnabled   = (bool) \App\Models\Setting::get('appointment_token_enabled', '1');
        $suggestedToken = $tokenEnabled ? Appointment::getNextTokenCardNo($defaultDate) : null;

        // Phase 4: Pass user's discount limit percent for client-side interception.
        $discountService = app(\App\Services\DiscountControlService::class);
        $userLimit = $discountService->getUserLimit(auth()->user());
        $userDiscountLimitPercent = $userLimit ? (float)$userLimit->max_discount_percent : null;

        return view('appointments.create', compact('patients', 'doctors', 'departments', 'accounts', 'discountAccounts', 'suggestedToken', 'tokenEnabled', 'userDiscountLimitPercent'));
    }

    public function store(Request $request)
    {
        $cardFee = (float) $request->input('card_fee', 0);
        $discountVal = (float) $request->input('discount', 0);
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
            'discount'         => 'nullable|numeric|min:0|max:' . $cardFee,
            'discount_account_id' => [
                $discountVal > 0 ? 'required' : 'nullable',
                function ($attribute, $value, $fail) {
                    if (!empty($value)) {
                        $account = Account::withoutGlobalScope('payment_methods_only')
                            ->where('id', $value)
                            ->first();
                        if (!$account) {
                            $fail('The selected discount account does not exist.');
                        } elseif (!$account->is_coa_only) {
                            $fail('The selected discount account cannot be a payment method account.');
                        } elseif (!in_array($account->type, ['expense', 'revenue'])) {
                            $fail('The discount account must be an expense or revenue account.');
                        } elseif (!$account->isOperationalActive()) {
                            $fail('The selected discount account is inactive or locked.');
                        }
                    }
                },
            ],
            'paid_amount'      => 'nullable|numeric|min:0|max:' . $cardFee,
            'account_id'       => [
                $accountRule,
                'exists:accounts,id',
                function ($attribute, $value, $fail) {
                    if (!empty($value)) {
                        $acc = Account::withoutGlobalScope('payment_methods_only')->find($value);
                        if ($acc && !$acc->isOperationalActive()) {
                            $fail("The selected financial account is {$acc->status} and cannot accept payments.");
                        }
                    }
                },
            ],
            'payment_method'   => 'nullable|in:cash,card,insurance,bank_transfer',
            'notes'            => 'nullable|string',
        ], [
            'token_card_no.unique' => 'Token Card No. ' . $request->token_card_no . ' is already in use for Dr. on ' . $request->appointment_date . '. Please choose another number.',
            'discount_account_id.required' => 'A valid discount account is required when a discount is applied.',
        ]);

        // Phase 4: Over-limit discount server-side confirmation guard
        if ($cardFee > 0 && $discountVal > 0) {
            $currentUser = auth()->user() ?? \App\Models\User::first();
            $discountService = app(\App\Services\DiscountControlService::class);
            if ($discountService->requiresApproval($currentUser, $discountVal, $cardFee)) {
                if (!$request->boolean('confirm_discount_approval')) {
                    if ($request->ajax() || $request->wantsJson()) {
                        return response()->json([
                            'requires_approval_confirmation' => true,
                            'discount_amount'  => $discountVal,
                            'discount_percent' => round(($discountVal / $cardFee) * 100, 2),
                            'message'          => 'The entered discount exceeds your authorization limit and requires manager approval. Please confirm you wish to submit for approval.',
                        ], 422);
                    }
                    return back()->withInput()->with('warning',
                        'The entered discount exceeds your authorization limit and requires manager approval. Please check the confirmation box and re-submit.');
                }
            }
        }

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
                $request->payment_method ?? 'cash',
                (float) $request->input('discount', 0),
                $request->filled('discount_account_id') ? (int) $request->discount_account_id : null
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
        $accounts    = Account::selectableActive()->orderBy('name')->get();
        $discountAccounts = Account::withoutGlobalScope('payment_methods_only')
            ->where('is_coa_only', true)
            ->selectableActive()
            ->whereIn('type', ['expense', 'revenue'])
            ->orderBy('code')
            ->get();

        $existingBill = $appointment->card_fee_bill ?? $appointment->bills()->latest()->first();
        $pendingDiscountRequest = $existingBill
            ? DiscountRequest::where('bill_id', $existingBill->id)->where('status', 'pending')->latest('id')->first()
            : null;
        $hasApprovedDiscount = $existingBill
            ? DiscountRequest::where('bill_id', $existingBill->id)->where('status', 'approved')->exists()
            : false;
        $hasPendingDiscount = !$hasApprovedDiscount && $existingBill && (
            $existingBill->payment_status === 'pending_approval' || $pendingDiscountRequest !== null
        );
        $isProtectedAppointmentBill = $existingBill && $existingBill->isProtectedAppointmentDiscountBill();

        return view('appointments.edit', compact(
            'appointment',
            'patients',
            'doctors',
            'departments',
            'accounts',
            'discountAccounts',
            'existingBill',
            'pendingDiscountRequest',
            'hasApprovedDiscount',
            'hasPendingDiscount',
            'isProtectedAppointmentBill'
        ));
    }

    public function update(Request $request, Appointment $appointment)
    {
        $preExistingBill = $appointment->card_fee_bill ?? $appointment->bills()->latest()->first();
        $prePendingDrq = $preExistingBill
            ? DiscountRequest::where('bill_id', $preExistingBill->id)->where('status', 'pending')->latest('id')->first()
            : null;
        $preHasApproved = $preExistingBill
            ? DiscountRequest::where('bill_id', $preExistingBill->id)->where('status', 'approved')->exists()
            : false;

        $preHasPending = !$preHasApproved && $preExistingBill && (
            $preExistingBill->payment_status === 'pending_approval' || $prePendingDrq !== null
        );
        $preIsProtectedBill = $preExistingBill && $preExistingBill->isProtectedAppointmentDiscountBill();
        $preUseInPlaceProtection = $preHasPending || $preHasApproved || $preIsProtectedBill;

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

        if ($preUseInPlaceProtection) {
            $prePaymentLifecycleLocked = $preHasPending || ($preExistingBill && (
                (float)$preExistingBill->paid_amount > 0
                || in_array($preExistingBill->payment_status, ['pending_approval', 'rejected', 'cancelled'], true)
            ));
            $submittedPaid = (!$prePaymentLifecycleLocked && $request->has('paid_amount') && $request->input('paid_amount') !== null && $request->input('paid_amount') !== '')
                ? round((float) $request->input('paid_amount'), 2)
                : 0.00;
            $collectibleCap = $preExistingBill ? (float) $preExistingBill->patient_balance : (float) $appointment->card_fee;

            $request->validate([
                'patient_id'       => 'nullable|exists:patients,id',
                'department_id'    => 'required|exists:departments,id',
                'staff_id'         => 'required|exists:staff,id',
                'appointment_date' => 'required|date',
                'token_card_no'    => $tokenUpdateRules,
                'time_slot'        => 'nullable',
                'status'           => 'required|in:pending,confirmed,in_progress,completed,cancelled',
                'discount_account_id' => [
                    'nullable',
                    function ($attribute, $value, $fail) {
                        if (!empty($value)) {
                            $account = Account::withoutGlobalScope('payment_methods_only')
                                ->where('id', $value)
                                ->first();
                            if (!$account) {
                                $fail('The selected discount account does not exist.');
                            } elseif (!$account->is_coa_only) {
                                $fail('The selected discount account cannot be a payment method account.');
                            } elseif (!in_array($account->type, ['expense', 'revenue'])) {
                                $fail('The discount account must be an expense or revenue account.');
                            } elseif (!$account->isOperationalActive()) {
                                $fail('The selected discount account is inactive.');
                            }
                        }
                    },
                ],
                'paid_amount'      => 'nullable|numeric|min:0',
                'payment_method'   => 'nullable|in:cash,card,insurance,bank_transfer',
                'rv_number'        => 'nullable|string|max:100|unique:account_transactions,rv_number',
                'account_id'       => [
                    (!$prePaymentLifecycleLocked && $submittedPaid > 0) ? 'required' : 'nullable',
                    'exists:accounts,id',
                    function ($attribute, $value, $fail) use ($prePaymentLifecycleLocked) {
                        if (!$prePaymentLifecycleLocked && !empty($value)) {
                            $acc = Account::withoutGlobalScope('payment_methods_only')->find($value);
                            if ($acc && ($acc->is_coa_only || !$acc->isOperationalActive())) {
                                $fail("The selected destination account is {$acc->status} and cannot accept payments.");
                            }
                        }
                    },
                ],
                'notes'            => 'nullable|string',
            ], [
                'token_card_no.unique' => 'Token Card No. ' . $request->token_card_no . ' is already in use for ' . $request->appointment_date . '. Please choose another number.',
                'account_id.required'  => 'A destination financial account is required when recording an initial payment.',
                'rv_number.unique'     => 'The RV Number "' . $request->rv_number . '" is already in use by another payment record.',
            ]);

            $this->assertProtectedAppointmentFieldsUnchanged($request, $appointment, $preExistingBill, $prePendingDrq);

            if (!$prePaymentLifecycleLocked && $submittedPaid > ($collectibleCap + 0.005)) {
                $errMsg = ($preExistingBill && $preExistingBill->is_insured)
                    ? 'Payment amount ($' . number_format($submittedPaid, 2) . ') exceeds the patient\'s remaining responsibility ($' . number_format($collectibleCap, 2) . '). The remaining balance belongs to the insurer.'
                    : 'Payment amount ($' . number_format($submittedPaid, 2) . ') exceeds the remaining bill balance ($' . number_format($collectibleCap, 2) . ').';
                throw ValidationException::withMessages(['paid_amount' => $errMsg]);
            }

            $cardFee = (float) $appointment->card_fee;
            $paidAmountInput = $prePaymentLifecycleLocked ? (float) $preExistingBill->paid_amount : $submittedPaid;
            $discountToApply = (float) ($prePendingDrq?->discount_amount ?? $preExistingBill->discount);
            $discountAccountIdToApply = $request->filled('discount_account_id')
                ? (int) $request->input('discount_account_id')
                : $preExistingBill->discount_account_id;
        } else {
            $cardFee = (float) $request->input('card_fee', 0);
            $discountVal = (float) $request->input('discount', 0);
            $paidAmountInput = $request->has('paid_amount') ? (float) $request->input('paid_amount', 0) : $cardFee;
            if ($paidAmountInput > $cardFee) {
                $paidAmountInput = $cardFee;
            }
            if ($paidAmountInput < 0) {
                $paidAmountInput = 0;
            }

            $accountRule = ($paidAmountInput > 0) ? 'required' : 'nullable';

            $request->validate([
                'patient_id'       => 'required|exists:patients,id',
                'department_id'    => 'required|exists:departments,id',
                'staff_id'         => 'required|exists:staff,id',
                'appointment_date' => 'required|date',
                'token_card_no'    => $tokenUpdateRules,
                'time_slot'        => 'nullable',
                'status'           => 'required|in:pending,confirmed,in_progress,completed,cancelled',
                'card_fee'         => 'nullable|numeric|min:0',
                'discount'         => 'nullable|numeric|min:0|max:' . $cardFee,
                'discount_account_id' => [
                    $discountVal > 0 ? 'required' : 'nullable',
                    function ($attribute, $value, $fail) {
                        if (!empty($value)) {
                            $account = Account::withoutGlobalScope('payment_methods_only')
                                ->where('id', $value)
                                ->first();
                            if (!$account) {
                                $fail('The selected discount account does not exist.');
                            } elseif (!$account->is_coa_only) {
                                $fail('The selected discount account cannot be a payment method account.');
                            } elseif (!in_array($account->type, ['expense', 'revenue'])) {
                                $fail('The discount account must be an expense or revenue account.');
                            } elseif (!$account->isOperationalActive()) {
                                $fail('The selected discount account is inactive or locked.');
                            }
                        }
                    },
                ],
                'paid_amount'      => 'nullable|numeric|min:0|max:' . $cardFee,
                'account_id'       => [
                    $accountRule,
                    'exists:accounts,id',
                    function ($attribute, $value, $fail) {
                        if (!empty($value)) {
                            $acc = Account::withoutGlobalScope('payment_methods_only')->find($value);
                            if ($acc && !$acc->isOperationalActive()) {
                                $fail("The selected payment account is {$acc->status} and cannot be used.");
                            }
                        }
                    },
                ],
                'payment_method'   => 'nullable|in:cash,card,insurance,bank_transfer',
                'notes'            => 'nullable|string',
            ], [
                'token_card_no.unique' => 'Token Card No. ' . $request->token_card_no . ' is already in use for ' . $request->appointment_date . '. Please choose another number.',
                'discount_account_id.required' => 'A valid discount account is required when a discount is applied.',
            ]);

            // D2 / MD-05 Rule: Check discounts on partially paid bills
            $discountToApply = $request->has('discount')
                ? (float) $request->input('discount', 0)
                : ($preExistingBill ? (float)$preExistingBill->discount : 0.0);

            $discountAccountIdToApply = $request->filled('discount_account_id')
                ? (int) $request->discount_account_id
                : ($preExistingBill ? $preExistingBill->discount_account_id : null);

            if ($preExistingBill && (float)$preExistingBill->paid_amount > 0) {
                $priorPaid = (float)$preExistingBill->paid_amount;
                $unpaidBalance = max(0.00, round($cardFee - $priorPaid, 2));
                if ($discountToApply > $unpaidBalance) {
                    return redirect()->back()
                        ->withInput()
                        ->withErrors(['discount' => "MD-05 Rule: Discount ($" . number_format($discountToApply, 2) . ") cannot exceed the remaining unpaid balance ($" . number_format($unpaidBalance, 2) . ") on this partially paid appointment."]);
                }
            }

            // Phase 4: Over-limit discount server-side confirmation guard
            if ($cardFee > 0 && $discountToApply > 0) {
                $currentUser = auth()->user() ?? \App\Models\User::first();
                $discountService = app(\App\Services\DiscountControlService::class);
                if ($discountService->requiresApproval($currentUser, $discountToApply, $cardFee)) {
                    if (!$request->boolean('confirm_discount_approval')) {
                        if ($request->ajax() || $request->wantsJson()) {
                            return response()->json([
                                'requires_approval_confirmation' => true,
                                'discount_amount'  => $discountToApply,
                                'discount_percent' => round(($discountToApply / $cardFee) * 100, 2),
                                'message'          => 'The entered discount exceeds your authorization limit and requires manager approval. Please confirm you wish to submit for approval.',
                            ], 422);
                        }
                        return back()->withInput()->with('warning',
                            'The entered discount exceeds your authorization limit and requires manager approval. Please check the confirmation box and re-submit.');
                    }
                }
            }
        }

        $tokenVal = $request->has('token_card_no')
            ? ($request->filled('token_card_no') ? (int)$request->token_card_no : null)
            : $appointment->token_card_no;

        // If token numbering is disabled, preserve the existing historical token rather than nulling it.
        // Only new appointments (store/quickStore) receive NULL when OFF; edits must not erase recorded history.
        if (!$tokenEnabledUpd) {
            $tokenVal = $appointment->token_card_no;
        }

        DB::transaction(function () use ($request, $appointment, $cardFee, $paidAmountInput, $tokenVal, $preUseInPlaceProtection, $preExistingBill, $discountToApply, $discountAccountIdToApply) {
            // Canonical lock ordering across HMS: Bill first -> DiscountRequest ASC ID -> Appointment
            $lockedBill = null;
            if ($preExistingBill) {
                $lockedBill = Bill::where('id', $preExistingBill->id)->lockForUpdate()->first();
            }
            if (!$lockedBill) {
                $lockedBill = Bill::where('appointment_id', $appointment->id)->orderBy('id')->lockForUpdate()->first();
            }

            $lockedRequests = $lockedBill
                ? DiscountRequest::where('bill_id', $lockedBill->id)->orderBy('id')->lockForUpdate()->get()
                : collect();

            $lockedAppointment = Appointment::where('id', $appointment->id)->lockForUpdate()->firstOrFail();

            $hasApprovedLocked = $lockedBill && $lockedRequests->contains('status', 'approved');
            $isPendingLocked = !$hasApprovedLocked && $lockedBill && (
                $lockedBill->payment_status === 'pending_approval' || $lockedRequests->contains('status', 'pending')
            );
            $isProtectedLocked = $lockedBill && $lockedBill->isProtectedAppointmentDiscountBill();
            $useInPlaceLocked = $isPendingLocked || $hasApprovedLocked || $isProtectedLocked;

            if ($useInPlaceLocked) {
                $lockedPendingDrq = $lockedRequests->where('status', 'pending')->sortByDesc('id')->first();
                $this->assertProtectedAppointmentFieldsUnchanged($request, $lockedAppointment, $lockedBill, $lockedPendingDrq);

                $lockedPaymentLifecycleLocked = ($lockedPendingDrq !== null)
                    || ((float)$lockedBill->paid_amount > 0)
                    || in_array($lockedBill->payment_status, ['pending_approval', 'rejected', 'cancelled'], true);

                $newApptDate = \Carbon\Carbon::parse($request->appointment_date)->toDateString();
                $lockedBill->due_date = $newApptDate;
                if ($isPendingLocked || in_array($lockedBill->payment_status, ['unpaid', 'pending', 'rejected', 'cancelled'], true)) {
                    $lockedBill->bill_date = $newApptDate;
                }

                if ($request->filled('discount_account_id')) {
                    $newDiscAccId = (int)$request->input('discount_account_id');
                    $lockedBill->discount_account_id = $newDiscAccId;
                    $decodedBillNotes = json_decode((string)$lockedBill->notes, true);
                    if (is_array($decodedBillNotes)) {
                        $decodedBillNotes['discount_account_id'] = $newDiscAccId;
                        $lockedBill->notes = json_encode($decodedBillNotes);
                    }

                    if ($lockedPendingDrq && (int)$lockedPendingDrq->discount_account_id !== $newDiscAccId) {
                        $lockedPendingDrq->update(['discount_account_id' => $newDiscAccId]);
                    }
                    foreach ($lockedRequests->where('status', 'approved') as $approvedDrq) {
                        if ((int)$approvedDrq->discount_account_id !== $newDiscAccId) {
                            $approvedDrq->update(['discount_account_id' => $newDiscAccId]);
                        }
                    }
                }

                if ($lockedBill->isDirty(['due_date', 'bill_date', 'discount_account_id', 'notes'])) {
                    $lockedBill->save();
                }

                $appointmentAccountId = $lockedAppointment->account_id;
                if (!$lockedPaymentLifecycleLocked) {
                    $initialPay = ($request->has('paid_amount') && $request->input('paid_amount') !== null && $request->input('paid_amount') !== '')
                        ? round((float) $request->input('paid_amount'), 2)
                        : 0.00;
                    $lockedCollectibleCap = (float) $lockedBill->patient_balance;

                    if ($initialPay > ($lockedCollectibleCap + 0.005)) {
                        $errMsg = $lockedBill->is_insured
                            ? 'Payment amount ($' . number_format($initialPay, 2) . ') exceeds the patient\'s remaining responsibility ($' . number_format($lockedCollectibleCap, 2) . '). The remaining balance belongs to the insurer.'
                            : 'Payment amount ($' . number_format($initialPay, 2) . ') exceeds the remaining bill balance ($' . number_format($lockedCollectibleCap, 2) . ').';
                        throw ValidationException::withMessages(['paid_amount' => $errMsg]);
                    }

                    if ($initialPay > 0) {
                        if (AccountTransaction::where('reference_type', Bill::class)->where('reference_id', $lockedBill->id)->exists()) {
                            throw ValidationException::withMessages([
                                'paid_amount' => 'A payment transaction has already been recorded for this bill. Manage payments in the Bill Payment History Ledger.',
                            ]);
                        }

                        $destAccountId = (int) $request->input('account_id');
                        $destAccount = Account::withoutGlobalScope('payment_methods_only')
                            ->where('id', $destAccountId)
                            ->lockForUpdate()
                            ->firstOrFail();

                        if ($destAccount->is_coa_only || !$destAccount->isOperationalActive()) {
                            throw ValidationException::withMessages([
                                'account_id' => "The selected destination account ({$destAccount->name}) is {$destAccount->status} and cannot accept payments.",
                            ]);
                        }

                        $rvNumber = $request->filled('rv_number')
                            ? trim((string) $request->input('rv_number'))
                            : $this->generateUniqueAppointmentRvNumber($lockedBill->id);

                        $oldBillValue   = $lockedBill->toArray();
                        $paymentMethod  = $request->input('payment_method') ?: 'cash';
                        $insurerSettled = $lockedBill->is_insured ? (float) $lockedBill->insurer_settled_amount : 0.00;
                        $totalSettled   = round($initialPay + $insurerSettled, 2);
                        $newStatus      = ($totalSettled >= (float)$lockedBill->total && (float)$lockedBill->total > 0) ? 'paid' : 'partial';

                        $lockedBill->paid_amount    = $initialPay;
                        $lockedBill->payment_status = $newStatus;
                        $lockedBill->payment_method = $paymentMethod;
                        $lockedBill->account_id     = $destAccount->id;
                        $lockedBill->saveQuietly();

                        $destAccount->increment('balance', $initialPay);

                        $tx = AccountTransaction::create([
                            'account_id'     => $destAccount->id,
                            'type'           => 'income',
                            'amount'         => $initialPay,
                            'reference_type' => Bill::class,
                            'reference_id'   => $lockedBill->id,
                            'rv_number'      => $rvNumber,
                            'description'    => ($newStatus === 'paid' ? 'Payment for Consultation/Card Fee: ' : 'Partial Payment for Consultation/Card Fee: ') . $lockedBill->bill_number,
                            'created_by'     => auth()->id(),
                        ]);

                        (new AccountingObserver())->postBillPayment(
                            $lockedBill,
                            $initialPay,
                            (int) $destAccount->id,
                            "Payment receipt for Bill {$lockedBill->bill_number}",
                            $tx
                        );

                        TransactionLog::create([
                            'model_type' => Bill::class,
                            'model_id'   => $lockedBill->id,
                            'old_value'  => $oldBillValue,
                            'new_value'  => $lockedBill->fresh()->toArray(),
                            'edited_by'  => auth()->id(),
                        ]);

                        $appointmentAccountId = $destAccount->id;
                    } elseif ($request->exists('account_id')) {
                        $appointmentAccountId = $request->filled('account_id') ? (int) $request->input('account_id') : null;
                    }
                }

                $lockedAppointment->update([
                    'patient_id'       => $lockedAppointment->patient_id,
                    'department_id'    => $request->department_id,
                    'staff_id'         => $request->staff_id,
                    'appointment_date' => $request->appointment_date,
                    'token_card_no'    => $tokenVal,
                    'time_slot'        => $request->time_slot ?: null,
                    'status'           => $request->status,
                    'account_id'       => $appointmentAccountId,
                    'notes'            => $request->notes,
                ]);
                return;
            }

            if ($preUseInPlaceProtection) {
                throw ValidationException::withMessages([
                    'appointment' => 'The linked bill or discount request state changed concurrently. Please reload the page and try again.',
                ]);
            }

            // Ordinary unprotected appointment update (no discount or DiscountRequest): preserve existing workflow
            if ($lockedBill) {
                if (($lockedBill->payment_status === 'paid' || $lockedBill->payment_status === 'partial') && $lockedBill->account_id && $lockedBill->paid_amount > 0) {
                    $oldAccount = Account::find($lockedBill->account_id);
                    if ($oldAccount) {
                        $oldAccount->decrement('balance', $lockedBill->paid_amount);
                    }
                }
                AccountTransaction::where('reference_type', Bill::class)
                    ->where('reference_id', $lockedBill->id)
                    ->delete();
                $lockedBill->delete();
            }

            // Cleanup legacy transactions if they exist
            AccountTransaction::where('reference_type', Appointment::class)
                ->where('reference_id', $lockedAppointment->id)
                ->delete();

            // Update appointment
            $lockedAppointment->update([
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

            // Apply new transaction and create new Bill (preserving/validating discount)
            $this->processConsultationBill(
                $lockedAppointment,
                $cardFee,
                $paidAmountInput,
                $request->account_id ? (int) $request->account_id : null,
                $request->payment_method ?? 'cash',
                $discountToApply,
                $discountAccountIdToApply
            );
        });

        return redirect()->route('appointments.index')->with('success', 'Appointment updated successfully.');
    }

    /**
     * Enforce the permanent 3-field immutability policy (Patient, Card Fee, Discount)
     * plus payment-lifecycle field preservation on protected Appointment Bills.
     */
    private function assertProtectedAppointmentFieldsUnchanged(
        Request $request,
        Appointment $appointment,
        Bill $bill,
        ?DiscountRequest $pendingDrq
    ): void {
        $toCents = fn($v) => (int) round(((float) $v) * 100);

        if ($request->filled('patient_id') && (int)$request->input('patient_id') !== (int)$appointment->patient_id) {
            throw ValidationException::withMessages([
                'patient_id' => 'Patient cannot be modified on a protected Appointment Bill.',
            ]);
        }

        if ($request->has('card_fee') && $request->input('card_fee') !== null && $request->input('card_fee') !== '') {
            if ($toCents($request->input('card_fee')) !== $toCents($appointment->card_fee)) {
                throw ValidationException::withMessages([
                    'card_fee' => 'Card Fee cannot be modified on a protected Appointment Bill.',
                ]);
            }
        }

        if ($request->has('discount') && $request->input('discount') !== null && $request->input('discount') !== '') {
            $reqDiscountCents = $toCents($request->input('discount'));
            $billDiscountCents = $toCents($bill->discount);
            $pendingDiscountCents = $pendingDrq ? $toCents($pendingDrq->discount_amount) : $billDiscountCents;
            if ($reqDiscountCents !== $billDiscountCents && $reqDiscountCents !== $pendingDiscountCents) {
                throw ValidationException::withMessages([
                    'discount' => 'Discount amount cannot be modified on a protected Appointment Bill.',
                ]);
            }
        }

        $isPaymentLifecycleLocked = $pendingDrq !== null
            || (float)$bill->paid_amount > 0
            || in_array($bill->payment_status, ['pending_approval', 'rejected', 'cancelled'], true);

        if (!$isPaymentLifecycleLocked) {
            return;
        }

        if ($request->has('paid_amount') && $request->input('paid_amount') !== null && $request->input('paid_amount') !== '') {
            if ($toCents($request->input('paid_amount')) !== $toCents($bill->paid_amount)) {
                throw ValidationException::withMessages([
                    'paid_amount' => 'Paid amount is governed by the Bill Payment History Ledger and cannot be changed here.',
                ]);
            }
        }

        if ($request->filled('payment_method') && $request->input('payment_method') !== $bill->payment_method) {
            throw ValidationException::withMessages([
                'payment_method' => 'Payment method is governed by the Bill Payment History Ledger and cannot be changed here.',
            ]);
        }

        $expectedAccountId = (int) ($bill->account_id ?? $appointment->account_id ?? 0);
        if ($request->exists('account_id')) {
            $submittedAccountId = $request->filled('account_id') ? (int) $request->input('account_id') : 0;
            if ($submittedAccountId !== $expectedAccountId) {
                throw ValidationException::withMessages([
                    'account_id' => 'Destination financial account is governed by the Bill Payment History Ledger and cannot be changed here.',
                ]);
            }
        }
    }

    private function generateUniqueAppointmentRvNumber(int $billId): string
    {
        do {
            $candidate = 'RV-APT-' . $billId . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));
        } while (AccountTransaction::where('rv_number', $candidate)->exists());

        return $candidate;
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
        $discountVal = (float) $request->input('discount', 0);
        $netFee = max(0.0, round($cardFee - $discountVal, 2));
        $paidAmountInput = $request->has('paid_amount') ? (float) $request->input('paid_amount', 0) : $netFee;
        if ($paidAmountInput > $netFee) {
            $paidAmountInput = $netFee;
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
            'department_id'       => 'required|exists:departments,id',
            'staff_id'            => 'required|exists:staff,id',
            'appointment_date'    => 'required|date|after_or_equal:today',
            'token_card_no'       => $qsTokenRules,
            'time_slot'           => 'nullable',
            'status'              => 'nullable|in:pending,confirmed,in_progress,completed,cancelled',
            'card_fee'            => 'nullable|numeric|min:0',
            'discount'            => 'nullable|numeric|min:0|max:' . $cardFee,
            'discount_account_id' => [
                $discountVal > 0 ? 'required' : 'nullable',
                function ($attribute, $value, $fail) {
                    if (!empty($value)) {
                        $account = Account::withoutGlobalScope('payment_methods_only')
                            ->where('id', $value)
                            ->first();
                        if (!$account) {
                            $fail('The selected discount account does not exist.');
                        } elseif (!$account->is_coa_only) {
                            $fail('The selected discount account cannot be a payment method account.');
                        } elseif (!in_array($account->type, ['expense', 'revenue'])) {
                            $fail('The discount account must be an expense or revenue account.');
                        } elseif (!$account->isOperationalActive()) {
                            $fail('The selected discount account is inactive or locked.');
                        }
                    }
                },
            ],
            'paid_amount'         => 'nullable|numeric|min:0|max:' . $netFee,
            'account_id'          => [
                $accountRule,
                'exists:accounts,id',
                function ($attribute, $value, $fail) {
                    if (!empty($value)) {
                        $acc = Account::withoutGlobalScope('payment_methods_only')->find($value);
                        if ($acc && !$acc->isOperationalActive()) {
                            $fail("The selected financial account is {$acc->status} and cannot accept payments.");
                        }
                    }
                },
            ],
            'payment_method'      => 'nullable|in:cash,card,insurance,bank_transfer',
            'notes'               => 'nullable|string',
        ];

        $validator = Validator::make(
            $request->all(),
            array_merge($patientRules, $appointmentRules),
            [
                'discount_account_id.required' => 'A valid discount account is required when a discount is applied.',
            ]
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
        // Convention: full name is stored in first_name (last_name is null/empty).
        // Also handles legacy records where name was split across first_name + last_name.
        $fullName = trim($request->first_name);
        $dupQuery = Patient::where(function($q) use ($fullName) {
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

        // Phase 4: Over-limit discount server-side confirmation guard
        if ($cardFee > 0 && $discountVal > 0) {
            $currentUser = auth()->user() ?? \App\Models\User::first();
            $discountService = app(\App\Services\DiscountControlService::class);
            if ($discountService->requiresApproval($currentUser, $discountVal, $cardFee)) {
                if (!$request->boolean('confirm_discount_approval')) {
                    return response()->json([
                        'requires_approval_confirmation' => true,
                        'discount_amount'  => $discountVal,
                        'discount_percent' => round(($discountVal / $cardFee) * 100, 2),
                        'message'          => 'The entered discount exceeds your authorization limit and requires manager approval. Please confirm you wish to submit for approval.',
                    ], 422);
                }
            }
        }

        $appointment = null;

        try {
            DB::transaction(function () use ($request, $cardFee, $discountVal, $paidAmountInput, $dob, $tokenEnabledQS, &$appointment) {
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
                    'first_name'     => trim($request->first_name),
                    'last_name'      => null,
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
                    $request->payment_method ?? 'cash',
                    $discountVal,
                    $request->filled('discount_account_id') ? (int) $request->discount_account_id : null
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
     * Helper to process appointment consultation fee bill & payment with Discount Control integration.
     * Supports: Full Payment, Partial Payment, No Payment (Unpaid/Pending), and Four-Eyes Discount Approval.
     */
    private function processConsultationBill(
        Appointment $appointment,
        float $cardFee,
        float $paidAmount,
        ?int $accountId,
        ?string $paymentMethod = 'cash',
        float $discount = 0.0,
        ?int $discountAccountId = null
    ): void {
        if ($cardFee <= 0) {
            return;
        }

        $discountVal = max(0.0, (float)$discount);
        if ($discountVal > $cardFee) {
            $discountVal = $cardFee;
        }

        $needsDiscountApproval = false;
        if ($discountVal > 0) {
            $currentUser = auth()->user() ?? \App\Models\User::first();
            $discountService = app(\App\Services\DiscountControlService::class);
            if ($discountService->requiresApproval($currentUser, $discountVal, $cardFee)) {
                $needsDiscountApproval = true;
            }
        }

        $billDiscount = $needsDiscountApproval ? 0.00 : $discountVal;
        $billTotal = max(0.00, round(($cardFee - $billDiscount), 2));

        if ($needsDiscountApproval) {
            $paidAmount = 0.00;
            $paymentStatus = 'pending_approval';
        } else {
            if ($paidAmount > $billTotal) {
                $paidAmount = $billTotal;
            }
            if ($paidAmount < 0) {
                $paidAmount = 0.00;
            }
            $paymentStatus = 'pending';
            if ($paidAmount >= $billTotal) {
                $paymentStatus = 'paid';
            } elseif ($paidAmount > 0) {
                $paymentStatus = 'partial';
            }
        }

        $bill = \App\Models\Bill::create([
            'patient_id'          => $appointment->patient_id,
            'appointment_id'      => $appointment->id,
            'bill_number'         => \App\Models\Bill::generateBillNumber(),
            'bill_date'           => $appointment->appointment_date ? \Carbon\Carbon::parse($appointment->appointment_date)->toDateString() : date('Y-m-d'),
            'amount'              => $cardFee,
            'discount'            => $billDiscount,
            'discount_account_id' => $discountAccountId,
            'tax'                 => 0,
            'total'               => $billTotal,
            'paid_amount'         => $paidAmount,
            'payment_status'      => $paymentStatus,
            'payment_method'      => $paidAmount > 0 ? ($paymentMethod ?? 'cash') : null,
            'account_id'          => $paidAmount > 0 ? $accountId : null,
            'due_date'            => $appointment->appointment_date,
            'notes'               => "Consultation/Card Fee for Appointment (APT-{$appointment->id})",
        ]);

        if ($needsDiscountApproval) {
            $discountPercent = ($cardFee > 0) ? round(($discountVal / $cardFee) * 100, 2) : 0;
            $discAccId = (int)($discountAccountId ?: (\App\Models\Account::where('code', '508000')->value('id') ?? \App\Models\Account::where('type', 'expense')->value('id') ?? 1));
            $currentUser = auth()->user() ?? \App\Models\User::first();
            app(\App\Services\DiscountControlService::class)->submitDiscountRequest(
                $currentUser,
                $bill,
                null,
                $discountVal,
                $discountPercent,
                $discAccId,
                "Consultation fee discount authorization requested for Appointment (APT-{$appointment->id})"
            );
        }

        if ($paidAmount > 0 && $accountId && !$needsDiscountApproval) {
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
