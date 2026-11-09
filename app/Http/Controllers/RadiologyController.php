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

        // Doctor sees ONLY requests they personally requested (#10)
        if ($user->isDoctor()) {
            $staffId = $user->staff?->id;
            return $query->where('staff_id', $staffId ?? -1);
        }

        // Radiology technician sees assigned-to-me OR created/requested-by-me (#12)
        if ($user->role === 'radiology_technician' || $user->hasPermission('radiology.assignable')) {
            $staffId = $user->staff?->id;
            return $query->where(function($q) use ($user, $staffId) {
                $q->where('technician_id', $user->id);
                if ($staffId) {
                    $q->orWhere('staff_id', $staffId);
                }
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
        $technicians  = $this->getAssignableTechnicians();
        $admissions   = Admission::with('patient')->whereIn('status', ['admitted', 'under_treatment'])->get();
        $serviceTypes = \App\Models\RadiologyServiceType::where('status', true)->orderBy('name')->get();
        return view('radiology.create', compact('patients', 'doctors', 'technicians', 'admissions', 'serviceTypes'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'patient_id'   => 'required|exists:patients,id',
            'service_type' => 'required|string|max:255',
            'service_name' => 'required|string|max:255',
            'request_date' => 'required|date',
        ]);

        RadiologyRequest::create([
            'request_number'    => RadiologyRequest::generateRequestNumber(),
            'patient_id'        => $request->patient_id,
            'staff_id'          => $request->staff_id ?: null,
            'technician_id'     => $request->technician_id ?: null,
            'appointment_id'    => $request->appointment_id ?: null,
            'admission_id'      => $request->admission_id ?: null,
            'emergency_case_id' => $request->emergency_case_id ?: null,
            'service_type'      => $request->service_type,
            'service_name'      => $request->service_name,
            'request_date'      => $request->request_date,
            'clinical_notes'    => $request->clinical_notes,
            'cost'              => $request->cost ?? 0,
            'status'            => 'pending',
            'payment_status'    => 'unpaid',
        ]);

        return redirect()->route('radiology.index')->with('success', 'Radiology request created successfully.');
    }

    public function show(RadiologyRequest $radiology)
    {
        $radiology->load(['patient', 'doctor', 'technician', 'admission', 'emergencyCase', 'bill']);
        return view('radiology.show', compact('radiology'));
    }

    public function edit(RadiologyRequest $radiology)
    {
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
        $request->validate([
            'service_type' => 'required|string|max:255',
            'service_name' => 'required|string|max:255',
            'request_date' => 'required|date',
            'status'       => 'nullable|in:pending,in_progress,completed,cancelled',
        ]);

        // If results/findings are being submitted, enforce radiology.result permission (#13)
        if (($request->filled('findings') || $request->filled('impression')) && !auth()->user()->isAdmin() && !auth()->user()->hasPermission('radiology.result')) {
            abort(403, 'Unauthorized. You do not have permission to enter/submit Radiology Results.');
        }

        $data = $request->only([
            'staff_id', 'technician_id', 'service_type', 'service_name',
            'request_date', 'clinical_notes', 'findings', 'impression',
            'result_summary', 'recommendations', 'result_notes',
            'cost',
        ]);

        // Request status is read-only on edit form and preserved as the existing request status
        $data['status'] = $radiology->status;
        // NOTE: payment_status is a computed accessor derived from the linked bill — never written here

        // Handle file upload
        if ($request->hasFile('report_file')) {
            if ($radiology->report_file) {
                Storage::disk('public')->delete($radiology->report_file);
            }
            $data['report_file'] = $request->file('report_file')->store('radiology', 'public');
        }

        $radiology->update($data);
        return redirect()->route('radiology.show', $radiology)->with('success', 'Radiology request updated successfully.');
    }

    public function destroy(RadiologyRequest $radiology)
    {
        if ($radiology->report_file) {
            Storage::disk('public')->delete($radiology->report_file);
        }
        $radiology->delete();
        return redirect()->route('radiology.index')->with('success', 'Radiology request deleted.');
    }

    public function complete(Request $request, RadiologyRequest $radiology)
    {
        // Enforce Radiology Result permission server-side (#13)
        if (!auth()->user()->isAdmin() && !auth()->user()->hasPermission('radiology.result')) {
            abort(403, 'Unauthorized. You do not have permission to enter/submit Radiology Results.');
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
        $request->validate([
            'patient_id'   => 'required|exists:patients,id',
            'service_type' => 'required|string|max:255',
            'service_name' => 'required|string|max:255',
            'request_date' => 'required|date',
            'cost'         => 'nullable|numeric',
        ]);

        $radiology = RadiologyRequest::create([
            'request_number'    => RadiologyRequest::generateRequestNumber(),
            'patient_id'        => $request->patient_id,
            'staff_id'          => $request->staff_id ?: null,
            'technician_id'     => $request->technician_id ?: null,
            'appointment_id'    => $request->appointment_id ?: null,
            'admission_id'      => $request->admission_id ?: null,
            'emergency_case_id' => $request->emergency_case_id ?: null,
            'service_type'      => $request->service_type,
            'service_name'      => $request->service_name,
            'request_date'      => $request->request_date,
            'clinical_notes'    => $request->clinical_notes,
            'cost'              => $request->cost ?? 0,
            'status'            => 'pending',
            'payment_status'    => 'unpaid',
        ]);

        return response()->json([
            'success'      => true,
            'message'      => 'Radiology request created successfully.',
            'radiology_id' => $radiology->id,
        ]);
    }

    public function storeResult(Request $request, RadiologyRequest $radiology)
    {
        // Enforce Radiology Result permission server-side (#13)
        if (!auth()->user()->isAdmin() && !auth()->user()->hasPermission('radiology.result')) {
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
     * Get technicians with status 1 who have the radiology.assignable permission.
     */
    private function getAssignableTechnicians()
    {
        return User::with('staff')->where('status', 1)->get()->filter(function($u) {
            return !$u->isRootAdmin() && $u->hasPermission('radiology.assignable');
        })->sortBy('name')->values();
    }
}
