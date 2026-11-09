<?php

namespace App\Http\Controllers;

use App\Models\Admission;
use App\Models\MedicationAdministration;
use App\Models\MedicationSchedule;
use App\Models\Medicine;
use App\Models\Patient;
use App\Models\Prescription;
use App\Models\Ward;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class NursingMarController extends Controller
{
    /**
     * Display today's Medication Administration Record (MAR) overview.
     */
    public function index(Request $request)
    {
        $date = $request->get('date', today()->toDateString());
        $wardId = $request->get('ward_id');
        $search = $request->get('search');

        // Fetch active admissions
        $admissionsQuery = Admission::with(['patient', 'ward', 'bed', 'staff.user'])
            ->whereIn('status', ['admitted', 'under_treatment', 'critical', 'stable']);

        if ($wardId) {
            $admissionsQuery->where('ward_id', $wardId);
        }

        if ($search) {
            $admissionsQuery->where(function ($q) use ($search) {
                $q->where('admission_number', 'like', "%{$search}%")
                  ->orWhereHas('patient', function ($pq) use ($search) {
                      $pq->where('first_name', 'like', "%{$search}%")
                         ->orWhere('last_name', 'like', "%{$search}%")
                         ->orWhere('id', $search);
                  });
            });
        }

        $admissions = $admissionsQuery->orderBy('ward_id')->get();
        $patientIds = $admissions->pluck('patient_id')->unique();

        // Fetch active schedules for these patients on selected date
        $schedules = MedicationSchedule::with(['medicine', 'administrations' => function ($q) use ($date) {
            $q->whereDate('scheduled_at', $date);
        }])
        ->whereIn('patient_id', $patientIds)
        ->where('status', 'active')
        ->where('start_date', '<=', $date)
        ->where(function ($q) use ($date) {
            $q->whereNull('end_date')->orWhere('end_date', '>=', $date);
        })
        ->get()
        ->groupBy('patient_id');

        // Calculate summary counters for the target date
        $allTargetAdmins = MedicationAdministration::whereDate('scheduled_at', $date)
            ->whereIn('patient_id', $patientIds)
            ->get();

        $totalGiven = $allTargetAdmins->where('status', 'given')->count();
        $totalNotGiven = $allTargetAdmins->where('status', 'not_given')->count();
        $totalRefused = $allTargetAdmins->where('status', 'refused')->count();
        $totalHeld = $allTargetAdmins->where('status', 'held')->count();

        // Calculate total expected dose slots today
        $totalSlotsToday = 0;
        foreach ($schedules as $pSchedules) {
            foreach ($pSchedules as $sch) {
                $times = is_array($sch->scheduled_times) ? $sch->scheduled_times : (json_decode($sch->scheduled_times, true) ?: []);
                $totalSlotsToday += count($times);
            }
        }
        $totalPending = max(0, $totalSlotsToday - $allTargetAdmins->count());

        $wards = Ward::where('status', 1)->orderBy('name')->get();

        return view('nursing.mar.index', compact(
            'admissions',
            'schedules',
            'date',
            'wardId',
            'search',
            'wards',
            'totalGiven',
            'totalNotGiven',
            'totalRefused',
            'totalHeld',
            'totalSlotsToday',
            'totalPending'
        ));
    }

    /**
     * Display a specific patient's bedside Medication Administration Record.
     */
    public function patientMar(Request $request, Patient $patient)
    {
        $date = $request->get('date', today()->toDateString());

        $admission = Admission::with(['ward', 'bed', 'staff.user'])
            ->where('patient_id', $patient->id)
            ->whereIn('status', ['admitted', 'under_treatment', 'critical', 'stable'])
            ->latest()
            ->first();

        // Active schedules for this patient on selected date
        $schedules = MedicationSchedule::with(['medicine', 'prescription.staff.user', 'creator'])
            ->where('patient_id', $patient->id)
            ->where(function ($q) use ($date) {
                $q->where(function ($sub) use ($date) {
                    $sub->where('status', 'active')
                        ->where('start_date', '<=', $date)
                        ->where(function ($sq) use ($date) {
                            $sq->whereNull('end_date')->orWhere('end_date', '>=', $date);
                        });
                })->orWhere(function ($sub) use ($date) {
                    // Include discontinued schedules if discontinued on or after the target date
                    $sub->where('status', 'discontinued')
                        ->where('start_date', '<=', $date)
                        ->where('end_date', '>=', $date);
                });
            })
            ->orderBy('id', 'desc')
            ->get();

        // Pre-fetch all administrations recorded for this patient on this date
        $administrations = MedicationAdministration::with('administrator')
            ->where('patient_id', $patient->id)
            ->whereDate('scheduled_at', $date)
            ->get()
            ->keyBy(function ($item) {
                return $item->medication_schedule_id . '_' . Carbon::parse($item->scheduled_at)->format('H:i');
            });

        // Fetch recent prescriptions to allow easy scheduling
        $prescriptions = Prescription::with('staff.user')
            ->where('patient_id', $patient->id)
            ->orderBy('prescribed_date', 'desc')
            ->limit(5)
            ->get();

        return view('nursing.mar.patient_mar', compact(
            'patient',
            'admission',
            'schedules',
            'administrations',
            'prescriptions',
            'date'
        ));
    }

    /**
     * Show form to transcribe an original prescription into structured medication schedules.
     */
    public function createSchedule(Request $request, Prescription $prescription)
    {
        $prescription->load(['patient', 'staff.user', 'admission.ward', 'admission.bed']);
        $medicines = Medicine::where('status', 1)->orderBy('name')->get();

        // Check if there are already active schedules for this prescription
        $existingSchedules = MedicationSchedule::where('prescription_id', $prescription->id)->get();

        return view('nursing.mar.create_schedule', compact(
            'prescription',
            'medicines',
            'existingSchedules'
        ));
    }

    /**
     * Store a newly transcribed medication schedule.
     */
    public function storeSchedule(Request $request)
    {
        $validated = $request->validate([
            'prescription_id'   => 'required|exists:prescriptions,id',
            'patient_id'        => 'required|exists:patients,id',
            'admission_id'      => 'nullable|exists:admissions,id',
            'medicine_id'       => 'nullable|exists:medicines,id',
            'medicine_name'     => 'required_without:medicine_id|nullable|string|max:255',
            'dose'              => 'required|string|max:100',
            'route'             => 'required|string|max:100',
            'frequency'         => 'required|string|max:100',
            'scheduled_times'   => 'required|array|min:1',
            'scheduled_times.*' => 'required|string|regex:/^\d{2}:\d{2}$/',
            'start_date'        => 'required|date',
            'end_date'          => 'nullable|date|after_or_equal:start_date',
            'instructions'      => 'nullable|string',
        ]);

        // Resolve medicine name
        $medicineName = $validated['medicine_name'] ?? null;
        if (!empty($validated['medicine_id'])) {
            $med = Medicine::find($validated['medicine_id']);
            if ($med) {
                $medicineName = $med->name;
            }
        }

        // Sort scheduled times chronologically
        $times = array_values(array_unique($validated['scheduled_times']));
        sort($times);

        $schedule = MedicationSchedule::create([
            'prescription_id' => $validated['prescription_id'],
            'patient_id'      => $validated['patient_id'],
            'admission_id'    => $validated['admission_id'] ?: null,
            'medicine_id'     => $validated['medicine_id'] ?: null,
            'medicine_name'   => $medicineName,
            'dose'            => $validated['dose'],
            'route'           => $validated['route'],
            'frequency'       => $validated['frequency'],
            'scheduled_times' => $times,
            'start_date'      => $validated['start_date'],
            'end_date'        => $validated['end_date'] ?: null,
            'instructions'    => $validated['instructions'] ?? null,
            'status'          => 'active',
            'created_by'      => auth()->id(),
        ]);

        if ($request->ajax()) {
            return response()->json([
                'success'  => true,
                'message'  => 'Medication schedule created successfully.',
                'schedule' => $schedule,
            ]);
        }

        return redirect()->route('nursing_mar.patient', $validated['patient_id'])
            ->with('success', "Medication schedule for '{$medicineName}' created successfully.");
    }

    /**
     * Discontinue an active medication schedule.
     */
    public function discontinueSchedule(Request $request, MedicationSchedule $schedule)
    {
        $schedule->update([
            'status'   => 'discontinued',
            'end_date' => today()->toDateString(),
        ]);

        if ($request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => "Medication schedule for '{$schedule->medicine_name}' discontinued.",
            ]);
        }

        return redirect()->back()->with('success', "Schedule for '{$schedule->medicine_name}' discontinued.");
    }

    /**
     * Record a medication administration event (Given, Not Given, Refused, Held).
     */
    public function administer(Request $request)
    {
        $validated = $request->validate([
            'medication_schedule_id' => 'required|exists:medication_schedules,id',
            'scheduled_at'           => 'required|date',
            'status'                 => 'required|in:given,not_given,refused,held',
            'remarks'                => 'required_if:status,not_given,refused,held|nullable|string',
        ]);

        $schedule = MedicationSchedule::findOrFail($validated['medication_schedule_id']);
        $scheduledAt = Carbon::parse($validated['scheduled_at'])->format('Y-m-d H:i:s');
        $administeredAt = ($validated['status'] === 'given') ? now() : null;

        // Atomic updateOrCreate with unique constraint protection
        $administration = DB::transaction(function () use ($schedule, $scheduledAt, $administeredAt, $validated) {
            return MedicationAdministration::updateOrCreate(
                [
                    'medication_schedule_id' => $schedule->id,
                    'scheduled_at'           => $scheduledAt,
                ],
                [
                    'patient_id'      => $schedule->patient_id,
                    'admission_id'    => $schedule->admission_id,
                    'status'          => $validated['status'],
                    'administered_at' => $administeredAt,
                    'administered_by' => auth()->id(), // Server-side authentication authority
                    'remarks'         => $validated['remarks'] ?? null,
                ]
            );
        });

        if ($request->ajax()) {
            return response()->json([
                'success'        => true,
                'message'        => "Medication administration recorded as '" . ucfirst(str_replace('_', ' ', $validated['status'])) . "'.",
                'administration' => $administration->load('administrator'),
            ]);
        }

        return redirect()->back()->with('success', 'Medication administration recorded successfully.');
    }

    /**
     * View complete historical administration records for a patient.
     */
    public function history(Request $request, Patient $patient)
    {
        $startDate = $request->get('start_date');
        $endDate = $request->get('end_date');
        $status = $request->get('status');

        $query = MedicationAdministration::with([
            'schedule.prescription.staff.user',
            'administrator',
            'admission.ward',
            'admission.bed'
        ])
        ->where('patient_id', $patient->id);

        if ($startDate) {
            $query->whereDate('scheduled_at', '>=', $startDate);
        }
        if ($endDate) {
            $query->whereDate('scheduled_at', '<=', $endDate);
        }
        if ($status) {
            $query->where('status', $status);
        }

        $records = $query->orderBy('scheduled_at', 'desc')->paginate(30);

        return view('nursing.mar.history', compact('patient', 'records', 'startDate', 'endDate', 'status'));
    }

    /**
     * Generate a printable clinical Medication Administration Record (MAR).
     */
    public function printMar(Request $request, Patient $patient)
    {
        $date = $request->get('date', today()->toDateString());

        $admission = Admission::with(['ward', 'bed', 'staff.user'])
            ->where('patient_id', $patient->id)
            ->whereIn('status', ['admitted', 'under_treatment', 'critical', 'stable'])
            ->latest()
            ->first();

        $schedules = MedicationSchedule::with(['medicine', 'prescription.staff.user', 'creator'])
            ->where('patient_id', $patient->id)
            ->where('start_date', '<=', $date)
            ->where(function ($q) use ($date) {
                $q->whereNull('end_date')->orWhere('end_date', '>=', $date);
            })
            ->get();

        $administrations = MedicationAdministration::with('administrator')
            ->where('patient_id', $patient->id)
            ->whereDate('scheduled_at', $date)
            ->get()
            ->keyBy(function ($item) {
                return $item->medication_schedule_id . '_' . Carbon::parse($item->scheduled_at)->format('H:i');
            });

        return view('nursing.mar.print', compact(
            'patient',
            'admission',
            'schedules',
            'administrations',
            'date'
        ));
    }
}
