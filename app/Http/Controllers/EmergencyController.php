<?php

namespace App\Http\Controllers;

use App\Models\EmergencyCase;
use App\Models\Patient;
use App\Models\Staff;
use App\Models\Department;
use App\Models\Admission;
use App\Models\Bed;
use App\Models\Ward;
use App\Models\Appointment;
use Illuminate\Http\Request;
use Carbon\Carbon;

class EmergencyController extends Controller
{
    public function index()
    {
        $cases = EmergencyCase::with(['patient', 'staff', 'department'])
            ->orderBy('arrival_at', 'desc')
            ->get();
        return view('emergency.index', compact('cases'));
    }

    public function create()
    {
        $patients    = Patient::orderBy('first_name')->get();
        // Emergency Doctor: show ONLY users with Doctor role, including inactive (#34)
        $doctors     = Staff::with(['user', 'department'])
            ->where(function($q) {
                $q->where('designation', 'Doctor')
                  ->orWhere('designation', 'Consultant')
                  ->orWhere('designation', 'Specialist')
                  ->orWhereHas('user', function($uq) {
                      $uq->where('role', 'doctor');
                  });
            })
            ->orderBy('first_name')
            ->get();
        $departments = Department::orderBy('name')->get();
        return view('emergency.create', compact('patients', 'doctors', 'departments'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'patient_id'    => 'required|exists:patients,id',
            'triage_level'  => 'required|in:critical,high,moderate,low',
            'arrival_at'    => 'required|date',
            'chief_complaint' => 'nullable|string|max:500',
        ]);

        EmergencyCase::create([
            'case_number'        => EmergencyCase::generateCaseNumber(),
            'patient_id'         => $request->patient_id,
            'staff_id'           => $request->staff_id ?: null,
            'department_id'      => $request->department_id ?: null,
            'triage_level'       => $request->triage_level,
            'arrival_at'         => $request->arrival_at,
            'referred_by'        => $request->referred_by,
            'chief_complaint'    => $request->chief_complaint,
            'emergency_notes'    => $request->emergency_notes,
            'immediate_treatment'=> $request->immediate_treatment,
            'status'             => 'waiting',
        ]);

        return redirect()->route('emergency.index')->with('success', 'Emergency case registered successfully.');
    }

    public function show(EmergencyCase $emergency)
    {
        $emergency->load(['patient', 'staff', 'department', 'vitalSigns.recorder', 'radiologyRequests', 'referrals']);
        $allDoctors     = Staff::with('user')->orderBy('first_name')->get();
        $wards          = Ward::with('beds')->get();
        $departments    = Department::orderBy('name')->get();
        return view('emergency.show', compact('emergency', 'allDoctors', 'wards', 'departments'));
    }

    public function edit(EmergencyCase $emergency)
    {
        $patients    = Patient::orderBy('first_name')->get();
        $doctors     = Staff::with('user')->orderBy('first_name')->get();
        $departments = Department::orderBy('name')->get();
        return view('emergency.edit', compact('emergency', 'patients', 'doctors', 'departments'));
    }

    public function update(Request $request, EmergencyCase $emergency)
    {
        $request->validate([
            'triage_level' => 'required|in:critical,high,moderate,low',
            'status'       => 'required|in:waiting,under_treatment,admitted,referred,discharged,deceased',
            'arrival_at'   => 'required|date',
        ]);

        // Enforce emergency.discharge permission when discharging or marking deceased
        if (in_array($request->status, ['discharged', 'deceased'])
            && !auth()->user()->isRootAdmin()
            && !auth()->user()->hasPermission('emergency.discharge')) {
            abort(403, 'Unauthorized action. You do not have permission to discharge emergency cases.');
        }

        $data = $request->only([
            'patient_id', 'staff_id', 'department_id', 'triage_level',
            'arrival_at', 'referred_by', 'chief_complaint',
            'emergency_notes', 'immediate_treatment', 'status',
        ]);

        if (in_array($request->status, ['discharged', 'deceased']) && !$emergency->discharge_at) {
            $data['discharge_at'] = now();
        }

        $emergency->update($data);
        return redirect()->route('emergency.show', $emergency)->with('success', 'Emergency case updated successfully.');
    }

    public function destroy(EmergencyCase $emergency)
    {
        $emergency->delete();
        return redirect()->route('emergency.index')->with('success', 'Emergency case deleted.');
    }

    /**
     * Convert ER case to IPD Admission
     */
    public function convertToAdmission(Request $request, EmergencyCase $emergency)
    {
        $request->validate([
            'ward_id'  => 'required|exists:wards,id',
            'diagnosis'=> 'required|string|max:500',
        ]);

        $admission = Admission::create([
            'admission_number'  => 'ADM-' . str_pad(Admission::max('id') + 1, 5, '0', STR_PAD_LEFT),
            'patient_id'        => $emergency->patient_id,
            'ward_id'           => $request->ward_id,
            'bed_id'            => $request->bed_id ?: null,
            'staff_id'          => $emergency->staff_id,
            'department_id'     => $emergency->department_id,
            'admission_date'    => now()->toDateString(),
            'diagnosis'         => $request->diagnosis,
            'notes'             => 'Converted from Emergency Case ' . $emergency->case_number,
            'status'            => 'admitted',
        ]);

        $emergency->update(['status' => 'admitted', 'admission_id' => $admission->id]);

        if ($request->bed_id) {
            Bed::where('id', $request->bed_id)->update(['status' => 'occupied']);
        }

        return redirect()->route('admissions.show', $admission)->with('success', 'Patient converted to IPD admission successfully.');
    }

    /**
     * Convert ER case to OPD Appointment
     */
    public function convertToAppointment(Request $request, EmergencyCase $emergency)
    {
        $appointment = Appointment::create([
            'patient_id'       => $emergency->patient_id,
            'staff_id'         => $emergency->staff_id,
            'department_id'    => $emergency->department_id,
            'appointment_date' => now()->toDateString(),
            'status'           => 'confirmed',
            'notes'            => 'Converted from Emergency Case ' . $emergency->case_number,
        ]);

        $emergency->update(['status' => 'discharged', 'appointment_id' => $appointment->id, 'discharge_at' => now()]);

        return redirect()->route('appointments.index')->with('success', 'Patient converted to OPD appointment successfully.');
    }
}
