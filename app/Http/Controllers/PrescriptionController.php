<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Prescription;
use App\Models\PrescriptionItem;
use App\Models\Patient;
use App\Models\Staff;
use App\Models\Appointment;
use App\Models\Medicine;

class PrescriptionController extends Controller
{
    public function index(Request $request)
    {
        $user = auth()->user();
        $query = Prescription::with(['patient', 'staff.user', 'items'])->latest();

        // #21 — Doctors see only their own prescriptions
        if ($user->isDoctor()) {
            $staffId = $user->staff?->id;
            $query->where('staff_id', $staffId ?? -1);
        }

        // #9 — Filter by patient_id when coming from Maternity Mother profile
        if ($request->filled('patient_id')) {
            $patientId = (int) $request->patient_id;
            $patient = Patient::findOrFail($patientId); // 404 if patient doesn't exist

            // Server-side authorization: user must have permission to view prescriptions or maternity
            $canAccess = $user->isRootAdmin()
                || $user->hasPermission('prescriptions.view')
                || $user->hasPermission('prescriptions.index')
                || $user->hasPermission('maternity.view');

            if (!$canAccess) {
                abort(403, 'Unauthorized: you do not have permission to view this patient\'s prescriptions.');
            }

            // If maternity_id is supplied, verify it belongs to this patient (cross-patient URL manipulation prevention)
            if ($request->filled('maternity_id')) {
                $maternityId = (int) $request->maternity_id;
                $maternityBelongsToPatient = \App\Models\Maternity::where('id', $maternityId)
                    ->where('patient_id', $patientId)
                    ->exists();
                if (!$maternityBelongsToPatient) {
                    abort(403, 'Patient does not match the specified maternity case.');
                }
            }

            $query->where('patient_id', $patientId);
        }

        $prescriptions = $query->get();
        $medicines     = Medicine::where('status', 1)->where('stock', '>', 0)->get();
        $accounts      = \App\Models\Account::orderBy('name')->get();
        $discountAccounts = \App\Models\Account::withoutGlobalScope('payment_methods_only')
            ->where('is_coa_only', true)
            ->where(function ($q) {
                $q->where('is_active', true)->orWhereNull('is_active');
            })
            ->whereIn('type', ['expense', 'revenue'])
            ->orderBy('code')
            ->get();

        $discountService = app(\App\Services\DiscountControlService::class);
        $userLimit = $discountService->getUserLimit($user);
        $hasUnlimited = $userLimit
            ? ($userLimit->max_discount_percent === null)
            : ($user->isRootAdmin() || $user->role === 'super_admin');
        $userDiscountLimitPercent = $hasUnlimited ? null : ($userLimit ? (float) $userLimit->max_discount_percent : 0.0);

        return view('prescriptions.index', compact('prescriptions', 'medicines', 'accounts', 'discountAccounts', 'userDiscountLimitPercent'));
    }

    public function create()
    {
        abort_unless(auth()->user()->hasPermission('prescriptions.create'), 403, 'You do not have permission to create prescriptions.');

        $patients     = Patient::orderBy('first_name')->get();
        $doctorSlugs  = \App\Models\Role::slugsForSystemRole('doctor');
        $doctors      = Staff::with('user')
            ->where(function($q) use ($doctorSlugs) {
                $q->where('designation', 'Doctor')
                  ->orWhereHas('user', function($uq) use ($doctorSlugs) {
                      $uq->whereIn('role', $doctorSlugs);
                  });
            })
            ->where('status', 1)
            ->orderBy('first_name')
            ->get();
        $appointments = Appointment::with(['patient'])->where('status', '!=', 'cancelled')->latest()->get();
        $medicines    = Medicine::where('status', 1)->orderBy('name')->get();
        return view('prescriptions.create', compact('patients', 'doctors', 'appointments', 'medicines'));
    }

    public function store(Request $request)
    {
        abort_unless(auth()->user()->hasPermission('prescriptions.create'), 403, 'You do not have permission to create prescriptions.');

        // Filter out blank rows where medication_name is empty
        if ($request->has('items') && is_array($request->input('items'))) {
            $filteredItems = array_values(array_filter($request->input('items'), function($i) {
                return !empty(trim($i['medication_name'] ?? ''));
            }));
            $request->merge(['items' => $filteredItems]);
        }

        $hasStructuredItems = !empty($request->input('items'));

        $request->validate([
            'patient_id'      => 'required|exists:patients,id',
            'staff_id'        => 'required|exists:staff,id',
            'prescribed_date' => 'required|date',
            'notes'           => 'nullable|string',
            // At least one of medicines_list (legacy) or items[] (structured) must be present
            'medicines_list'  => $hasStructuredItems ? 'nullable|string' : 'required|string',
            'items'           => 'nullable|array',
            'items.*.medication_name' => 'required_with:items|string|max:200',
            'items.*.quantity'        => 'nullable|string|max:100',
            'items.*.frequency'       => 'nullable|string|max:100',
            'items.*.route_instruction' => 'nullable|string|max:255',
            'items.*.medicine_id'     => 'nullable|exists:medicines,id',
        ]);

        // Build a plain-text medicines summary for legacy compatibility
        // (used by PDF export, storeAjax paths, and legacy display fallback)
        $medicinesText = $request->input('medicines_list', '');
        if ($hasStructuredItems && empty(trim($medicinesText))) {
            $items = array_values(array_filter($request->input('items'), fn($i) => !empty(trim($i['medication_name'] ?? ''))));
            $medicinesText = collect($items)->map(function ($item, $idx) {
                $line = ($idx + 1) . '. ' . trim($item['medication_name']);
                $parts = array_filter([
                    $item['quantity'] ?? '',
                    $item['frequency'] ?? '',
                    $item['route_instruction'] ?? '',
                ]);
                if ($parts) {
                    $line .= ' — ' . implode(', ', $parts);
                }
                return $line;
            })->implode("\n");
        }

        $prescription = \Illuminate\Support\Facades\DB::transaction(function () use ($request, $medicinesText, $hasStructuredItems) {
            $prescription = Prescription::create([
                'prescription_number' => Prescription::generateNumber(),
                'patient_id'          => $request->patient_id,
                'staff_id'            => $request->staff_id,
                'appointment_id'      => $request->appointment_id ?: null,
                'medicines'           => $medicinesText,
                'notes'               => $request->notes,
                'prescribed_date'     => $request->prescribed_date,
                'status'              => 'active',
            ]);

            // Save structured medication items
            if ($hasStructuredItems) {
                $this->syncPrescriptionItems($prescription, $request->input('items', []));
            }

            return $prescription;
        });

        if ($request->input('redirect_to') === 'print') {
            return redirect()->route('prescriptions.show', ['prescription' => $prescription->id, 'print' => 'true'])->with('success', 'Prescription created successfully.');
        }

        return redirect()->route('prescriptions.index')->with('success', 'Prescription created successfully.');
    }

    public function show(Prescription $prescription)
    {
        $prescription->load(['patient', 'staff.user', 'appointment']);
        return view('prescriptions.show', compact('prescription'));
    }

    public function edit(Prescription $prescription)
    {
        if ($prescription->status === 'cancelled') {
            return redirect()->route('prescriptions.show', $prescription)
                             ->with('error', 'Cancelled prescriptions cannot be edited.');
        }

        $patients     = Patient::orderBy('first_name')->get();
        $doctorSlugs  = \App\Models\Role::slugsForSystemRole('doctor');
        $doctors      = Staff::with('user')
            ->where(function($q) use ($doctorSlugs) {
                $q->where('designation', 'Doctor')
                  ->orWhereHas('user', function($uq) use ($doctorSlugs) {
                      $uq->whereIn('role', $doctorSlugs);
                  });
            })
            ->where('status', 1)
            ->orderBy('first_name')
            ->get();
        $appointments = Appointment::with(['patient'])->where('status', '!=', 'cancelled')->latest()->get();
        $medicines    = Medicine::where('status', 1)->orderBy('name')->get();
        // Eager-load structured items for pre-populating the table
        $prescription->load('items');
        return view('prescriptions.edit', compact('prescription', 'patients', 'doctors', 'appointments', 'medicines'));
    }

    public function update(Request $request, Prescription $prescription)
    {
        if ($prescription->status === 'cancelled') {
            return redirect()->route('prescriptions.show', $prescription)
                             ->with('error', 'Cancelled prescriptions cannot be edited.');
        }

        // Filter out blank rows where medication_name is empty
        if ($request->has('items') && is_array($request->input('items'))) {
            $filteredItems = array_values(array_filter($request->input('items'), function($i) {
                return !empty(trim($i['medication_name'] ?? ''));
            }));
            $request->merge(['items' => $filteredItems]);
        }

        $hasStructuredItems = !empty($request->input('items'));

        $request->validate([
            'patient_id'      => 'required|exists:patients,id',
            'staff_id'        => 'required|exists:staff,id',
            'prescribed_date' => 'required|date',
            'notes'           => 'nullable|string',
            // medicines_list required only if no structured items submitted
            'medicines_list'  => $hasStructuredItems ? 'nullable|string' : 'required|string',
            'items'           => 'nullable|array',
            'items.*.medication_name'   => 'required_with:items|string|max:200',
            'items.*.quantity'          => 'nullable|string|max:100',
            'items.*.frequency'         => 'nullable|string|max:100',
            'items.*.route_instruction' => 'nullable|string|max:255',
            'items.*.medicine_id'       => 'nullable|exists:medicines,id',
        ]);

        // Build plain-text medicines summary for legacy compatibility
        $medicinesText = $request->input('medicines_list', $prescription->medicines ?? '');
        if ($hasStructuredItems && empty(trim($request->input('medicines_list', '')))) {
            $items = array_values(array_filter($request->input('items'), fn($i) => !empty(trim($i['medication_name'] ?? ''))));
            $medicinesText = collect($items)->map(function ($item, $idx) {
                $line = ($idx + 1) . '. ' . trim($item['medication_name']);
                $parts = array_filter([
                    $item['quantity'] ?? '',
                    $item['frequency'] ?? '',
                    $item['route_instruction'] ?? '',
                ]);
                if ($parts) {
                    $line .= ' — ' . implode(', ', $parts);
                }
                return $line;
            })->implode("\n");
        }

        \Illuminate\Support\Facades\DB::transaction(function () use ($request, $prescription, $medicinesText, $hasStructuredItems) {
            $prescription->update([
                'patient_id'      => $request->patient_id,
                'staff_id'        => $request->staff_id,
                'appointment_id'  => $request->appointment_id ?: null,
                'medicines'       => $medicinesText,
                'notes'           => $request->notes,
                'prescribed_date' => $request->prescribed_date,
            ]);

            // Sync structured items (delete old → insert new)
            if ($hasStructuredItems) {
                $this->syncPrescriptionItems($prescription, $request->input('items', []));
            }
        });

        return redirect()->route('prescriptions.show', $prescription)->with('success', 'Prescription updated successfully.');
    }

    /**
     * Delete existing structured items for a prescription, then insert fresh rows.
     * Filters out rows with empty medication_name (row added but not filled).
     */
    private function syncPrescriptionItems(Prescription $prescription, array $items): void
    {
        // Delete old structured items
        $prescription->items()->delete();

        $sortOrder = 0;
        foreach ($items as $item) {
            $name = trim($item['medication_name'] ?? '');
            if ($name === '') {
                continue; // skip empty rows
            }
            PrescriptionItem::create([
                'prescription_id'   => $prescription->id,
                'sort_order'        => $sortOrder++,
                'medicine_id'       => ($item['medicine_id'] ?? null) ?: null,
                'medication_name'   => $name,
                'quantity'          => trim($item['quantity'] ?? '') ?: null,
                'frequency'         => trim($item['frequency'] ?? '') ?: null,
                'route_instruction' => trim($item['route_instruction'] ?? '') ?: null,
            ]);
        }
    }

    public function destroy(Prescription $prescription)
    {
        if ($prescription->status !== 'cancelled') {
            return redirect()->route('prescriptions.index')
                             ->with('error', 'Only cancelled prescriptions can be deleted.');
        }

        $prescription->delete();
        return redirect()->route('prescriptions.index')->with('success', 'Prescription deleted successfully.');
    }

    public function dispense(Prescription $prescription)
    {
        $prescription->update(['status' => 'dispensed']);
        return redirect()->back()->with('success', 'Prescription marked as dispensed.');
    }

    public function cancel(Prescription $prescription)
    {
        $prescription->update(['status' => 'cancelled']);
        return redirect()->back()->with('success', 'Prescription cancelled.');
    }

    public function storeAjax(Request $request)
    {
        abort_unless(auth()->user()->hasPermission('prescriptions.create'), 403, 'You do not have permission to create prescriptions.');

        // Filter out blank structured rows before validation
        if ($request->has('items') && is_array($request->input('items'))) {
            $filteredItems = array_values(array_filter($request->input('items'), function ($i) {
                return !empty(trim($i['medication_name'] ?? ''));
            }));
            $request->merge(['items' => $filteredItems]);
        }

        $hasStructuredItems = !empty($request->input('items'));

        $request->validate([
            'patient_id'      => 'required|exists:patients,id',
            'staff_id'        => 'required|exists:staff,id',
            'prescribed_date' => 'required|date',
            'notes'           => 'nullable|string',
            'appointment_id'  => 'nullable|exists:appointments,id',
            // medicines_list required only when no structured items are submitted
            'medicines_list'  => $hasStructuredItems ? 'nullable|string' : 'required|string',
            'items'           => 'nullable|array',
            'items.*.medication_name'   => 'required_with:items|string|max:200',
            'items.*.quantity'          => 'nullable|string|max:100',
            'items.*.frequency'         => 'nullable|string|max:100',
            'items.*.route_instruction' => 'nullable|string|max:255',
            'items.*.medicine_id'       => 'nullable|exists:medicines,id',
        ]);

        // Build plain-text medicines summary for legacy compatibility
        $medicinesText = $request->input('medicines_list', '');
        if ($hasStructuredItems && empty(trim($medicinesText))) {
            $items = $request->input('items', []);
            $medicinesText = collect($items)->map(function ($item, $idx) {
                $line  = ($idx + 1) . '. ' . trim($item['medication_name']);
                $parts = array_filter([
                    $item['quantity'] ?? '',
                    $item['frequency'] ?? '',
                    $item['route_instruction'] ?? '',
                ]);
                if ($parts) {
                    $line .= ' — ' . implode(', ', $parts);
                }
                return $line;
            })->implode("\n");
        }

        $prescription = \Illuminate\Support\Facades\DB::transaction(function () use ($request, $medicinesText, $hasStructuredItems) {
            $prescription = Prescription::create([
                'prescription_number' => Prescription::generateNumber(),
                'patient_id'          => $request->patient_id,
                'staff_id'            => $request->staff_id,
                'appointment_id'      => $request->appointment_id ?: null,
                'medicines'           => $medicinesText,
                'notes'               => $request->notes,
                'prescribed_date'     => $request->prescribed_date,
                'status'              => 'active',
            ]);

            // Save structured medication items (Queue modal structured path)
            if ($hasStructuredItems) {
                $this->syncPrescriptionItems($prescription, $request->input('items', []));
            }

            return $prescription;
        });

        return response()->json([
            'success'         => true,
            'message'         => 'Prescription created successfully.',
            'prescription_id' => $prescription->id,
        ]);
    }

    public function updateStatus(Request $request, Prescription $prescription)
    {
        $request->validate([
            'status' => 'required|string|in:active,dispensed,partially_dispensed,completed,cancelled'
        ]);

        $prescription->update(['status' => $request->status]);

        return response()->json([
            'success' => true,
            'message' => 'Prescription status updated successfully.'
        ]);
    }
}
