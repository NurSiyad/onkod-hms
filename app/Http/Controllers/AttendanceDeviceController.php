<?php

namespace App\Http\Controllers;

use App\Models\AttendanceDevice;
use App\Services\IdReuseService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AttendanceDeviceController extends Controller
{
    public function index()
    {
        if (!auth()->user()->hasPermission('attendance_devices.view')) {
            abort(403, 'Unauthorized action. You do not have permission to view attendance devices.');
        }

        $devices = AttendanceDevice::withCount('staffMappings')
            ->orderBy('device_name')
            ->get();

        return view('hrm.attendance_devices.index', compact('devices'));
    }

    public function create()
    {
        if (!auth()->user()->hasPermission('attendance_devices.create')) {
            abort(403, 'Unauthorized action. You do not have permission to create attendance devices.');
        }

        return view('hrm.attendance_devices.create');
    }

    public function store(Request $request)
    {
        if (!auth()->user()->hasPermission('attendance_devices.create')) {
            abort(403, 'Unauthorized action. You do not have permission to create attendance devices.');
        }

        $request->validate([
            'device_identifier' => 'required|string|max:100|unique:attendance_devices,device_identifier',
            'device_name'       => 'required|string|max:150',
            'model_name'        => 'nullable|string|max:150',
            'status'            => 'required|in:active,inactive',
        ]);

        app(IdReuseService::class)->create(\App\Models\AttendanceDevice::class, $request->only(
            'device_identifier', 'device_name', 'model_name', 'status'
        ), 'AttendanceDevice created');

        return redirect()->route('attendance_devices.index')
            ->with('success', 'Attendance device "' . $request->device_name . '" added successfully.');
    }

    public function edit(AttendanceDevice $attendance_device)
    {
        if (!auth()->user()->hasPermission('attendance_devices.edit')) {
            abort(403, 'Unauthorized action. You do not have permission to edit attendance devices.');
        }

        return view('hrm.attendance_devices.edit', ['device' => $attendance_device]);
    }

    public function update(Request $request, AttendanceDevice $attendance_device)
    {
        if (!auth()->user()->hasPermission('attendance_devices.edit')) {
            abort(403, 'Unauthorized action. You do not have permission to edit attendance devices.');
        }

        $request->validate([
            'device_identifier' => 'required|string|max:100|unique:attendance_devices,device_identifier,' . $attendance_device->id,
            'device_name'       => 'required|string|max:150',
            'model_name'        => 'nullable|string|max:150',
            'status'            => 'required|in:active,inactive',
        ]);

        $attendance_device->update($request->only('device_identifier', 'device_name', 'model_name', 'status'));

        return redirect()->route('attendance_devices.index')
            ->with('success', 'Device "' . $attendance_device->device_name . '" updated successfully.');
    }

    public function destroy(AttendanceDevice $attendance_device)
    {
        if (!auth()->user()->hasPermission('attendance_devices.delete')) {
            abort(403, 'Unauthorized action. You do not have permission to delete attendance devices.');
        }

        return DB::transaction(function () use ($attendance_device) {
            // Lock the parent device record with an exclusive (X) lock
            $device = AttendanceDevice::where('id', $attendance_device->id)
                ->lockForUpdate()
                ->first();

            if (!$device) {
                return redirect()->route('attendance_devices.index');
            }

            // Prevent deletion if the device has any staff mappings (active or historical)
            if ($device->staffMappings()->exists()) {
                return redirect()->route('attendance_devices.index')
                    ->with('error', 'Cannot delete "' . $device->device_name . '" — it has existing staff mappings. Set it to Inactive instead to preserve history.');
            }

            // Prevent deletion if historical biometric punch logs or import batches exist
            if (DB::table('biometric_punch_logs')->where('attendance_device_id', $device->id)->exists() ||
                DB::table('attendance_import_batches')->where('attendance_device_id', $device->id)->exists()) {
                return redirect()->route('attendance_devices.index')
                    ->with('error', 'Cannot delete "' . $device->device_name . '" — historical biometric logs or import batches exist for this device. Set it to Inactive instead.');
            }

            $name = $device->device_name;
            app(IdReuseService::class)->release($device, 'AttendanceDevice deleted');
            $device->delete();

            return redirect()->route('attendance_devices.index')
                ->with('success', 'Device "' . $name . '" deleted.');
        });
    }

    /**
     * Toggle active/inactive status inline.
     */
    public function toggleStatus(AttendanceDevice $attendance_device)
    {
        if (!auth()->user()->hasPermission('attendance_devices.edit')) {
            abort(403, 'Unauthorized action. You do not have permission to edit attendance devices.');
        }

        $attendance_device->status = $attendance_device->status === 'active' ? 'inactive' : 'active';
        $attendance_device->save();

        $label = ucfirst($attendance_device->status);
        return back()->with('success', '"' . $attendance_device->device_name . '" is now ' . $label . '.');
    }
}
