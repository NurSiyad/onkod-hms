<?php

namespace App\Http\Controllers;

use App\Models\AmbulanceDriver;
use App\Models\Staff;
use App\Models\AuditLog;
use App\Services\IdReuseService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class AmbulanceDriverController extends Controller
{
    public function index()
    {
        $drivers = AmbulanceDriver::with('staff')->latest()->get();
        return view('ambulance.drivers.index', compact('drivers'));
    }

    public function create()
    {
        // Select staff who are designated as drivers or general staff
        $staff = Staff::where('status', 1)->orderBy('first_name')->get();
        return view('ambulance.drivers.create', compact('staff'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'staff_id'                => 'nullable|exists:staff,id|unique:ambulance_drivers,staff_id',
            'name'                    => 'required|string|max:255',
            'employee_id'             => 'nullable|string|max:100',
            'license_number'          => 'required|string|max:100',
            'license_expiry'          => 'required|date',
            'phone'                   => 'required|string|max:50|regex:/^[0-9+\-\s\(\)]+$/',
            'address'                 => 'nullable|string|max:500',
            'emergency_contact_name'  => 'nullable|string|max:255',
            'emergency_contact_phone' => 'nullable|string|max:50|regex:/^[0-9+\-\s\(\)]+$/',
            'status'                  => 'required|in:active,inactive,suspended',
        ]);

        $driver = app(IdReuseService::class)->create(\App\Models\AmbulanceDriver::class, [
            'staff_id'                => $request->staff_id,
            'name'                    => $request->name,
            'employee_id'             => $request->employee_id,
            'license_number'          => $request->license_number,
            'license_expiry'          => $request->license_expiry,
            'phone'                   => $request->phone,
            'address'                 => $request->address,
            'emergency_contact_name'  => $request->emergency_contact_name,
            'emergency_contact_phone' => $request->emergency_contact_phone,
            'status'                  => $request->status,
        ], 'AmbulanceDriver created');

        AuditLog::create([
            'user_id' => Auth::id(),
            'event_type' => 'driver_create',
            'module' => 'Ambulance',
            'description' => "Registered ambulance driver: {$driver->name} (License: {$driver->license_number}).",
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return redirect()->route('ambulance_drivers.index')->with('success', 'Driver details registered successfully.');
    }

    public function show(AmbulanceDriver $driver)
    {
        $driver->load(['ambulances', 'trips.patient']);
        return view('ambulance.drivers.show', compact('driver'));
    }

    public function edit(AmbulanceDriver $driver)
    {
        $staff = Staff::where('status', 1)->orderBy('first_name')->get();
        return view('ambulance.drivers.edit', compact('driver', 'staff'));
    }

    public function update(Request $request, AmbulanceDriver $driver)
    {
        $request->validate([
            'staff_id'                => 'nullable|exists:staff,id|unique:ambulance_drivers,staff_id,'.$driver->id,
            'name'                    => 'required|string|max:255',
            'employee_id'             => 'nullable|string|max:100',
            'license_number'          => 'required|string|max:100',
            'license_expiry'          => 'required|date',
            'phone'                   => 'required|string|max:50|regex:/^[0-9+\-\s\(\)]+$/',
            'address'                 => 'nullable|string|max:500',
            'emergency_contact_name'  => 'nullable|string|max:255',
            'emergency_contact_phone' => 'nullable|string|max:50|regex:/^[0-9+\-\s\(\)]+$/',
            'status'                  => 'required|in:active,inactive,suspended',
        ]);

        $driver->update($request->all());

        AuditLog::create([
            'user_id' => Auth::id(),
            'event_type' => 'driver_update',
            'module' => 'Ambulance',
            'description' => "Updated driver details for: {$driver->name}.",
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return redirect()->route('ambulance_drivers.index')->with('success', 'Driver details updated successfully.');
    }

    public function destroy(AmbulanceDriver $driver)
    {
        return DB::transaction(function () use ($driver) {
            $driver = AmbulanceDriver::where('id', $driver->id)->lockForUpdate()->first();

            if (!$driver) {
                return redirect()->route('ambulance_drivers.index')->with('error', 'Driver record not found.');
            }

            if (\DB::table('ambulance_trips')->where('driver_id', $driver->id)->exists() ||
                \DB::table('ambulance_requests')->where('driver_id', $driver->id)->exists()) {
                return back()->with('error', 'Cannot delete driver because related trip logs or dispatch requests exist. Set the driver to Inactive instead.');
            }

            if (\DB::table('ambulances')->where('driver_id', $driver->id)->exists()) {
                return back()->with('error', 'Cannot delete driver because they are currently assigned to an ambulance vehicle. Unassign them first.');
            }

            $name = $driver->name;
            app(IdReuseService::class)->release($driver, 'AmbulanceDriver deleted');
            $driver->delete();

            AuditLog::create([
                'user_id'    => Auth::id(),
                'event_type' => 'driver_delete',
                'module'     => 'Ambulance',
                'description'=> "Deleted ambulance driver record: {$name}.",
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
            ]);

            return redirect()->route('ambulance_drivers.index')->with('success', 'Driver record deleted.');
        });
    }
}
