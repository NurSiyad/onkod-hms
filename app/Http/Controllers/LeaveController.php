<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\Staff;

class LeaveController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->get('status', 'all');
        $query  = LeaveRequest::with(['staff.department', 'leaveType', 'approver'])->latest();

        if ($status !== 'all') {
            $query->where('status', $status);
        }

        $leaves = $query->get();

        $stats = [
            'pending'  => LeaveRequest::where('status', 'pending')->count(),
            'approved' => LeaveRequest::where('status', 'approved')->count(),
            'rejected' => LeaveRequest::where('status', 'rejected')->count(),
        ];

        return view('hrm.leaves.index', compact('leaves', 'stats', 'status'));
    }

    public function create()
    {
        $staffList  = Staff::where('status', 1)->orderBy('first_name')->get();
        $leaveTypes = LeaveType::active()->orderBy('name')->get();
        return view('hrm.leaves.create', compact('staffList', 'leaveTypes'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'staff_id'      => 'required|exists:staff,id',
            'leave_type_id' => 'required|exists:leave_types,id',
            'start_date'    => 'required|date',
            'end_date'      => 'required|date|after_or_equal:start_date',
            'reason'        => 'required|string|min:10',
        ]);

        $start  = \Carbon\Carbon::parse($request->start_date);
        $end    = \Carbon\Carbon::parse($request->end_date);
        $days   = $start->diffInWeekdays($end) + 1;

        LeaveRequest::create([
            'staff_id'      => $request->staff_id,
            'leave_type_id' => $request->leave_type_id,
            'start_date'    => $request->start_date,
            'end_date'      => $request->end_date,
            'days_requested'=> $days,
            'reason'        => $request->reason,
            'status'        => 'pending',
        ]);

        return redirect()->route('leaves.index')->with('success', 'Leave request submitted.');
    }

    public function show(LeaveRequest $leave)
    {
        $leave->load(['staff.department', 'leaveType', 'approver']);
        return view('hrm.leaves.show', compact('leave'));
    }

    public function edit(LeaveRequest $leave)
    {
        if ($leave->status !== 'pending') {
            return redirect()->route('leaves.index')->with('error', 'Approved or processed leave requests cannot be edited.');
        }

        $staffList  = Staff::where('status', 1)->orderBy('first_name')->get();
        $leaveTypes = LeaveType::active()->orderBy('name')->get();
        return view('hrm.leaves.edit', compact('leave', 'staffList', 'leaveTypes'));
    }

    public function update(Request $request, LeaveRequest $leave)
    {
        if ($leave->status !== 'pending') {
            return redirect()->route('leaves.index')->with('error', 'Approved or processed leave requests cannot be edited.');
        }

        $request->validate([
            'staff_id'      => 'required|exists:staff,id',
            'leave_type_id' => 'required|exists:leave_types,id',
            'start_date'    => 'required|date',
            'end_date'      => 'required|date|after_or_equal:start_date',
            'reason'        => 'required|string|min:10',
        ]);

        $start = \Carbon\Carbon::parse($request->start_date);
        $end   = \Carbon\Carbon::parse($request->end_date);
        $days  = $start->diffInWeekdays($end) + 1;

        $leave->update([
            'staff_id'       => $request->staff_id,
            'leave_type_id'  => $request->leave_type_id,
            'start_date'     => $request->start_date,
            'end_date'       => $request->end_date,
            'days_requested' => $days,
            'reason'         => $request->reason,
        ]);

        return redirect()->route('leaves.index')->with('success', 'Leave request updated successfully.');
    }

    public function approve(Request $request, LeaveRequest $leave)
    {
        if (!auth()->user()->isRootAdmin() && !auth()->user()->hasPermission('leaves.approve') && !auth()->user()->hasPermission('hrm.approve') && !auth()->user()->hasPermission('hrm.manage')) {
            abort(403, 'Unauthorized action. You do not have permission to approve leave requests.');
        }

        if ($leave->status !== 'pending') {
            return back()->with('error', 'This leave request has already been processed.');
        }
        $leave->update([
            'status'      => 'approved',
            'approved_by' => auth()->id(),
            'approved_at' => now(),
        ]);
        return redirect()->route('leaves.index')->with('success', 'Leave approved.');
    }

    public function reject(Request $request, LeaveRequest $leave)
    {
        if (!auth()->user()->isRootAdmin() && !auth()->user()->hasPermission('leaves.approve') && !auth()->user()->hasPermission('hrm.approve') && !auth()->user()->hasPermission('hrm.manage')) {
            abort(403, 'Unauthorized action. You do not have permission to reject leave requests.');
        }

        $request->validate(['rejection_reason' => 'required|string|min:5']);
        $leave->update([
            'status'           => 'rejected',
            'approved_by'      => auth()->id(),
            'approved_at'      => now(),
            'rejection_reason' => $request->rejection_reason,
        ]);
        return redirect()->route('leaves.index')->with('success', 'Leave rejected.');
    }

    public function destroy(LeaveRequest $leave)
    {
        if ($leave->status === 'approved') {
            return back()->with('error', 'Cannot delete an approved leave request.');
        }
        $leave->delete();
        return redirect()->route('leaves.index')->with('success', 'Leave request deleted.');
    }
}
