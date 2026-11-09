<?php

namespace App\Http\Controllers;

use App\Models\BloodDonor;
use App\Models\BloodDonation;
use App\Models\BloodInventory;
use App\Models\BloodRequest;
use App\Models\BloodIssue;
use App\Models\BloodTransfer;
use App\Models\Staff;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class BloodBankController extends Controller
{
    public function dashboard()
    {
        $today = Carbon::today();
        
        $stats = [
            'total_blood_units'     => BloodInventory::sum('quantity'),
            'available_blood_units' => BloodInventory::sum('available_units'),
            'low_stock_alerts'      => BloodInventory::where('available_units', '<=', 5)->count(),
            'expired_blood_units'   => BloodInventory::sum('expired_units'),
            'today_donations'       => BloodDonation::whereDate('collection_date', $today)->where('status', 'approved')->sum('quantity'),
            'today_blood_issued'    => BloodIssue::whereDate('issue_date', $today)->sum('units_issued'),
            'total_donors'          => BloodDonor::where('status', true)->count(),
        ];

        $recent_donations = BloodDonation::with('donor')->latest()->limit(5)->get();
        $recent_requests  = BloodRequest::with(['patient', 'doctor'])->latest()->limit(5)->get();
        $recent_issues    = BloodIssue::with(['patient', 'issuedBy'])->latest()->limit(5)->get();

        return view('blood_bank.dashboard', compact('stats', 'recent_donations', 'recent_requests', 'recent_issues'));
    }

    public function inventory()
    {
        $inventories = BloodInventory::orderBy('blood_group')->get();
        return view('blood_bank.inventory', compact('inventories'));
    }

    public function transfersIndex()
    {
        $transfers = BloodTransfer::with('staff')->latest()->get();
        $staff = Staff::where('status', 1)->orderBy('first_name')->get();
        $bloodGroups = BloodInventory::bloodGroups();
        return view('blood_bank.transfers', compact('transfers', 'staff', 'bloodGroups'));
    }

    public function transferStore(Request $request)
    {
        $request->validate([
            'blood_group'   => 'required|in:A+,A-,B+,B-,AB+,AB-,O+,O-',
            'from_location' => 'required|string|max:255',
            'to_location'   => 'required|string|max:255',
            'units'         => 'required|integer|min:1',
            'staff_id'      => 'required|exists:staff,id',
            'transfer_date' => 'required|date',
        ]);

        // Check if enough available units exist in aggregate inventory
        $inventory = BloodInventory::where('blood_group', $request->blood_group)->first();
        if (!$inventory || $inventory->available_units < $request->units) {
            return redirect()->back()->with('error', 'Insufficient available blood units in stock for transfer.')->withInput();
        }

        DB::transaction(function () use ($request, $inventory) {
            // Deduct units from available stock
            $inventory->decrement('available_units', $request->units);
            // Add units back (since it is a transfer inside the hospital or to a different fridge, available units stay in inventory, but location shifts. If transferring OUT of the main storage to an external center, available units would decrease. Let's assume it is an internal transfer, so available units count stays same, we just track the location or update the primary inventory location if moved to new location.
            // If from_location matches storage_location, update inventory storage_location to to_location
            if ($inventory->storage_location === $request->from_location) {
                $inventory->update(['storage_location' => $request->to_location]);
            }
            // Put units back to available since it was just moved internally
            $inventory->increment('available_units', $request->units);

            BloodTransfer::create([
                'transfer_number' => BloodTransfer::generateTransferNumber(),
                'blood_group'     => $request->blood_group,
                'from_location'   => $request->from_location,
                'to_location'     => $request->to_location,
                'units'           => $request->units,
                'staff_id'        => $request->staff_id,
                'transfer_date'   => $request->transfer_date,
            ]);

            AuditLog::create([
                'user_id' => Auth::id(),
                'event_type' => 'blood_transfer',
                'module' => 'Blood Bank',
                'description' => "Transferred {$request->units} units of {$request->blood_group} blood from {$request->from_location} to {$request->to_location}.",
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);
        });

        return redirect()->route('blood_transfers.index')->with('success', 'Blood transfer recorded successfully.');
    }

    public function transferDestroy(BloodTransfer $transfer)
    {
        $transfer->delete();
        return redirect()->route('blood_transfers.index')->with('success', 'Blood transfer record removed.');
    }

    public function reports(Request $request)
    {
        $type = $request->get('type', 'donations');
        $start_date = $request->get('start_date', Carbon::today()->subMonth()->format('Y-m-d'));
        $end_date = $request->get('end_date', Carbon::today()->format('Y-m-d'));

        $data = collect();

        if ($type === 'donations') {
            $data = BloodDonation::with('donor')
                ->whereBetween('collection_date', [$start_date, $end_date])
                ->orderBy('collection_date', 'desc')
                ->get();
        } elseif ($type === 'inventory') {
            $data = BloodInventory::orderBy('blood_group')->get();
        } elseif ($type === 'low_stock') {
            $data = BloodInventory::where('available_units', '<=', 5)->orderBy('blood_group')->get();
        } elseif ($type === 'expired') {
            // Expired donation bags
            $data = BloodDonation::with('donor')
                ->where('expiry_date', '<', Carbon::today())
                ->whereIn('status', ['approved', 'pending'])
                ->get();
        } elseif ($type === 'requests') {
            $data = BloodRequest::with(['patient', 'doctor'])
                ->whereBetween('request_date', [$start_date, $end_date])
                ->orderBy('request_date', 'desc')
                ->get();
        } elseif ($type === 'issued') {
            $data = BloodIssue::with(['patient', 'issuedBy', 'bloodRequest'])
                ->whereBetween('issue_date', [$start_date, $end_date])
                ->orderBy('issue_date', 'desc')
                ->get();
        } elseif ($type === 'donors') {
            $data = BloodDonor::orderBy('name')->get();
        }

        return view('blood_bank.reports', compact('type', 'start_date', 'end_date', 'data'));
    }
}
