<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Admission;
use App\Models\AdmissionNote;
use App\Models\Patient;
use App\Models\Ward;
use App\Models\Bed;
use App\Models\Staff;
use App\Models\Department;
use App\Models\Bill;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class AdmissionController extends Controller
{
    public function index(Request $request)
    {
        $query = Admission::with(['patient', 'ward', 'bed', 'staff.user', 'department']);

        // Filters
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('ward_id')) {
            $query->where('ward_id', $request->ward_id);
        }
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('admission_number', 'like', "%{$search}%")
                  ->orWhereHas('patient', function ($pq) use ($search) {
                      $pq->where('first_name', 'like', "%{$search}%")
                         ->orWhere('last_name', 'like', "%{$search}%");
                  });
            });
        }

        $admissions = $query->latest()->get();
        $wards      = Ward::orderBy('name')->get();

        $stats = [
            'admitted'       => Admission::whereNotIn('status', ['discharged'])->count(),
            'critical'       => Admission::where('status', 'critical')->count(),
            'discharged_today' => Admission::whereDate('actual_discharge_date', Carbon::today())
                                           ->where('status', 'discharged')->count(),
            'occupied_beds'  => Bed::where('status', 'occupied')->count(),
            'total_beds'     => Bed::count(),
        ];

        return view('admissions.index', compact('admissions', 'wards', 'stats'));
    }

    public function create()
    {
        $patients = Patient::orderBy('first_name')->get();
        $doctorSlugs = \App\Models\Role::slugsForSystemRole('doctor');
        $doctors  = Staff::with(['user', 'department'])
                         ->where('status', 1)
                         ->where(function ($q) use ($doctorSlugs) {
                             $q->where('designation', 'Doctor')
                               ->orWhere('designation', 'Consultant')
                               ->orWhere('designation', 'Specialist')
                               ->orWhereHas('user', fn($uq) => $uq->whereIn('role', $doctorSlugs));
                         })
                         ->get();
        $wards    = Ward::where('status', 1)->orderBy('name')->get();

        return view('admissions.create', compact('patients', 'doctors', 'wards'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'patient_id'              => 'required|exists:patients,id',
            'staff_id'                => 'required|exists:staff,id',
            'ward_id'                 => 'required|exists:wards,id',
            'bed_id'                  => 'required|exists:beds,id',
            'admission_date'          => 'required|date',
            'estimated_discharge_date'=> 'nullable|date|after_or_equal:admission_date',
            'diagnosis'               => 'required|string|max:2000',
            'notes'                   => 'nullable|string',
        ]);

        // Ensure bed is still available
        $bed = Bed::findOrFail($request->bed_id);
        if ($bed->status !== 'available') {
            return back()->withErrors(['bed_id' => 'The selected bed is no longer available. Please choose another.'])->withInput();
        }

        // Check patient is not already admitted
        $alreadyAdmitted = Admission::where('patient_id', $request->patient_id)
                                    ->whereNotIn('status', ['discharged'])
                                    ->exists();
        if ($alreadyAdmitted) {
            return back()->withErrors(['patient_id' => 'This patient is already admitted. Please discharge them first.'])->withInput();
        }

        DB::transaction(function () use ($request, $bed) {
            $user = auth()->user();
            $staffId = ($user && $user->isDoctor() && $user->staff) ? $user->staff->id : $request->staff_id;

            // Get doctor's department
            $staff = Staff::with('department')->find($staffId);
            $departmentId = $request->department_id ?? $staff->department_id ?? null;

            $admission = Admission::create([
                'admission_number'         => Admission::generateAdmissionNumber(),
                'patient_id'              => $request->patient_id,
                'ward_id'                 => $request->ward_id,
                'bed_id'                  => $request->bed_id,
                'staff_id'               => $staffId,
                'department_id'           => $departmentId,
                'admission_date'          => $request->admission_date,
                'admitted_at'             => now(),
                'estimated_discharge_date'=> $request->estimated_discharge_date,
                'diagnosis'               => $request->diagnosis,
                'notes'                   => $request->notes,
                'status'                  => 'admitted',
            ]);

            // Set bed as occupied
            $bed->update(['status' => 'occupied']);

            // Sync ward available_beds
            $this->syncWardBedCount($request->ward_id);
        });

        return redirect()->route('admissions.index')->with('success', 'Patient admitted successfully.');
    }

    public function show(Admission $admission)
    {
        $admission->load([
            'patient',
            'ward',
            'bed',
            'staff.user',
            'department',
            'admissionNotes.staff.user',
            'bills.account',
            'prescriptions.staff',
            'labReports',
            'radiologyRequests',
        ]);

        return view('admissions.show', compact('admission'));
    }

    public function edit(Admission $admission)
    {
        if ($admission->status === 'discharged') {
            return redirect()->route('admissions.show', $admission)
                             ->with('error', 'Cannot edit a discharged admission.');
        }

        $doctorSlugs = \App\Models\Role::slugsForSystemRole('doctor');
        $doctors = Staff::with(['user', 'department'])
                        ->where('status', 1)
                        ->where(function ($q) use ($doctorSlugs) {
                            $q->where('designation', 'Doctor')
                              ->orWhere('designation', 'Consultant')
                              ->orWhere('designation', 'Specialist')
                              ->orWhereHas('user', fn($uq) => $uq->whereIn('role', $doctorSlugs));
                        })
                        ->get();
        $wards         = Ward::where('status', 1)->orderBy('name')->get();
        $availableBeds = Bed::where('ward_id', $admission->ward_id)
                            ->where(function ($q) use ($admission) {
                                $q->where('status', 'available')
                                  ->orWhere('id', $admission->bed_id);
                            })
                            ->get();

        return view('admissions.edit', compact('admission', 'doctors', 'wards', 'availableBeds'));
    }

    public function update(Request $request, Admission $admission)
    {
        if ($admission->status === 'discharged') {
            return redirect()->route('admissions.show', $admission)
                             ->with('error', 'Cannot edit a discharged admission.');
        }

        $request->validate([
            'staff_id'                => 'required|exists:staff,id',
            'ward_id'                 => 'required|exists:wards,id',
            'bed_id'                  => 'required|exists:beds,id',
            'status'                  => 'required|in:admitted,under_treatment,critical,stable',
            'admission_date'          => 'required|date',
            'estimated_discharge_date'=> 'nullable|date',
            'diagnosis'               => 'required|string|max:2000',
            'notes'                   => 'nullable|string',
        ]);

        // If bed or ward is being changed (a transfer), require the transfer permission
        $isBedTransfer = ($admission->bed_id != $request->bed_id) || ($admission->ward_id != $request->ward_id);
        if ($isBedTransfer && !auth()->user()->isRootAdmin() && !auth()->user()->hasPermission('admissions.transfer')) {
            abort(403, 'Unauthorized action. You do not have permission to transfer patients between beds/wards.');
        }

        DB::transaction(function () use ($request, $admission) {
            $oldBedId  = $admission->bed_id;
            $oldWardId = $admission->ward_id;
            $newBedId  = $request->bed_id;

            // If bed has changed, free old and occupy new
            if ($oldBedId != $newBedId) {
                // Validate new bed is available
                $newBed = Bed::findOrFail($newBedId);
                if ($newBed->status !== 'available') {
                    throw new \Exception('The selected bed is no longer available.');
                }
                // Release old bed
                Bed::where('id', $oldBedId)->update(['status' => 'available']);
                $this->syncWardBedCount($oldWardId);

                // Occupy new bed
                $newBed->update(['status' => 'occupied']);
                $this->syncWardBedCount($request->ward_id);
            }

            $staff = Staff::with('department')->find($request->staff_id);

            $admission->update([
                'staff_id'               => $request->staff_id,
                'department_id'           => $staff->department_id ?? $admission->department_id,
                'ward_id'                 => $request->ward_id,
                'bed_id'                  => $request->bed_id,
                'status'                  => $request->status,
                'admission_date'          => $request->admission_date,
                'estimated_discharge_date'=> $request->estimated_discharge_date,
                'diagnosis'               => $request->diagnosis,
                'notes'                   => $request->notes,
            ]);
        });

        return redirect()->route('admissions.show', $admission)->with('success', 'Admission updated successfully.');
    }

    public function discharge(Admission $admission)
    {
        if (!auth()->user()->isRootAdmin() && !auth()->user()->hasPermission('admissions.discharge')) {
            abort(403, 'Unauthorized action. You do not have permission to discharge admissions.');
        }

        if ($admission->status === 'discharged') {
            return redirect()->route('admissions.show', $admission)
                             ->with('error', 'Patient has already been discharged.');
        }

        $admission->load(['patient', 'ward', 'bed', 'staff']);
        $pendingBills = Bill::where('patient_id', $admission->patient_id)
                           ->where('payment_status', 'pending')
                           ->count();

        return view('admissions.discharge', compact('admission', 'pendingBills'));
    }

    public function processDischarge(Request $request, Admission $admission)
    {
        if (!auth()->user()->isRootAdmin() && !auth()->user()->hasPermission('admissions.discharge')) {
            abort(403, 'Unauthorized action. You do not have permission to discharge admissions.');
        }

        if ($admission->status === 'discharged') {
            return redirect()->route('admissions.show', $admission)
                             ->with('error', 'Patient has already been discharged.');
        }

        $request->validate([
            'actual_discharge_date' => 'required|date',
            'discharge_notes'       => 'required|string|min:5',
        ]);

        DB::transaction(function () use ($request, $admission) {
            $admission->update([
                'status'                => 'discharged',
                'actual_discharge_date' => $request->actual_discharge_date,
                'discharge_notes'       => $request->discharge_notes,
            ]);

            // Free the bed
            if ($admission->bed_id) {
                Bed::where('id', $admission->bed_id)->update(['status' => 'available']);
                $this->syncWardBedCount($admission->ward_id);
            }
        });

        return redirect()->route('admissions.show', $admission)
                         ->with('success', 'Patient discharged successfully. Bed is now available.');
    }

    public function addNote(Request $request, Admission $admission)
    {
        $request->validate([
            'note_type'        => 'required|in:progress,vitals,treatment,nursing',
            'notes'            => 'required|string',
            'blood_pressure'   => 'nullable|string|max:20',
            'pulse'            => 'nullable|string|max:20',
            'temperature'      => 'nullable|string|max:10',
            'oxygen_saturation'=> 'nullable|string|max:10',
            'weight'           => 'nullable|string|max:10',
        ]);

        $staff = Staff::where('user_id', auth()->id())->first();

        AdmissionNote::create([
            'admission_id'     => $admission->id,
            'staff_id'         => $staff ? $staff->id : null,
            'note_type'        => $request->note_type,
            'blood_pressure'   => $request->blood_pressure,
            'pulse'            => $request->pulse,
            'temperature'      => $request->temperature,
            'oxygen_saturation'=> $request->oxygen_saturation,
            'weight'           => $request->weight,
            'notes'            => $request->notes,
        ]);

        return back()->with('success', 'Progress note added successfully.');
    }

    public function destroy(Admission $admission)
    {
        if ($admission->status !== 'discharged') {
            // Release the bed if still occupied
            if ($admission->bed_id) {
                Bed::where('id', $admission->bed_id)->update(['status' => 'available']);
                $this->syncWardBedCount($admission->ward_id);
            }
        }

        $admission->delete();

        return redirect()->route('admissions.index')
                         ->with('success', 'Admission record deleted.');
    }

    private function syncWardBedCount(int $wardId): void
    {
        $ward = Ward::find($wardId);
        if ($ward) {
            $total     = Bed::where('ward_id', $wardId)->count();
            $available = Bed::where('ward_id', $wardId)->where('status', 'available')->count();
            $ward->update(['total_beds' => $total, 'available_beds' => $available]);
        }
    }
}
