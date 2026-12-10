<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Staff;
use App\Models\Department;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class DoctorController extends Controller
{
    public function index()
    {
        $doctors = Staff::where('designation', 'Doctor')->with(['user', 'department'])->latest()->get();
        return view('doctors.index', compact('doctors'));
    }

    public function create()
    {
        $departments = Department::where('status', 1)->get();
        return view('doctors.create', compact('departments'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'phone' => 'nullable|string|max:50|regex:/^[0-9+\-\s\(\)]+$/',
            'address' => 'nullable|string',
            'department_id' => 'required|exists:departments,id',
            'specialization' => 'required|string',
            'experience_years' => 'nullable|integer|min:0',
        ]);

        // Enforce subscription user limit before creating operational doctor account
        if ($limitError = \App\Services\SubscriptionLimitService::checkUserCreationLimit('doctor')) {
            return redirect()->back()
                ->withInput()
                ->withErrors(['subscription' => $limitError])
                ->with('error', $limitError);
        }

        $user = User::create([
            'name' => 'Dr. ' . $request->name,
            'email' => $request->email,
            'password' => Hash::make('password'), // default password
            'must_change_password' => true,
            'role' => 'doctor',
            'phone' => $request->phone,
            'address' => $request->address,
        ]);

        // Split submitted name into first/last for Staff record
        $nameParts = explode(' ', trim($request->name), 2);
        $firstName = $nameParts[0];
        $lastName  = $nameParts[1] ?? '';

        app(\App\Services\IdReuseService::class)->create(
            Staff::class,
            [
                'user_id'          => $user->id,
                'first_name'       => $firstName,
                'last_name'        => $lastName,
                'email'            => $request->email,
                'phone'            => $request->phone,
                'designation'      => 'Doctor',
                'department_id'    => $request->department_id,
                'specialization'   => $request->specialization,
                'experience_years' => $request->experience_years,
                'has_system_access'=> true,
                'status'           => true,
            ],
            'Doctor created via DoctorController@store'
        );

        return redirect()->route('doctors.index')->with('success', 'Doctor registered successfully.');
    }

    public function show(Staff $doctor)
    {
        $doctor->load(['user', 'department']);
        $appointments = $doctor->appointments()->with(['patient', 'department'])->latest()->limit(10)->get();
        return view('doctors.show', compact('doctor', 'appointments'));
    }

    public function edit(Staff $doctor)
    {
        $doctor->load('user');
        $departments = Department::where('status', 1)->get();
        return view('doctors.edit', compact('doctor', 'departments'));
    }

    public function update(Request $request, Staff $doctor)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email,' . $doctor->user_id,
            'phone' => 'nullable|string|max:50|regex:/^[0-9+\-\s\(\)]+$/',
            'address' => 'nullable|string',
            'department_id' => 'required|exists:departments,id',
            'specialization' => 'required|string',
            'experience_years' => 'nullable|integer|min:0',
            'status' => 'required|boolean',
        ]);

        $doctor->user->update([
            'name' => $request->name,
            'email' => $request->email,
            'phone' => $request->phone,
            'address' => $request->address,
        ]);

        $doctor->update([
            'department_id' => $request->department_id,
            'specialization' => $request->specialization,
            'experience_years' => $request->experience_years,
            'status' => $request->status,
        ]);

        return redirect()->route('doctors.show', $doctor->id)->with('success', 'Doctor details updated successfully.');
    }

    public function destroy(Staff $doctor)
    {
        if ($doctor->hasHistoricalActivity()) {
            return back()->with('error', 'Cannot delete doctor because related clinical, payroll, attendance, or operational records exist.');
        }

        return \DB::transaction(function () use ($doctor) {
            $lockedDoctor = Staff::where('id', $doctor->id)->lockForUpdate()->first();
            if (!$lockedDoctor) {
                return redirect()->route('doctors.index')->with('error', 'Doctor not found.');
            }

            if ($lockedDoctor->hasHistoricalActivity()) {
                return back()->with('error', 'Cannot delete doctor because related clinical, payroll, attendance, or operational records exist.');
            }

            $user = $lockedDoctor->user;

            // Decouple staff user_id first to prevent cascade delete on users table
            $lockedDoctor->update(['user_id' => null]);

            // Release primary key to ID reuse pool prior to deletion
            app(\App\Services\IdReuseService::class)->release(
                $lockedDoctor,
                'Doctor deleted via DoctorController@destroy'
            );

            $lockedDoctor->delete();

            if ($user) {
                // If the user has any historical, financial, clinical, or audit activity, deactivate instead of deleting
                if ($user->hasHistoricalActivity() || $user->isSuperAdmin()) {
                    $user->update(['status' => 0]);
                } else {
                    $user->delete();
                }
            }

            return redirect()->route('doctors.index')->with('success', 'Doctor profile deleted successfully.');
        });
    }
}
