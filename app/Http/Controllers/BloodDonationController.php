<?php

namespace App\Http\Controllers;

use App\Models\BloodDonor;
use App\Models\BloodDonation;
use App\Models\BloodInventory;
use App\Models\Staff;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class BloodDonationController extends Controller
{
    public function index()
    {
        $donations = BloodDonation::with(['donor', 'collectionStaff'])->latest()->get();
        return view('blood_bank.donations.index', compact('donations'));
    }

    public function create(Request $request)
    {
        $selected_donor_id = $request->query('donor_id');
        $donors = BloodDonor::where('status', true)->where('eligibility_status', 'eligible')->orderBy('name')->get();
        $staff = Staff::where('status', 1)->orderBy('first_name')->get();
        return view('blood_bank.donations.create', compact('donors', 'staff', 'selected_donor_id'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'blood_donor_id'      => 'required|exists:blood_donors,id',
            'collection_date'     => 'required|date',
            'collection_time'     => 'required',
            'quantity'            => 'required|integer|min:1',
            'bag_number'          => 'required|string|max:100',
            'expiry_date'         => 'required|date|after:collection_date',
            'collection_staff_id' => 'nullable|exists:staff,id',
            'collection_location' => 'required|string|max:255',
            'status'              => 'required|in:approved,pending,rejected,expired,discarded',
            'remarks'             => 'nullable|string',
        ]);

        $donor = BloodDonor::find($request->blood_donor_id);
        
        if ($donor->eligibility_status !== 'eligible') {
            return redirect()->back()->with('error', 'This donor is currently not eligible for blood donation.')->withInput();
        }

        DB::transaction(function () use ($request, $donor) {
            $donation = BloodDonation::create([
                'donation_number'     => BloodDonation::generateDonationNumber(),
                'blood_donor_id'      => $request->blood_donor_id,
                'blood_group'         => $donor->blood_group,
                'collection_date'     => $request->collection_date,
                'collection_time'     => $request->collection_time,
                'quantity'            => $request->quantity,
                'bag_number'          => $request->bag_number,
                'expiry_date'         => $request->expiry_date,
                'collection_staff_id' => $request->collection_staff_id,
                'collection_location' => $request->collection_location,
                'status'              => $request->status,
                'remarks'             => $request->remarks,
            ]);

            // Update donor last donation date
            $donor->update(['last_donation_date' => $request->collection_date]);

            // If donation is approved, increment inventory immediately
            if ($request->status === 'approved') {
                BloodInventory::addUnits($donor->blood_group, $request->quantity);
            }

            AuditLog::create([
                'user_id' => Auth::id(),
                'event_type' => 'donation_create',
                'module' => 'Blood Bank',
                'description' => "Recorded blood donation {$donation->donation_number} from {$donor->name} ({$request->quantity} units of {$donor->blood_group}).",
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);
        });

        return redirect()->route('blood_donations.index')->with('success', 'Blood donation recorded successfully.');
    }

    public function edit(BloodDonation $donation)
    {
        $donors = BloodDonor::where('status', true)->orderBy('name')->get();
        $staff = Staff::where('status', 1)->orderBy('first_name')->get();
        return view('blood_bank.donations.edit', compact('donation', 'donors', 'staff'));
    }

    public function update(Request $request, BloodDonation $donation)
    {
        $request->validate([
            'collection_date'     => 'required|date',
            'collection_time'     => 'required',
            'quantity'            => 'required|integer|min:1',
            'bag_number'          => 'required|string|max:100',
            'expiry_date'         => 'required|date|after:collection_date',
            'collection_staff_id' => 'nullable|exists:staff,id',
            'collection_location' => 'required|string|max:255',
            'status'              => 'required|in:approved,pending,rejected,expired,discarded',
            'remarks'             => 'nullable|string',
        ]);

        $oldStatus   = $donation->status;
        $newStatus   = $request->status;
        $oldQuantity = $donation->quantity;
        $newQuantity = $request->quantity;
        $bloodGroup  = $donation->blood_group;

        DB::transaction(function () use ($request, $donation, $oldStatus, $newStatus, $oldQuantity, $newQuantity, $bloodGroup) {
            $donation->update($request->only([
                'collection_date', 'collection_time', 'quantity', 'bag_number',
                'expiry_date', 'collection_staff_id', 'collection_location',
                'status', 'remarks'
            ]));

            // Handle Inventory Adjustments
            if ($oldStatus === 'approved' && $newStatus !== 'approved') {
                // Was approved, now not approved -> subtract old quantity
                BloodInventory::deductUnits($bloodGroup, $oldQuantity);
                // Adjust aggregate total as well
                $inv = BloodInventory::where('blood_group', $bloodGroup)->first();
                $inv->decrement('quantity', $oldQuantity);
            } elseif ($oldStatus !== 'approved' && $newStatus === 'approved') {
                // Was not approved, now is approved -> add new quantity
                BloodInventory::addUnits($bloodGroup, $newQuantity);
            } elseif ($oldStatus === 'approved' && $newStatus === 'approved' && $oldQuantity != $newQuantity) {
                // Quantity changed for approved donation
                $diff = $newQuantity - $oldQuantity;
                $inv = BloodInventory::where('blood_group', $bloodGroup)->first();
                if ($diff > 0) {
                    $inv->increment('available_units', $diff);
                    $inv->increment('quantity', $diff);
                } else {
                    $inv->decrement('available_units', abs($diff));
                    $inv->decrement('quantity', abs($diff));
                }
            }

            AuditLog::create([
                'user_id' => Auth::id(),
                'event_type' => 'donation_update',
                'module' => 'Blood Bank',
                'description' => "Updated donation record {$donation->donation_number} (status: {$donation->status}).",
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);
        });

        return redirect()->route('blood_donations.index')->with('success', 'Blood donation updated successfully.');
    }

    public function destroy(BloodDonation $donation)
    {
        DB::transaction(function () use ($donation) {
            // If it was approved, deduct units from inventory
            if ($donation->status === 'approved') {
                $inv = BloodInventory::where('blood_group', $donation->blood_group)->first();
                $inv->decrement('available_units', $donation->quantity);
                $inv->decrement('quantity', $donation->quantity);
            }

            $num = $donation->donation_number;
            $donation->delete();

            AuditLog::create([
                'user_id' => Auth::id(),
                'event_type' => 'donation_delete',
                'module' => 'Blood Bank',
                'description' => "Deleted blood donation record: {$num}.",
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
            ]);
        });

        return redirect()->route('blood_donations.index')->with('success', 'Blood donation record removed.');
    }
}
