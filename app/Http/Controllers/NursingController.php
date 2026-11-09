<?php

namespace App\Http\Controllers;

use App\Models\VitalSign;
use App\Models\NursingNote;
use App\Models\Patient;
use App\Models\Admission;
use Illuminate\Http\Request;
use Carbon\Carbon;

class NursingController extends Controller
{
    public function dashboard()
    {
        $admissions = Admission::with(['patient', 'ward', 'bed', 'staff'])
            ->whereIn('status', ['admitted', 'under_treatment', 'critical', 'stable'])
            ->orderBy('admission_date', 'desc')
            ->get();

        $recentVitals = VitalSign::with(['patient', 'recorder'])
            ->orderBy('recorded_at', 'desc')
            ->limit(10)
            ->get();

        $totalAdmitted  = $admissions->count();
        $criticalCount  = $admissions->where('status', 'critical')->count();
        $vitalsToday    = VitalSign::whereDate('recorded_at', today())->count();
        $notesToday     = NursingNote::whereDate('noted_at', today())->count();

        return view('nursing.dashboard', compact(
            'admissions', 'recentVitals',
            'totalAdmitted', 'criticalCount', 'vitalsToday', 'notesToday'
        ));
    }

    public function patientVitals(Patient $patient)
    {
        $vitals    = VitalSign::with(['recorder', 'admission'])
            ->where('patient_id', $patient->id)
            ->orderBy('recorded_at', 'desc')
            ->get();
        $admission = Admission::where('patient_id', $patient->id)
            ->whereIn('status', ['admitted', 'under_treatment', 'critical', 'stable'])
            ->latest()
            ->first();
        return view('nursing.vitals', compact('patient', 'vitals', 'admission'));
    }

    public function storeVitals(Request $request)
    {
        $request->validate([
            'patient_id'  => 'required|exists:patients,id',
            'recorded_at' => 'required|date',
        ]);

        VitalSign::create([
            'patient_id'        => $request->patient_id,
            'admission_id'      => $request->admission_id ?: null,
            'emergency_case_id' => $request->emergency_case_id ?: null,
            'recorded_by'       => auth()->id(),
            'temperature'       => $request->temperature ?: null,
            'blood_pressure'    => $request->blood_pressure ?: null,
            'pulse'             => $request->pulse ?: null,
            'respiration'       => $request->respiration ?: null,
            'oxygen_saturation' => $request->oxygen_saturation ?: null,
            'weight'            => $request->weight ?: null,
            'height'            => $request->height ?: null,
            'notes'             => $request->notes,
            'recorded_at'       => $request->recorded_at,
        ]);

        if ($request->ajax()) {
            return response()->json(['success' => true, 'message' => 'Vital signs recorded successfully.']);
        }

        return redirect()->route('nursing.vitals', $request->patient_id)->with('success', 'Vital signs recorded successfully.');
    }

    public function patientNotes(Patient $patient)
    {
        $notes     = NursingNote::with(['nurse', 'admission'])
            ->where('patient_id', $patient->id)
            ->orderBy('noted_at', 'desc')
            ->get();
        $admission = Admission::where('patient_id', $patient->id)
            ->whereIn('status', ['admitted', 'under_treatment', 'critical', 'stable'])
            ->latest()
            ->first();
        return view('nursing.notes', compact('patient', 'notes', 'admission'));
    }

    public function storeNote(Request $request)
    {
        $request->validate([
            'patient_id' => 'required|exists:patients,id',
            'note'       => 'required|string',
            'note_type'  => 'required|in:nursing_note,bedside_note,shift_report,intake_output,medication_administration,general',
            'shift'      => 'required|in:morning,afternoon,night',
            'noted_at'   => 'required|date',
        ]);

        NursingNote::create([
            'patient_id'           => $request->patient_id,
            'admission_id'         => $request->admission_id ?: null,
            'nurse_id'             => auth()->id(),
            'note_type'            => $request->note_type,
            'shift'                => $request->shift,
            'note'                 => $request->note,
            'intake_output_details'=> $request->intake_output_details,
            'noted_at'             => $request->noted_at,
        ]);

        if ($request->ajax()) {
            return response()->json(['success' => true, 'message' => 'Note recorded successfully.']);
        }

        return redirect()->route('nursing.notes', $request->patient_id)->with('success', 'Note recorded successfully.');
    }

    public function shiftReport()
    {
        $shift = request('shift', 'morning');
        $date  = request('date', today()->toDateString());

        $notes = NursingNote::with(['patient', 'nurse'])
            ->where('shift', $shift)
            ->whereDate('noted_at', $date)
            ->where('note_type', 'shift_report')
            ->orderBy('noted_at')
            ->get();

        $vitals = VitalSign::with(['patient', 'recorder'])
            ->whereDate('recorded_at', $date)
            ->orderBy('recorded_at')
            ->get();

        return view('nursing.shift_report', compact('notes', 'vitals', 'shift', 'date'));
    }
}
