<?php

namespace App\Http\Controllers;

use App\Models\RadiologyRequest;
use App\Models\Patient;
use App\Models\Staff;
use App\Models\User;
use App\Models\Appointment;
use App\Models\Admission;
use App\Models\Permission;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class RadiologyController extends Controller
{
    public function index()
    {
        $query = RadiologyRequest::with(['patient', 'doctor.user', 'technician', 'bill'])
            ->orderBy('created_at', 'desc');

        $query = $this->applyVisibilityScope($query);
        $requests = $query->get();

        return view('radiology.index', compact('requests'));
    }

    /**
     * Scope radiology requests based on user role and permissions (#10 & #12).
     */
    private function applyVisibilityScope($query)
    {
        $user = auth()->user();
        if (!$user) return $query;

        // Super Admin & Admin see all requests
        if ($user->isAdmin() || $user->isRootAdmin()) {
            return $query;
        }

        // Receptionists immediately see submitted requests regardless of release or bill status
        if ($user->isReceptionist()) {
            return $query;
        }

        // Doctor sees ONLY requests they personally requested (#10)
        if ($user->isDoctor()) {
            $staffId = $user->staff?->id;
            return $query->where('staff_id', $staffId ?? -1);
        }

        // Radiology Technician sees ONLY released, billed requests assigned to them or unassigned (technician_id ONLY)
        if ($user->isRadiologyTechnician()) {
            return $query->where('is_released', true)
                         ->whereNotNull('bill_id')
                         ->where(function($q) use ($user) {
                             $q->where('technician_id', $user->id)
                               ->orWhereNull('technician_id');
                         });
        }

        // Preserve restriction for any other non-reception/non-admin role with radiology.assignable
        if ($user->hasPermission('radiology.assignable')) {
            return $query->where('is_released', true)
                         ->whereNotNull('bill_id')
                         ->where(function($q) use ($user) {
                             $q->where('technician_id', $user->id)
                               ->orWhereNull('technician_id');
                         });
        }

        return $query;
    }

    public function create()
    {
        $patients     = Patient::orderBy('first_name')->get();
        // Requesting Doctor contains ONLY Doctor users (#17)
        $doctors      = Staff::with('user')
            ->where(function($q) {
                $q->where('designation', 'Doctor')
                  ->orWhereHas('user', function($uq) {
                      $uq->where('role', 'doctor');
                  });
            })
            ->where('status', 1)
            ->orderBy('first_name')
            ->get();
        $isDoctor     = auth()->user()->isDoctor() || auth()->user()->role === 'doctor';
        $technicians  = $isDoctor ? collect() : $this->getAssignableTechnicians();
        $admissions   = Admission::with('patient')->whereIn('status', ['admitted', 'under_treatment'])->get();
        $serviceTypes = \App\Models\RadiologyServiceType::where('status', true)->orderBy('name')->get();
        return view('radiology.create', compact('patients', 'doctors', 'technicians', 'admissions', 'serviceTypes'));
    }

    public function store(Request $request)
    {
        $user = auth()->user();
        $isDoctor = $user && $user->isDoctor() && !$user->isAdmin() && !$user->isRootAdmin();

        if ($isDoctor) {
            $doctorStaffId = $user->staff?->id;
            if (!$doctorStaffId) {
                $this->denyAccess($request, 'Unauthorized. Doctors without a linked staff profile cannot create radiology requests.');
            }
            if ($request->filled('staff_id') && (int)$request->staff_id !== (int)$doctorStaffId) {
                $this->denyAccess($request, 'Unauthorized. Doctors cannot attribute radiology requests to another doctor.');
            }
        }

        $request->validate([
            'patient_id'   => 'required|exists:patients,id',
            'service_type' => 'required|string|max:255',
            'service_name' => 'required|string|max:255',
            'request_date' => 'required|date',
        ]);

        $staffId = $isDoctor ? $user->staff->id : ($request->staff_id ?: null);
        $technicianId = $isDoctor ? null : ($request->technician_id ?: null);
        $initialCost = $this->resolveRequestCostForSave(null, $request->service_type);

        RadiologyRequest::create([
            'patient_id'        => $request->patient_id,
            'staff_id'          => $staffId,
            'technician_id'     => $technicianId,
            'appointment_id'    => $request->appointment_id ?: null,
            'admission_id'      => $request->admission_id ?: null,
            'emergency_case_id' => $request->emergency_case_id ?: null,
            'service_type'      => $request->service_type,
            'service_name'      => $request->service_name,
            'request_date'      => $request->request_date,
            'clinical_notes'    => $request->clinical_notes,
            'cost'              => $initialCost,
            'status'            => 'pending',
            'payment_status'    => 'unpaid',
            'is_released'       => false,
        ]);

        return redirect()->route('radiology.index')->with('success', 'Radiology request created successfully.');
    }

    public function show(Request $request, RadiologyRequest $radiology)
    {
        $this->authorizeRecordScope(auth()->user(), $radiology, requireReleasedForTech: true, requireBillForTech: true, request: $request);

        $radiology->load(['patient', 'doctor', 'technician', 'admission', 'emergencyCase', 'bill']);
        return view('radiology.show', compact('radiology'));
    }

    public function edit(Request $request, RadiologyRequest $radiology)
    {
        $this->authorizeRecordScope(auth()->user(), $radiology, requireReleasedForTech: true, requireBillForTech: true, request: $request);

        $patients    = Patient::orderBy('first_name')->get();
        // Requesting Doctor contains ONLY Doctor users (#17)
        $doctors     = Staff::with('user')
            ->where(function($q) {
                $q->where('designation', 'Doctor')
                  ->orWhereHas('user', function($uq) {
                      $uq->where('role', 'doctor');
                  });
            })
            ->where('status', 1)
            ->orderBy('first_name')
            ->get();
        $technicians = $this->getAssignableTechnicians();
        $serviceTypes = \App\Models\RadiologyServiceType::where('status', true)
            ->orWhere('code', $radiology->service_type)
            ->orderBy('name')
            ->get();
        return view('radiology.edit', compact('radiology', 'patients', 'doctors', 'technicians', 'serviceTypes'));
    }

    public function update(Request $request, RadiologyRequest $radiology)
    {
        $user = auth()->user();
        $this->authorizeRecordScope($user, $radiology, requireReleasedForTech: true, requireBillForTech: true, request: $request);

        $isReceptionist = $user && $user->isReceptionist() && !$user->isAdmin() && !$user->isRootAdmin();
        $isDoctor = $user && $user->isDoctor() && !$user->isAdmin() && !$user->isRootAdmin();
        $isTechnician = $user && $user->isRadiologyTechnician() && !$user->isAdmin() && !$user->isRootAdmin();

        // Receptionists must never modify clinical result fields or report attachments (reject atomically before validation/write)
        if ($isReceptionist) {
            foreach (['findings', 'impression', 'result_summary', 'recommendations', 'result_notes'] as $clinicalField) {
                if ($request->exists($clinicalField)) {
                    $incoming = $request->input($clinicalField);
                    $existing = $radiology->{$clinicalField};
                    if (($incoming !== null && $incoming !== '') || ($existing !== null && $existing !== '')) {
                        $this->denyAccess($request, 'Unauthorized. Receptionists cannot enter or modify clinical radiology result fields.');
                    }
                }
            }
            if ($request->hasFile('report_file') || $request->exists('report_file')) {
                $incomingFile = $request->input('report_file');
                if ($request->hasFile('report_file') || ($incomingFile !== null && $incomingFile !== '') || !empty($radiology->report_file)) {
                    $this->denyAccess($request, 'Unauthorized. Receptionists cannot upload or modify radiology report attachments.');
                }
            }
        }

        // Doctors cannot reassign or alter requesting doctor ownership
        if ($isDoctor && $request->exists('staff_id') && (int)$request->input('staff_id') !== (int)$radiology->staff_id) {
            $this->denyAccess($request, 'Unauthorized. Doctors cannot reassign the requesting doctor on a radiology request.');
        }

        // Technicians cannot modify Reception/Billing-managed cost
        if ($isTechnician && $request->exists('cost')) {
            $incomingCost = $request->input('cost');
            if ($incomingCost !== null && $incomingCost !== '' && (int)round(((float)$incomingCost) * 100) !== (int)round(((float)$radiology->cost) * 100)) {
                $this->denyAccess($request, 'Unauthorized. Radiology Technicians cannot modify radiology service cost.');
            }
        }

        $request->validate([
            'service_type' => 'required|string|max:255',
            'service_name' => 'required|string|max:255',
            'request_date' => 'required|date',
            'status'       => 'nullable|in:pending,in_progress,completed,cancelled',
            'cost'         => 'nullable|numeric|min:0|max:99999999.99',
        ]);

        // If results/findings are being submitted, enforce radiology.result permission (#13)
        if (($request->filled('findings') || $request->filled('impression')) && !$user->isAdmin() && !$user->hasPermission('radiology.result')) {
            $this->denyAccess($request, 'Unauthorized. You do not have permission to enter/submit Radiology Results.');
        }

        if ($isReceptionist) {
            $data = $request->only([
                'staff_id', 'technician_id', 'service_type', 'service_name',
                'request_date', 'clinical_notes', 'cost',
            ]);
        } else {
            $data = $request->only([
                'staff_id', 'technician_id', 'service_type', 'service_name',
                'request_date', 'clinical_notes', 'findings', 'impression',
                'result_summary', 'recommendations', 'result_notes',
                'cost',
            ]);
        }

        $data['cost'] = $this->resolveRequestCostForSave(
            $radiology,
            $request->service_type,
            $request->exists('cost') ? $request->input('cost') : null,
            !$isDoctor && !$isTechnician
        );

        if ($isDoctor) {
            $data['staff_id'] = $radiology->staff_id;
        }

        // Request status is read-only on edit form and preserved as the existing request status
        $data['status'] = $radiology->status;
        // NOTE: payment_status is a computed accessor derived from the linked bill — never written here

        // Handle file upload (strictly blocked for Receptionists above)
        if (!$isReceptionist && $request->hasFile('report_file')) {
            if ($radiology->report_file) {
                Storage::disk('public')->delete($radiology->report_file);
            }
            $data['report_file'] = $request->file('report_file')->store('radiology', 'public');
        }

        $radiology->update($data);
        return redirect()->route('radiology.show', $radiology)->with('success', 'Radiology request updated successfully.');
    }

    public function destroy(Request $request, RadiologyRequest $radiology)
    {
        $this->authorizeRecordScope(auth()->user(), $radiology, requireReleasedForTech: true, requireBillForTech: true, request: $request);

        if ($radiology->report_file) {
            Storage::disk('public')->delete($radiology->report_file);
        }
        $radiology->delete();
        return redirect()->route('radiology.index')->with('success', 'Radiology request deleted.');
    }

    public function complete(Request $request, RadiologyRequest $radiology)
    {
        $user = auth()->user();
        if ($user && $user->isReceptionist() && !$user->isAdmin() && !$user->isRootAdmin()) {
            $this->denyAccess($request, 'Unauthorized. Receptionists cannot complete radiology requests or submit clinical results.');
        }

        $this->authorizeRecordScope($user, $radiology, requireReleasedForTech: true, requireBillForTech: true, request: $request);

        // Enforce Radiology Result permission server-side (#13)
        if (!$user->isAdmin() && !$user->hasPermission('radiology.result')) {
            $this->denyAccess($request, 'Unauthorized. You do not have permission to enter/submit Radiology Results.');
        }

        $request->validate([
            'findings'        => 'required|string',
            'impression'      => 'nullable|string',
            'result_summary'  => 'nullable|string',
            'recommendations' => 'nullable|string',
            'result_notes'    => 'nullable|string',
        ]);

        $data = [
            'findings'        => $request->findings,
            'impression'      => $request->impression,
            'result_summary'  => $request->result_summary,
            'recommendations' => $request->recommendations,
            'result_notes'    => $request->result_notes,
            'status'          => 'completed',
            'completed_at'    => now(),
        ];

        if ($request->hasFile('report_file')) {
            if ($radiology->report_file) {
                Storage::disk('public')->delete($radiology->report_file);
            }
            $data['report_file'] = $request->file('report_file')->store('radiology', 'public');
        }

        $radiology->update($data);
        return redirect()->route('radiology.show', $radiology)->with('success', 'Radiology report completed.');
    }

    public function storeAjax(Request $request)
    {
        $user = auth()->user();
        $isDoctor = $user && $user->isDoctor() && !$user->isAdmin() && !$user->isRootAdmin();

        if ($isDoctor) {
            $doctorStaffId = $user->staff?->id;
            if (!$doctorStaffId) {
                $this->denyAccess($request, 'Unauthorized. Doctors without a linked staff profile cannot create radiology requests.');
            }
            if ($request->filled('staff_id') && (int)$request->staff_id !== (int)$doctorStaffId) {
                $this->denyAccess($request, 'Unauthorized. Doctors cannot attribute radiology requests to another doctor.');
            }
        }

        $request->validate([
            'patient_id'   => 'required|exists:patients,id',
            'service_type' => 'required|string|max:255',
            'service_name' => 'required|string|max:255',
            'request_date' => 'required|date',
        ]);

        $staffId = $isDoctor ? $user->staff->id : ($request->staff_id ?: null);
        $technicianId = $isDoctor ? null : ($request->technician_id ?: null);
        $initialCost = $this->resolveRequestCostForSave(null, $request->service_type);

        $radiology = RadiologyRequest::create([
            'patient_id'        => $request->patient_id,
            'staff_id'          => $staffId,
            'technician_id'     => $technicianId,
            'appointment_id'    => $request->appointment_id ?: null,
            'admission_id'      => $request->admission_id ?: null,
            'emergency_case_id' => $request->emergency_case_id ?: null,
            'service_type'      => $request->service_type,
            'service_name'      => $request->service_name,
            'request_date'      => $request->request_date,
            'clinical_notes'    => $request->clinical_notes,
            'cost'              => $initialCost,
            'status'            => 'pending',
            'payment_status'    => 'unpaid',
            'is_released'       => false,
        ]);

        return response()->json([
            'success'      => true,
            'message'      => 'Radiology request created successfully.',
            'radiology_id' => $radiology->id,
        ]);
    }

    public function storeResult(Request $request, RadiologyRequest $radiology)
    {
        $user = auth()->user();
        if ($user && $user->isReceptionist() && !$user->isAdmin() && !$user->isRootAdmin()) {
            $this->denyAccess($request, 'Unauthorized. Receptionists cannot enter or submit Radiology Results.');
        }

        $this->authorizeRecordScope($user, $radiology, requireReleasedForTech: true, requireBillForTech: true, request: $request);

        // Enforce Radiology Result permission server-side (#13)
        if (!$user->isAdmin() && !$user->hasPermission('radiology.result')) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized. You do not have permission to enter/submit Radiology Results.'
            ], 403);
        }

        $request->validate([
            'findings'        => 'required|string',
            'impression'      => 'nullable|string',
            'result_summary'  => 'nullable|string',
            'recommendations' => 'nullable|string',
            'result_notes'    => 'nullable|string',
            'report_file'     => 'nullable|file|mimes:jpeg,png,jpg,gif,pdf,doc,docx,zip,txt|max:10240',
        ]);

        $data = [
            'findings'        => $request->findings,
            'impression'      => $request->impression,
            'result_summary'  => $request->result_summary,
            'recommendations' => $request->recommendations,
            'result_notes'    => $request->result_notes,
            'status'          => 'completed',
            'completed_at'    => now(),
        ];

        if ($request->hasFile('report_file')) {
            if ($radiology->report_file) {
                Storage::disk('public')->delete($radiology->report_file);
            }
            $data['report_file'] = $request->file('report_file')->store('radiology', 'public');
        }

        $radiology->update($data);

        return response()->json([
            'success' => true,
            'message' => 'Radiology result saved successfully.',
        ]);
    }

    /**
     * AJAX endpoint to update radiology request status (pending → in_progress → completed).
     */
    public function updateStatus(Request $request, RadiologyRequest $radiology)
    {
        $user = auth()->user();
        if ($user && $user->isReceptionist() && !$user->isAdmin() && !$user->isRootAdmin()) {
            $this->denyAccess($request, 'Unauthorized. Receptionists cannot change radiology processing status.');
        }

        $this->authorizeRecordScope($user, $radiology, requireReleasedForTech: true, requireBillForTech: true, request: $request);

        $request->validate([
            'status' => 'required|in:pending,in_progress,completed,cancelled',
        ]);

        $data = ['status' => $request->status];

        if ($request->status === 'completed' && !$radiology->completed_at) {
            $data['completed_at'] = now();
        }

        $radiology->update($data);

        return response()->json([
            'success'    => true,
            'new_status' => $radiology->status,
            'message'    => 'Status updated to ' . ucfirst(str_replace('_', ' ', $radiology->status)) . '.',
        ]);
    }

    /**
     * Release radiology request to the department (Receptionist or Admin only).
     * Enforces that a valid corresponding bill exists before release.
     * Payment status is NOT required for release (unpaid/partial/paid bills are valid).
     */
    public function releaseToRadiology(Request $request, RadiologyRequest $radiology)
    {
        $user = auth()->user();
        if (!$user) {
            abort(401);
        }

        if ($user->isDoctor() && !$user->isAdmin() && !$user->isRootAdmin()) {
            $this->denyAccess($request, 'Unauthorized. Doctors cannot release radiology requests to the department.');
        }

        if ($user->isRadiologyTechnician() && !$user->isAdmin() && !$user->isRootAdmin()) {
            $this->denyAccess($request, 'Unauthorized. Radiology Technicians cannot release radiology requests to the department.');
        }

        $isAuthorizedToRelease = $user->isRootAdmin() || $user->isAdmin() || $user->isReceptionist();
        if (!$isAuthorizedToRelease) {
            $this->denyAccess($request, 'Unauthorized. Only Receptionists and Administrators can release radiology requests.');
        }

        $result = DB::transaction(function () use ($request, $radiology, $user) {
            $locked = RadiologyRequest::whereKey($radiology->id)->lockForUpdate()->firstOrFail();

            if ($locked->is_released) {
                return [
                    'ok'      => false,
                    'status'  => 422,
                    'message' => "Radiology request #{$locked->request_number} has already been released.",
                ];
            }

            // Bill validation: Require a valid corresponding bill before release (payment is NOT required)
            $billId = $request->filled('bill_id') ? (int)$request->bill_id : (int)$locked->bill_id;

            if (!$billId) {
                return [
                    'ok'      => false,
                    'status'  => 422,
                    'message' => 'Cannot release radiology request: A corresponding patient bill must be created before release.',
                ];
            }

            $bill = \App\Models\Bill::find($billId);
            if (!$bill) {
                return [
                    'ok'      => false,
                    'status'  => 422,
                    'message' => 'Cannot release radiology request: The specified bill does not exist.',
                ];
            }

            // Mismatched patient validation
            if ((int)$bill->patient_id !== (int)$locked->patient_id) {
                return [
                    'ok'      => false,
                    'status'  => 422,
                    'message' => 'Cannot release radiology request: Bill #' . $bill->bill_number . ' belongs to a different patient.',
                ];
            }

            // Prevent replacing an existing valid bill association with a different bill
            if ($locked->bill_id && (int)$locked->bill_id !== (int)$bill->id) {
                $existingBill = \App\Models\Bill::find($locked->bill_id);
                if ($existingBill && (int)$existingBill->patient_id === (int)$locked->patient_id) {
                    return [
                        'ok'      => false,
                        'status'  => 422,
                        'message' => 'Cannot replace existing bill association #' . $existingBill->bill_number . ' with a different bill.',
                    ];
                }
            }

            // Verify association between the bill and this specific radiology request
            $isLinked = ((int)$locked->bill_id === (int)$bill->id) || $bill->radiologyRequests()->where('id', $locked->id)->exists();
            if (!$isLinked && !empty($bill->notes)) {
                $decoded = json_decode($bill->notes, true);
                if (is_array($decoded) && !empty($decoded['items'])) {
                    foreach ($decoded['items'] as $it) {
                        if ((isset($it['radiology_request_id']) && (int)$it['radiology_request_id'] === (int)$locked->id) ||
                            (isset($it['type']) && in_array(strtolower($it['type']), ['radiology', 'xray', 'scan']) && isset($it['id']) && (int)$it['id'] === (int)$locked->id)) {
                            $isLinked = true;
                            break;
                        }
                    }
                }
            }

            if (!$isLinked) {
                return [
                    'ok'      => false,
                    'status'  => 422,
                    'message' => 'Cannot release radiology request: Bill #' . $bill->bill_number . ' is not associated with this specific radiology request.',
                ];
            }

            $locked->update([
                'bill_id'     => $bill->id,
                'is_released' => true,
                'released_at' => now(),
                'released_by' => $user->id,
            ]);

            return [
                'ok'          => true,
                'status'      => 200,
                'message'     => "Radiology request #{$locked->request_number} released successfully to Radiology.",
                'radiology'   => $locked->fresh(),
            ];
        });

        if (!$result['ok']) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => $result['message']], $result['status']);
            }
            return redirect()->back()->with('error', $result['message']);
        }

        $releasedRad = $result['radiology'];
        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success'      => true,
                'message'      => $result['message'],
                'radiology_id' => $releasedRad->id,
                'is_released'  => true,
                'released_at'  => $releasedRad->released_at->toDateTimeString(),
            ]);
        }

        return redirect()->back()->with('success', $result['message']);
    }

    /**
     * Enforce record-level Doctor ownership and Radiology Technician assignment/release rules.
     */
    private function authorizeRecordScope(?User $user, RadiologyRequest $radiology, bool $requireReleasedForTech = false, bool $requireBillForTech = true, ?Request $request = null): void
    {
        if (!$user) {
            abort(401);
        }

        if ($user->isAdmin() || $user->isRootAdmin()) {
            return;
        }

        if ($user->isDoctor()) {
            $staffId = $user->staff?->id;
            if (!$staffId || (int)$radiology->staff_id !== (int)$staffId) {
                $this->denyAccess($request, 'Unauthorized. You may only access radiology requests you requested.');
            }
            return;
        }

        if ($user->isRadiologyTechnician()) {
            if ($requireBillForTech && !$radiology->bill_id) {
                $this->denyAccess($request, 'Radiology requests must have a generated bill before technician access.');
            }

            $isAssignedToTech = !$radiology->technician_id
                || (int)$radiology->technician_id === (int)$user->id;

            if (!$isAssignedToTech) {
                $this->denyAccess($request, 'Unauthorized. This radiology request is assigned to another technician.');
            }

            if ($requireReleasedForTech && !$radiology->is_released) {
                $this->denyAccess($request, 'Radiology requests must be released before a technician can edit or process them.');
            }
            return;
        }

        if ($user->isReceptionist()) {
            return;
        }

        if ($user->hasPermission('radiology.assignable')) {
            if (!$radiology->is_released || !$radiology->bill_id) {
                $this->denyAccess($request, 'Unauthorized. Request is not released and billed.');
            }
            $isAssigned = !$radiology->technician_id
                || (int)$radiology->technician_id === (int)$user->id;
            if (!$isAssigned) {
                $this->denyAccess($request, 'Unauthorized. This radiology request is assigned to another user.');
            }
        }
    }

    /**
     * Abort with 403 JSON for AJAX/JSON requests or standard HTTP 403 otherwise.
     */
    private function denyAccess(?Request $request, string $message): never
    {
        if ($request && ($request->expectsJson() || $request->ajax())) {
            throw new \Illuminate\Http\Exceptions\HttpResponseException(
                response()->json([
                    'success' => false,
                    'message' => $message,
                ], 403)
            );
        }

        abort(403, $message);
    }

    /**
     * Get genuine Radiology Technicians with status 1 who have the radiology.assignable permission.
     */
    private function getAssignableTechnicians()
    {
        return User::with('staff')->where('status', 1)->get()->filter(function($u) {
            return !$u->isRootAdmin() && $u->isRadiologyTechnician() && $u->hasPermission('radiology.assignable');
        })->sortBy('name')->values();
    }

    /**
     * Resolve the configured default price for a radiology service type code.
     */
    private function resolveServiceTypePrice(?string $serviceTypeCode): float
    {
        if (!$serviceTypeCode || !\Illuminate\Support\Facades\Schema::hasColumn('radiology_service_types', 'price')) {
            return 0.0;
        }

        $price = \App\Models\RadiologyServiceType::where('code', $serviceTypeCode)->value('price');
        return max(round((float) ($price ?? 0), 2), 0.0);
    }

    /**
     * Resolve request cost safely:
     * - Service Type price prefills ONLY when the request has no linked bill (bill_id IS NULL)
     *   and no existing positive configured cost (cost <= 0).
     * - Billed requests or requests with an existing positive cost strictly retain stored cost
     *   unless an authorized non-Doctor/non-Technician user explicitly edits an unbilled request cost.
     */
    private function resolveRequestCostForSave(
        ?RadiologyRequest $existing,
        string $serviceTypeCode,
        mixed $submittedCost = null,
        bool $allowManualCost = false
    ): float {
        if ($existing === null) {
            if ($allowManualCost && $submittedCost !== null && $submittedCost !== '' && (float) $submittedCost > 0) {
                return round((float) $submittedCost, 2);
            }
            return $this->resolveServiceTypePrice($serviceTypeCode);
        }

        if ($existing->bill_id !== null) {
            return round((float) $existing->cost, 2);
        }

        $existingCost = (float) $existing->cost;
        if ($existingCost > 0) {
            if ($allowManualCost && $submittedCost !== null && $submittedCost !== '') {
                return max(round((float) $submittedCost, 2), 0.0);
            }
            return round($existingCost, 2);
        }

        // Unbilled and no existing positive cost (cost <= 0): explicit positive cost or service type price
        if ($allowManualCost && $submittedCost !== null && $submittedCost !== '' && (float) $submittedCost > 0) {
            return round((float) $submittedCost, 2);
        }

        return $this->resolveServiceTypePrice($serviceTypeCode);
    }
}
