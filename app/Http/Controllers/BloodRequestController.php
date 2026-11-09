<?php

namespace App\Http\Controllers;

use App\Models\Patient;
use App\Models\Staff;
use App\Models\Department;
use App\Models\BloodRequest;
use App\Models\BloodIssue;
use App\Models\BloodInventory;
use App\Models\Bill;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class BloodRequestController extends Controller
{
    public function index()
    {
        $requests = BloodRequest::with(['patient', 'doctor', 'department', 'issues'])->latest()->get();
        $patients = Patient::orderBy('first_name')->get();
        $doctors  = Staff::where('designation', 'Doctor')->where('status', 1)->orderBy('first_name')->get();
        $departments = Department::orderBy('name')->get();
        $bloodGroups = BloodInventory::bloodGroups();
        
        return view('blood_bank.requests.index', compact('requests', 'patients', 'doctors', 'departments', 'bloodGroups'));
    }

    public function create()
    {
        $patients = Patient::orderBy('first_name')->get();
        $doctors  = Staff::where('designation', 'Doctor')->where('status', 1)->orderBy('first_name')->get();
        $departments = Department::orderBy('name')->get();
        return view('blood_bank.requests.create', compact('patients', 'doctors', 'departments'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'patient_id'     => 'required|exists:patients,id',
            'doctor_id'      => 'nullable|exists:staff,id',
            'blood_group'    => 'required|in:A+,A-,B+,B-,AB+,AB-,O+,O-',
            'required_units' => 'required|integer|min:1',
            'priority'       => 'required|in:normal,urgent,emergency',
            'department_id'  => 'nullable|exists:departments,id',
            'diagnosis'      => 'nullable|string|max:500',
            'request_date'   => 'required|date',
        ]);

        $bloodRequest = BloodRequest::create([
            'request_number' => BloodRequest::generateRequestNumber(),
            'patient_id'     => $request->patient_id,
            'doctor_id'      => $request->doctor_id,
            'blood_group'    => $request->blood_group,
            'required_units' => $request->required_units,
            'priority'       => $request->priority,
            'department_id'  => $request->department_id,
            'diagnosis'      => $request->diagnosis,
            'request_date'   => $request->request_date,
            'status'         => 'pending',
        ]);

        AuditLog::create([
            'user_id' => Auth::id(),
            'event_type' => 'blood_request_create',
            'module' => 'Blood Bank',
            'description' => "Requested {$request->required_units} units of {$request->blood_group} blood for patient ID: {$request->patient_id} (Req #: {$bloodRequest->request_number}).",
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return redirect()->route('blood_requests.index')->with('success', 'Blood request logged successfully.');
    }

    public function show(BloodRequest $request)
    {
        $request->load(['patient', 'doctor', 'department', 'issues.issuedBy']);
        $inventory = BloodInventory::where('blood_group', $request->blood_group)->first();
        return view('blood_bank.requests.show', compact('request', 'inventory'));
    }

    public function approve(Request $request, BloodRequest $bloodRequest)
    {
        if ($bloodRequest->status !== 'pending') {
            return redirect()->back()->with('error', 'Request has already been processed.');
        }

        // Check inventory sufficiency
        $inventory = BloodInventory::where('blood_group', $bloodRequest->blood_group)->first();
        if (!$inventory || $inventory->available_units < $bloodRequest->required_units) {
            return redirect()->back()->with('error', "Insufficient available {$bloodRequest->blood_group} blood units in inventory.");
        }

        DB::transaction(function () use ($bloodRequest, $inventory) {
            // Move available units to reserved
            BloodInventory::reserveUnits($bloodRequest->blood_group, $bloodRequest->required_units);

            $bloodRequest->update(['status' => 'approved']);

            AuditLog::create([
                'user_id' => Auth::id(),
                'event_type' => 'blood_request_approve',
                'module' => 'Blood Bank',
                'description' => "Approved blood request {$bloodRequest->request_number}. Reserved {$bloodRequest->required_units} units of {$bloodRequest->blood_group} blood.",
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
            ]);
        });

        return redirect()->route('blood_requests.show', $bloodRequest)->with('success', 'Blood request approved and units reserved.');
    }

    public function reject(Request $request, BloodRequest $bloodRequest)
    {
        if ($bloodRequest->status !== 'pending') {
            return redirect()->back()->with('error', 'Request has already been processed.');
        }

        $bloodRequest->update(['status' => 'rejected']);

        AuditLog::create([
            'user_id' => Auth::id(),
            'event_type' => 'blood_request_reject',
            'module' => 'Blood Bank',
            'description' => "Rejected blood request {$bloodRequest->request_number}.",
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return redirect()->route('blood_requests.show', $bloodRequest)->with('success', 'Blood request rejected.');
    }

    public function issue(Request $request, BloodRequest $bloodRequest)
    {
        if (!auth()->user()->isRootAdmin() && !auth()->user()->hasPermission('blood_bank.dispense')) {
            abort(403, 'Unauthorized action. You do not have permission to dispense blood units.');
        }

        if ($bloodRequest->status !== 'approved') {
            return redirect()->back()->with('error', 'Blood request must be approved first.');
        }

        $request->validate([
            'billing_status' => 'required|in:billed,free',
            'cost_per_unit'  => 'required_if:billing_status,billed|nullable|numeric|min:0',
            'notes'          => 'nullable|string|max:500',
        ]);

        $issueNumber = BloodIssue::generateIssueNumber();
        $totalCost   = floatval($request->get('cost_per_unit', 0)) * $bloodRequest->required_units;

        DB::transaction(function () use ($request, $bloodRequest, $issueNumber, $totalCost) {
            // Deduct from reserved units and complete issue in inventory
            $inventory = BloodInventory::where('blood_group', $bloodRequest->blood_group)->first();
            $inventory->decrement('reserved_units', $bloodRequest->required_units);
            $inventory->increment('issued_units', $bloodRequest->required_units);

            // Create Issue Record
            $issue = BloodIssue::create([
                'issue_number'     => $issueNumber,
                'patient_id'       => $bloodRequest->patient_id,
                'blood_request_id' => $bloodRequest->id,
                'blood_group'      => $bloodRequest->blood_group,
                'units_issued'     => $bloodRequest->required_units,
                'issue_date'       => now()->format('Y-m-d'),
                'issued_by_id'     => Auth::id(),
                'billing_status'   => $request->billing_status,
                'notes'            => $request->notes,
            ]);

            // Update Request Status to Completed
            $bloodRequest->update(['status' => 'completed']);

            // Auto-Billing Integration
            if ($request->billing_status === 'billed' && $totalCost > 0) {
                $items = [
                    [
                        'name'   => "Blood issue: {$bloodRequest->blood_group} ({$bloodRequest->required_units} bags)",
                        'amount' => $totalCost,
                    ]
                ];
                $notes = json_encode([
                    'items'     => $items,
                    'raw_notes' => "Auto-billed from Blood Bank Issue #{$issueNumber} for Request #{$bloodRequest->request_number}."
                ]);

                $bill = Bill::create([
                    'patient_id'     => $bloodRequest->patient_id,
                    'bill_number'    => Bill::generateBillNumber(),
                    'bill_date'      => date('Y-m-d'),
                    'amount'         => $totalCost,
                    'discount'       => 0,
                    'tax'            => 0,
                    'total'          => $totalCost,
                    'paid_amount'    => 0,
                    'payment_status' => 'pending',
                    'notes'          => $notes,
                ]);

                $issue->update(['bill_id' => $bill->id]);
            }

            AuditLog::create([
                'user_id' => Auth::id(),
                'event_type' => 'blood_request_complete',
                'module' => 'Blood Bank',
                'description' => "Completed blood request {$bloodRequest->request_number}. Issued {$bloodRequest->required_units} units of {$bloodRequest->blood_group} to patient. Billing Status: {$request->billing_status}.",
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);
        });

        return redirect()->route('blood_requests.show', $bloodRequest)->with('success', 'Blood units successfully issued to patient and invoice generated.');
    }

    public function destroy(BloodRequest $request)
    {
        DB::transaction(function () use ($request) {
            // Release reserved stock if request is deleted during approved state
            if ($request->status === 'approved') {
                BloodInventory::releaseReserved($request->blood_group, $request->required_units);
            }
            $num = $request->request_number;
            $request->delete();

            AuditLog::create([
                'user_id' => Auth::id(),
                'event_type' => 'blood_request_delete',
                'module' => 'Blood Bank',
                'description' => "Deleted blood request: {$num}.",
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
            ]);
        });

        return redirect()->route('blood_requests.index')->with('success', 'Blood request deleted successfully.');
    }
}
