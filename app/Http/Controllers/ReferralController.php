<?php

namespace App\Http\Controllers;

use App\Models\Referral;
use App\Models\Patient;
use App\Models\Staff;
use App\Models\Department;
use App\Models\Appointment;
use App\Models\Admission;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ReferralController extends Controller
{
    public function index()
    {
        $referrals = Referral::with(['patient', 'referringStaff', 'receivingStaff', 'referringDepartment', 'receivingDepartment'])
            ->orderBy('created_at', 'desc')
            ->get();
        return view('referrals.index', compact('referrals'));
    }

    public function create()
    {
        $patients    = Patient::orderBy('first_name')->get();
        // Referring Doctor: Doctor role only (#36)
        $doctors     = Staff::with('user')
            ->where(function($q) {
                $q->where('designation', 'Doctor')
                  ->orWhere('designation', 'Consultant')
                  ->orWhere('designation', 'Specialist')
                  ->orWhereHas('user', fn($uq) => $uq->where('role', 'doctor'));
            })
            ->orderBy('first_name')
            ->get();
        $departments = Department::orderBy('name')->get();
        $admissions  = Admission::with('patient')->whereIn('status', ['admitted', 'under_treatment'])->get();
        return view('referrals.create', compact('patients', 'doctors', 'departments', 'admissions'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'patient_id'    => 'required|exists:patients,id',
            'referral_type' => 'required|in:internal,external',
            'sub_type'      => 'required|in:doctor_to_doctor,dept_to_dept,hospital_to_hospital,hospital_to_specialist,external_doctor',
            'referral_date' => 'required|date',
            'reason'        => 'required|string',
        ]);

        $data = [
            'referral_number'        => Referral::generateReferralNumber(),
            'patient_id'             => $request->patient_id,
            'referral_type'          => $request->referral_type,
            'sub_type'               => $request->sub_type,
            'referring_staff_id'     => $request->referring_staff_id ?: null,
            'receiving_staff_id'     => $request->receiving_staff_id ?: null,
            'referring_department_id'=> $request->referring_department_id ?: null,
            'receiving_department_id'=> $request->receiving_department_id ?: null,
            'receiving_hospital'     => $request->receiving_hospital,
            'receiving_specialist'   => $request->receiving_specialist,
            'appointment_id'         => $request->appointment_id ?: null,
            'admission_id'           => $request->admission_id ?: null,
            'emergency_case_id'      => $request->emergency_case_id ?: null,
            'referral_date'          => $request->referral_date,
            'reason'                 => $request->reason,
            'notes'                  => $request->notes,
            'status'                 => 'pending',
            'created_by_user_id'     => auth()->id(),
        ];

        if ($request->hasFile('attachment')) {
            $data['attachment'] = $request->file('attachment')->store('referrals', 'public');
        }

        Referral::create($data);
        return redirect()->route('referrals.index')->with('success', 'Referral created successfully.');
    }

    public function show(Referral $referral)
    {
        $referral->load(['patient', 'referringStaff', 'receivingStaff', 'referringDepartment', 'receivingDepartment', 'admission', 'appointment', 'emergencyCase']);
        return view('referrals.show', compact('referral'));
    }

    public function edit(Referral $referral)
    {
        $patients    = Patient::orderBy('first_name')->get();
        // Referring Doctor: Doctor role only (#36)
        $doctors     = Staff::with('user')
            ->where(function($q) {
                $q->where('designation', 'Doctor')
                  ->orWhere('designation', 'Consultant')
                  ->orWhere('designation', 'Specialist')
                  ->orWhereHas('user', fn($uq) => $uq->where('role', 'doctor'));
            })
            ->orderBy('first_name')
            ->get();
        $departments = Department::orderBy('name')->get();
        $admissions  = Admission::with('patient')->whereIn('status', ['admitted', 'under_treatment'])->get();
        return view('referrals.edit', compact('referral', 'patients', 'doctors', 'departments', 'admissions'));
    }

    public function update(Request $request, Referral $referral)
    {
        $request->validate([
            'referral_type' => 'required|in:internal,external',
            'sub_type'      => 'required',
            'referral_date' => 'required|date',
            'reason'        => 'required|string',
            'status'        => 'required|in:pending,accepted,completed,cancelled',
        ]);

        $data = $request->only([
            'referral_type', 'sub_type', 'referring_staff_id', 'receiving_staff_id',
            'referring_department_id', 'receiving_department_id',
            'receiving_hospital', 'receiving_specialist',
            'referral_date', 'reason', 'notes', 'status',
        ]);

        if ($request->hasFile('attachment')) {
            if ($referral->attachment) Storage::disk('public')->delete($referral->attachment);
            $data['attachment'] = $request->file('attachment')->store('referrals', 'public');
        }

        $referral->update($data);
        return redirect()->route('referrals.show', $referral)->with('success', 'Referral updated successfully.');
    }

    public function destroy(Referral $referral)
    {
        // Issue #40 — REFERRAL DELETION RULES:
        // Rule 2: Once accepted (or completed), delete is completely disabled for everyone (including Admin/SuperAdmin).
        if ($referral->status === 'accepted' || $referral->status === 'completed') {
            return back()->with('error', 'Cannot delete an accepted referral. Referral records must be permanently preserved.');
        }

        // Rule 1: Before acceptance (pending/cancelled), ONLY the user who created/sent the referral can delete it.
        $user = auth()->user();
        $isCreator = false;

        if ($referral->created_by_user_id) {
            $isCreator = ($user && $user->id === (int)$referral->created_by_user_id);
        } else {
            // Fallback for legacy records: check referring staff's user_id
            $isCreator = ($user && $user->staff && (int)$referral->referring_staff_id === (int)$user->staff->id);
        }

        if (!$isCreator) {
            return back()->with('error', 'Unauthorized: Only the user who created this referral is allowed to delete it before acceptance.');
        }

        if ($referral->attachment) {
            Storage::disk('public')->delete($referral->attachment);
        }
        $referral->delete();
        return redirect()->route('referrals.index')->with('success', 'Referral deleted.');
    }

    public function accept(Referral $referral)
    {
        $user = auth()->user();
        $isAdmin = ($user && ($user->isAdmin() || $user->isRootAdmin()));
        $isAssignedDoctor = ($user && $user->staff && $referral->receiving_staff_id === $user->staff->id);

        // ONLY the Doctor to whom referral was assigned can accept it (#37)
        if (!$isAdmin && !$isAssignedDoctor) {
            return back()->with('error', 'Unauthorized: Only the assigned receiving doctor can accept this referral.');
        }

        // Issue #39: Transfer existing appointment to receiving doctor
        if ($referral->appointment_id && $referral->receiving_staff_id) {
            $appointment = Appointment::find($referral->appointment_id);
            if ($appointment) {
                $appointmentUpdate = ['staff_id' => $referral->receiving_staff_id];
                if ($referral->receiving_department_id) {
                    $appointmentUpdate['department_id'] = $referral->receiving_department_id;
                }
                $appointment->update($appointmentUpdate);
            }
        }

        $referral->update(['status' => 'accepted']);
        return back()->with('success', 'Referral accepted.');
    }

    public function complete(Referral $referral)
    {
        $referral->update(['status' => 'completed']);
        return back()->with('success', 'Referral marked as completed.');
    }

    public function cancel(Referral $referral)
    {
        $referral->update(['status' => 'cancelled']);
        return back()->with('success', 'Referral cancelled.');
    }
}
