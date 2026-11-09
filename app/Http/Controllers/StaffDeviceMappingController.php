<?php

namespace App\Http\Controllers;

use App\Models\AttendanceDevice;
use App\Models\Staff;
use App\Models\StaffDeviceMapping;
use Illuminate\Http\Request;

class StaffDeviceMappingController extends Controller
{
    public function index(Request $request)
    {
        if (!auth()->user()->hasPermission('staff_device_mappings.view')) {
            abort(403, 'Unauthorized action. You do not have permission to view staff device mappings.');
        }

        $deviceId = $request->get('attendance_device_id');

        $query = StaffDeviceMapping::with(['staff.department', 'attendanceDevice'])
            ->orderBy('attendance_device_id')
            ->orderBy('external_user_id');

        if ($deviceId) {
            $query->where('attendance_device_id', $deviceId);
        }

        $mappings = $query->get();
        $devices  = AttendanceDevice::orderBy('device_name')->get();

        return view('hrm.staff_device_mappings.index', compact('mappings', 'devices', 'deviceId'));
    }

    public function create(Request $request)
    {
        if (!auth()->user()->hasPermission('staff_device_mappings.create')) {
            abort(403, 'Unauthorized action. You do not have permission to create staff device mappings.');
        }

        $staff   = Staff::where('status', 1)->orderBy('first_name')->get();
        $devices = AttendanceDevice::where('status', 'active')->orderBy('device_name')->get();

        // Allow pre-selecting a device from the query string
        $preselectedDeviceId = $request->get('attendance_device_id');

        return view('hrm.staff_device_mappings.create', compact('staff', 'devices', 'preselectedDeviceId'));
    }

    public function store(Request $request)
    {
        if (!auth()->user()->hasPermission('staff_device_mappings.create')) {
            abort(403, 'Unauthorized action. You do not have permission to create staff device mappings.');
        }

        $request->validate([
            'staff_id'              => 'required|exists:staff,id',
            'attendance_device_id'  => 'required|exists:attendance_devices,id',
            'external_user_id'      => 'required|string|max:50',
            'is_active'             => 'boolean',
        ]);

        // Enforce uniqueness: one external_user_id per device can only map to one active staff
        $conflict = StaffDeviceMapping::where('attendance_device_id', $request->attendance_device_id)
            ->where('external_user_id', trim($request->external_user_id))
            ->where('is_active', true)
            ->first();

        if ($conflict) {
            return back()->withInput()->withErrors([
                'external_user_id' => 'External User ID "' . trim($request->external_user_id) . '" is already actively mapped to another staff member on this device.',
            ]);
        }

        StaffDeviceMapping::create([
            'staff_id'             => $request->staff_id,
            'attendance_device_id' => $request->attendance_device_id,
            'external_user_id'     => trim($request->external_user_id),  // trim whitespace, preserve leading zeros
            'is_active'            => $request->boolean('is_active', true),
        ]);

        return redirect()->route('staff_device_mappings.index', ['attendance_device_id' => $request->attendance_device_id])
            ->with('success', 'Device mapping created successfully.');
    }

    public function edit(StaffDeviceMapping $staff_device_mapping)
    {
        if (!auth()->user()->hasPermission('staff_device_mappings.edit')) {
            abort(403, 'Unauthorized action. You do not have permission to edit staff device mappings.');
        }

        $staff   = Staff::where('status', 1)->orderBy('first_name')->get();
        $devices = AttendanceDevice::orderBy('device_name')->get();

        return view('hrm.staff_device_mappings.edit', [
            'mapping' => $staff_device_mapping,
            'staff'   => $staff,
            'devices' => $devices,
        ]);
    }

    public function update(Request $request, StaffDeviceMapping $staff_device_mapping)
    {
        if (!auth()->user()->hasPermission('staff_device_mappings.edit')) {
            abort(403, 'Unauthorized action. You do not have permission to edit staff device mappings.');
        }

        $request->validate([
            'staff_id'              => 'required|exists:staff,id',
            'attendance_device_id'  => 'required|exists:attendance_devices,id',
            'external_user_id'      => 'required|string|max:50',
            'is_active'             => 'boolean',
        ]);

        // Conflict check — exclude current mapping from the uniqueness check
        $conflict = StaffDeviceMapping::where('attendance_device_id', $request->attendance_device_id)
            ->where('external_user_id', trim($request->external_user_id))
            ->where('is_active', true)
            ->where('id', '!=', $staff_device_mapping->id)
            ->first();

        if ($conflict) {
            return back()->withInput()->withErrors([
                'external_user_id' => 'External User ID "' . trim($request->external_user_id) . '" is already actively mapped to another staff member on this device.',
            ]);
        }

        $staff_device_mapping->update([
            'staff_id'             => $request->staff_id,
            'attendance_device_id' => $request->attendance_device_id,
            'external_user_id'     => trim($request->external_user_id),
            'is_active'            => $request->boolean('is_active', true),
        ]);

        return redirect()->route('staff_device_mappings.index', ['attendance_device_id' => $request->attendance_device_id])
            ->with('success', 'Mapping updated successfully.');
    }

    public function destroy(StaffDeviceMapping $staff_device_mapping)
    {
        if (!auth()->user()->hasPermission('staff_device_mappings.delete')) {
            abort(403, 'Unauthorized action. You do not have permission to delete staff device mappings.');
        }

        // Only allow deletion of inactive mappings — active ones should be deactivated first
        if ($staff_device_mapping->is_active) {
            return back()->with('error', 'Deactivate the mapping before deleting it to preserve attendance history.');
        }

        $deviceId = $staff_device_mapping->attendance_device_id;
        $staff_device_mapping->delete();

        return redirect()->route('staff_device_mappings.index', ['attendance_device_id' => $deviceId])
            ->with('success', 'Mapping deleted.');
    }

    /**
     * Toggle active/inactive status inline.
     */
    public function toggleStatus(StaffDeviceMapping $staff_device_mapping)
    {
        if (!auth()->user()->hasPermission('staff_device_mappings.edit')) {
            abort(403, 'Unauthorized action. You do not have permission to edit staff device mappings.');
        }

        // If activating, check for conflicts
        if (!$staff_device_mapping->is_active) {
            $conflict = StaffDeviceMapping::where('attendance_device_id', $staff_device_mapping->attendance_device_id)
                ->where('external_user_id', $staff_device_mapping->external_user_id)
                ->where('is_active', true)
                ->where('id', '!=', $staff_device_mapping->id)
                ->first();

            if ($conflict) {
                return back()->with('error', 'Cannot activate: External User ID "' . $staff_device_mapping->external_user_id . '" is already actively mapped on this device.');
            }
        }

        $staff_device_mapping->is_active = !$staff_device_mapping->is_active;
        $staff_device_mapping->save();

        $label = $staff_device_mapping->is_active ? 'Active' : 'Inactive';
        return back()->with('success', 'Mapping is now ' . $label . '.');
    }
}
