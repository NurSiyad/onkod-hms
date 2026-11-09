<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\LeaveType;
use App\Services\IdReuseService;

class LeaveTypeController extends Controller
{
    public function index()
    {
        $leaveTypes = LeaveType::withCount('leaveRequests')->orderBy('name')->get();
        return view('hrm.leave_types.index', compact('leaveTypes'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name'          => 'required|string|max:100|unique:leave_types,name',
            'days_per_year' => 'required|integer|min:0|max:365',
            'paid'          => 'boolean',
            'carry_forward' => 'boolean',
            'description'   => 'nullable|string|max:500',
        ]);

        app(IdReuseService::class)->create(\App\Models\LeaveType::class, [
            'name'          => $request->name,
            'days_per_year' => $request->days_per_year,
            'paid'          => $request->boolean('paid'),
            'carry_forward' => $request->boolean('carry_forward'),
            'description'   => $request->description,
            'is_active'     => true,
        ], 'LeaveType created');

        return redirect()->route('leave_types.index')
            ->with('success', 'Leave type "' . $request->name . '" created successfully.');
    }

    public function update(Request $request, LeaveType $leaveType)
    {
        $request->validate([
            'name'          => 'required|string|max:100|unique:leave_types,name,' . $leaveType->id,
            'days_per_year' => 'required|integer|min:0|max:365',
            'paid'          => 'boolean',
            'carry_forward' => 'boolean',
            'description'   => 'nullable|string|max:500',
        ]);

        $leaveType->update([
            'name'          => $request->name,
            'days_per_year' => $request->days_per_year,
            'paid'          => $request->boolean('paid'),
            'carry_forward' => $request->boolean('carry_forward'),
            'description'   => $request->description,
        ]);

        return redirect()->route('leave_types.index')
            ->with('success', 'Leave type "' . $leaveType->name . '" updated successfully.');
    }

    public function toggle(LeaveType $leaveType)
    {
        $leaveType->update(['is_active' => !$leaveType->is_active]);
        $state = $leaveType->is_active ? 'activated' : 'deactivated';
        return redirect()->route('leave_types.index')
            ->with('success', 'Leave type "' . $leaveType->name . '" ' . $state . '.');
    }

    public function destroy(LeaveType $leaveType)
    {
        return DB::transaction(function () use ($leaveType) {
            $leaveType = LeaveType::where('id', $leaveType->id)->lockForUpdate()->first();
            if (!$leaveType) {
                return redirect()->route('leave_types.index')->with('error', 'Leave type not found.');
            }

            // Only allow deletion if no leave requests reference this type
            if ($leaveType->leaveRequests()->count() > 0) {
                return redirect()->route('leave_types.index')
                    ->with('error', 'Cannot delete "' . $leaveType->name . '" — it is used by ' . $leaveType->leaveRequests()->count() . ' leave request(s). Deactivate it instead.');
            }

            $name = $leaveType->name;
            app(IdReuseService::class)->release($leaveType, 'LeaveType deleted');
            $leaveType->delete();

            return redirect()->route('leave_types.index')
                ->with('success', 'Leave type "' . $name . '" deleted successfully.');
        });
    }
}
