<?php

namespace App\Http\Controllers;

use App\Models\BloodDonor;
use App\Models\AuditLog;
use App\Services\IdReuseService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class BloodDonorController extends Controller
{
    public function index(Request $request)
    {
        $query = BloodDonor::query();

        if ($request->has('search') && !empty($request->search)) {
            $s = $request->search;
            $query->where(function($q) use ($s) {
                $q->where('name', 'like', "%$s%")
                  ->orWhere('donor_id', 'like', "%$s%")
                  ->orWhere('phone', 'like', "%$s%")
                  ->orWhere('blood_group', 'like', "%$s%");
            });
        }

        $donors = $query->latest()->get();
        return view('blood_bank.donors.index', compact('donors'));
    }

    public function create()
    {
        return view('blood_bank.donors.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'name'                   => 'required|string|max:255',
            'gender'                 => 'required|string|in:male,female,other',
            'age'                    => 'required|integer|min:1|max:120',
            'dob'                    => 'required|date',
            'blood_group'            => 'required|in:A+,A-,B+,B-,AB+,AB-,O+,O-',
            'weight'                 => 'required|numeric|min:20|max:300',
            'phone'                  => 'required|string|max:50|regex:/^[0-9+\-\s\(\)]+$/',
            'email'                  => 'nullable|email|max:255',
            'address'                => 'nullable|string|max:500',
            'national_id'            => 'nullable|string|max:100',
            'emergency_contact_name' => 'nullable|string|max:255',
            'emergency_contact_phone'=> 'nullable|string|max:50|regex:/^[0-9+\-\s\(\)]+$/',
            'eligibility_status'     => 'required|in:eligible,temporary_ineligible,permanently_ineligible',
            'medical_history'        => 'nullable|string',
            'notes'                  => 'nullable|string',
        ]);

        $attributes = [
            'donor_id'                => BloodDonor::generateDonorId(),
            'name'                    => trim($request->name),
            'gender'                  => $request->gender,
            'age'                     => (int) $request->age,
            'dob'                     => $request->dob,
            'blood_group'             => $request->blood_group,
            'weight'                  => (float) $request->weight,
            'phone'                   => trim($request->phone),
            'email'                   => $request->filled('email') ? trim($request->email) : null,
            'address'                 => $request->filled('address') ? trim($request->address) : null,
            'national_id'             => $request->filled('national_id') ? trim($request->national_id) : null,
            'emergency_contact_name'  => $request->filled('emergency_contact_name') ? trim($request->emergency_contact_name) : null,
            'emergency_contact_phone' => $request->filled('emergency_contact_phone') ? trim($request->emergency_contact_phone) : null,
            'eligibility_status'      => $request->eligibility_status,
            'medical_history'         => $request->filled('medical_history') ? trim($request->medical_history) : null,
            'notes'                   => $request->filled('notes') ? trim($request->notes) : null,
            'status'                  => $request->has('status') ? (bool) $request->status : true,
        ];

        $donor = app(IdReuseService::class)->create(BloodDonor::class, $attributes, 'BloodDonor created');

        AuditLog::create([
            'user_id' => Auth::id(),
            'event_type' => 'donor_create',
            'module' => 'Blood Bank',
            'description' => "Registered a new blood donor: {$donor->name} ({$donor->donor_id}, Blood Group: {$donor->blood_group}).",
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return redirect()->route('blood_donors.index')->with('success', 'Donor registered successfully.');
    }

    public function show(BloodDonor $donor)
    {
        $donor->load('donations');
        return view('blood_bank.donors.show', compact('donor'));
    }

    public function edit(BloodDonor $donor)
    {
        return view('blood_bank.donors.edit', compact('donor'));
    }

    public function update(Request $request, BloodDonor $donor)
    {
        $request->validate([
            'name'                   => 'required|string|max:255',
            'gender'                 => 'required|string|in:male,female,other',
            'age'                    => 'required|integer|min:1|max:120',
            'dob'                    => 'required|date',
            'blood_group'            => 'required|in:A+,A-,B+,B-,AB+,AB-,O+,O-',
            'weight'                 => 'required|numeric|min:20|max:300',
            'phone'                  => 'required|string|max:50|regex:/^[0-9+\-\s\(\)]+$/',
            'email'                  => 'nullable|email|max:255',
            'address'                => 'nullable|string|max:500',
            'national_id'            => 'nullable|string|max:100',
            'emergency_contact_name' => 'nullable|string|max:255',
            'emergency_contact_phone'=> 'nullable|string|max:50|regex:/^[0-9+\-\s\(\)]+$/',
            'eligibility_status'     => 'required|in:eligible,temporary_ineligible,permanently_ineligible',
            'medical_history'        => 'nullable|string',
            'notes'                  => 'nullable|string',
        ]);

        $donor->update(array_merge($request->all(), [
            'status' => $request->has('status') ? (bool) $request->status : true,
        ]));

        AuditLog::create([
            'user_id' => Auth::id(),
            'event_type' => 'donor_update',
            'module' => 'Blood Bank',
            'description' => "Updated donor profile for: {$donor->name} ({$donor->donor_id}).",
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return redirect()->route('blood_donors.show', $donor)->with('success', 'Donor details updated successfully.');
    }

    public function destroy(BloodDonor $donor)
    {
        return DB::transaction(function () use ($donor) {
            $lockedDonor = BloodDonor::where('id', $donor->id)->lockForUpdate()->first();
            if (!$lockedDonor) {
                return redirect()->route('blood_donors.index')->with('error', 'Donor record not found.');
            }

            // Guard: refuse deletion if any donation history exists for this donor.
            // The FK is CASCADE, so deleting would silently wipe all donation records.
            if (DB::table('blood_donations')->where('blood_donor_id', $lockedDonor->id)->exists()) {
                return back()->with('error', 'Cannot delete this donor because they have existing donation records. Remove the donation records first, or mark the donor as inactive instead.');
            }

            $donorName = $lockedDonor->name;
            $donorId   = $lockedDonor->donor_id;

            app(IdReuseService::class)->release($lockedDonor, 'BloodDonor deleted');
            $lockedDonor->delete();

            AuditLog::create([
                'user_id' => Auth::id(),
                'event_type' => 'donor_delete',
                'module' => 'Blood Bank',
                'description' => "Deleted blood donor: {$donorName} ({$donorId}).",
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
            ]);

            return redirect()->route('blood_donors.index')->with('success', 'Donor record removed successfully.');
        });
    }
}
