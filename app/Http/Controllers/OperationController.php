<?php

namespace App\Http\Controllers;

use App\Models\Operation;
use App\Models\Patient;
use App\Models\Staff;
use App\Models\Department;
use App\Models\Admission;
use Illuminate\Http\Request;

class OperationController extends Controller
{
    public function index()
    {
        $operations = Operation::with(['patient', 'surgeon', 'admission', 'department'])
            ->orderBy('operation_date', 'desc')
            ->get();
        return view('operations.index', compact('operations'));
    }

    public function create()
    {
        $patients    = Patient::orderBy('first_name')->get();
        // Primary Surgeon: Doctor role only (#31)
        $doctors     = Staff::with('user')
            ->where(function($q) {
                $q->where('designation', 'Doctor')
                  ->orWhere('designation', 'Consultant')
                  ->orWhere('designation', 'Specialist')
                  ->orWhere('designation', 'Surgeon')
                  ->orWhereHas('user', fn($uq) => $uq->where('role', 'doctor'));
            })
            ->orderBy('first_name')
            ->get();
        // Assistant Surgeon: Doctors and Nursing staff only (#32)
        $assistants  = Staff::with('user')
            ->where(function($q) {
                $q->whereIn('designation', ['Doctor', 'Consultant', 'Specialist', 'Surgeon', 'Nurse', 'Staff Nurse', 'Head Nurse'])
                  ->orWhereHas('user', fn($uq) => $uq->whereIn('role', ['doctor', 'nurse']));
            })
            ->orderBy('first_name')
            ->get();
        $departments = Department::orderBy('name')->get();
        $admissions  = Admission::with('patient')
            ->whereIn('status', ['admitted', 'under_treatment', 'critical', 'stable'])
            ->get();
        return view('operations.create', compact('patients', 'doctors', 'assistants', 'departments', 'admissions'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'patient_id'     => 'required|exists:patients,id',
            'surgeon_id'     => 'required|exists:staff,id',
            'operation_date' => 'required|date',
            'operation_type' => 'required|string|max:255',
        ]);

        Operation::create([
            'operation_number'      => Operation::generateOperationNumber(),
            'patient_id'            => $request->patient_id,
            'surgeon_id'            => $request->surgeon_id,
            'assistant_surgeon_id'  => $request->assistant_surgeon_id ?: null,
            'anesthetist_id'        => $request->anesthetist_id ?: null,
            'nurse_team'            => $request->nurse_team ? (is_array($request->nurse_team) ? $request->nurse_team : [$request->nurse_team]) : null,
            'admission_id'          => $request->admission_id ?: null,
            'department_id'         => $request->department_id ?: null,
            'operation_date'        => $request->operation_date,
            'operation_type'        => $request->operation_type,
            'pre_op_notes'          => $request->pre_op_notes,
            'notes'                 => $request->notes,
            'status'                => 'scheduled',
        ]);

        return redirect()->route('operations.index')->with('success', 'Operation scheduled successfully.');
    }

    public function show(Operation $operation)
    {
        $operation->load(['patient', 'surgeon', 'assistantSurgeon', 'anesthetist', 'admission', 'department']);
        return view('operations.show', compact('operation'));
    }

    public function edit(Operation $operation)
    {
        $patients    = Patient::orderBy('first_name')->get();
        // Primary Surgeon: Doctor role only (#31)
        $doctors     = Staff::with('user')
            ->where(function($q) {
                $q->where('designation', 'Doctor')
                  ->orWhere('designation', 'Consultant')
                  ->orWhere('designation', 'Specialist')
                  ->orWhere('designation', 'Surgeon')
                  ->orWhereHas('user', fn($uq) => $uq->where('role', 'doctor'));
            })
            ->orderBy('first_name')
            ->get();
        // Assistant Surgeon: Doctors and Nursing staff only (#32)
        $assistants  = Staff::with('user')
            ->where(function($q) {
                $q->whereIn('designation', ['Doctor', 'Consultant', 'Specialist', 'Surgeon', 'Nurse', 'Staff Nurse', 'Head Nurse'])
                  ->orWhereHas('user', fn($uq) => $uq->whereIn('role', ['doctor', 'nurse']));
            })
            ->orderBy('first_name')
            ->get();
        $departments = Department::orderBy('name')->get();
        $admissions  = Admission::with('patient')
            ->whereIn('status', ['admitted', 'under_treatment', 'critical', 'stable'])
            ->get();
        return view('operations.edit', compact('operation', 'patients', 'doctors', 'assistants', 'departments', 'admissions'));
    }

    public function update(Request $request, Operation $operation)
    {
        $request->validate([
            'patient_id'     => 'required|exists:patients,id',
            'surgeon_id'     => 'required|exists:staff,id',
            'operation_date' => 'required|date',
            'operation_type' => 'required|string|max:255',
            'status'         => 'required|in:scheduled,in_progress,completed,cancelled',
        ]);

        // Enforce action-level permissions for completing or cancelling an operation
        if ($request->status === 'completed' && !auth()->user()->isRootAdmin() && !auth()->user()->hasPermission('operations.complete')) {
            abort(403, 'Unauthorized action. You do not have permission to complete operations.');
        }
        if ($request->status === 'cancelled' && !auth()->user()->isRootAdmin() && !auth()->user()->hasPermission('operations.cancel')) {
            abort(403, 'Unauthorized action. You do not have permission to cancel operations.');
        }

        $data = $request->only([
            'patient_id', 'surgeon_id', 'assistant_surgeon_id', 'anesthetist_id',
            'admission_id', 'department_id', 'operation_date', 'operation_type',
            'pre_op_notes', 'post_op_notes', 'notes', 'status',
        ]);

        if ($request->has('nurse_team')) {
            $data['nurse_team'] = is_array($request->nurse_team) ? $request->nurse_team : [$request->nurse_team];
        }

        if ($request->status === 'completed' && !$operation->completed_at) {
            $data['completed_at'] = now();
        }

        $operation->update($data);
        return redirect()->route('operations.show', $operation)->with('success', 'Operation updated successfully.');
    }

    public function destroy(Operation $operation)
    {
        // Completed operations must NOT be deleted (#33)
        if ($operation->status === 'completed') {
            return redirect()->route('operations.index')->with('error', 'Completed operations cannot be deleted.');
        }

        $operation->delete();
        return redirect()->route('operations.index')->with('success', 'Operation deleted.');
    }
}
