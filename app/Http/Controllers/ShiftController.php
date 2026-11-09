<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\Shift;
use App\Models\Staff;
use App\Services\IdReuseService;

class ShiftController extends Controller
{
    public function index()
    {
        $shifts = Shift::withCount('staff')->latest()->get();
        return view('hrm.shifts.index', compact('shifts'));
    }

    public function create()
    {
        return view('hrm.shifts.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'name'            => 'required|string|max:100|unique:shifts,name',
            'start_time'      => 'required',
            'end_time'        => 'required',
            'days_applicable' => 'nullable|array',
            'description'     => 'nullable|string',
        ]);

        app(IdReuseService::class)->create(\App\Models\Shift::class, [
            'name'            => $request->name,
            'start_time'      => $request->start_time,
            'end_time'        => $request->end_time,
            'days_applicable' => $request->days_applicable ?? [],
            'description'     => $request->description,
            'status'          => true,
        ], 'Shift created');

        return redirect()->route('shifts.index')->with('success', 'Shift created successfully.');
    }

    public function edit(Shift $shift)
    {
        return view('hrm.shifts.edit', compact('shift'));
    }

    public function update(Request $request, Shift $shift)
    {
        $request->validate([
            'name'            => 'required|string|max:100|unique:shifts,name,' . $shift->id,
            'start_time'      => 'required',
            'end_time'        => 'required',
            'days_applicable' => 'nullable|array',
            'description'     => 'nullable|string',
        ]);

        $shift->update([
            'name'            => $request->name,
            'start_time'      => $request->start_time,
            'end_time'        => $request->end_time,
            'days_applicable' => $request->days_applicable ?? [],
            'description'     => $request->description,
            'status'          => $request->boolean('status'),
        ]);

        return redirect()->route('shifts.index')->with('success', 'Shift updated successfully.');
    }

    public function destroy(Shift $shift)
    {
        return DB::transaction(function () use ($shift) {
            $shift = Shift::where('id', $shift->id)->lockForUpdate()->first();
            if (!$shift) {
                return redirect()->route('shifts.index')->with('error', 'Shift not found.');
            }

            if ($shift->staff()->exists()) {
                return back()->with('error', 'Cannot delete shift — it is assigned to staff members. Please reassign them first.');
            }

            if (\Illuminate\Support\Facades\Schema::hasColumn('attendances', 'shift_id') &&
                \DB::table('attendances')->where('shift_id', $shift->id)->exists()) {
                return back()->with('error', 'Cannot delete shift because historical attendance records are associated with it.');
            }

            app(IdReuseService::class)->release($shift, 'Shift deleted');
            $shift->delete();
            return redirect()->route('shifts.index')->with('success', 'Shift deleted.');
        });
    }

    /**
     * Show the staff assignment page for a shift.
     */
    public function showAssign(Shift $shift)
    {
        $shift->load('staff.department');

        // Staff already assigned to this shift
        $assignedStaff = $shift->staff()->orderBy('first_name')->get();

        // Staff NOT assigned to this shift (and active)
        $availableStaff = Staff::where('status', 1)
            ->where(function ($q) use ($shift) {
                $q->whereNull('shift_id')
                  ->orWhere('shift_id', '!=', $shift->id);
            })
            ->with('department')
            ->orderBy('first_name')
            ->get();

        return view('hrm.shifts.assign', compact('shift', 'assignedStaff', 'availableStaff'));
    }

    /**
     * Assign selected staff members to this shift.
     */
    public function assignStaff(Request $request, Shift $shift)
    {
        $request->validate([
            'staff_ids'   => 'required|array|min:1',
            'staff_ids.*' => 'exists:staff,id',
        ]);

        // Update shift_id for each selected staff member
        Staff::whereIn('id', $request->staff_ids)->update(['shift_id' => $shift->id]);

        $count = count($request->staff_ids);
        return redirect()->route('shifts.assign', $shift)
            ->with('success', $count . ' staff member(s) assigned to shift "' . $shift->name . '" successfully.');
    }

    /**
     * Remove a staff member from this shift (set shift_id to null).
     */
    public function removeStaff(Shift $shift, Staff $staff)
    {
        if ($staff->shift_id !== $shift->id) {
            return back()->with('error', 'This staff member is not assigned to this shift.');
        }

        $staff->update(['shift_id' => null]);

        return redirect()->route('shifts.assign', $shift)
            ->with('success', $staff->first_name . ' ' . $staff->last_name . ' removed from shift "' . $shift->name . '".');
    }
}
