<?php

namespace App\Http\Controllers;

use App\Models\Patient;
use App\Models\Ambulance;
use App\Models\AmbulanceDriver;
use App\Models\AmbulanceRequest;
use App\Models\AmbulanceTrip;
use App\Models\Bill;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class AmbulanceRequestController extends Controller
{
    public function index()
    {
        $requests   = AmbulanceRequest::with(['patient', 'ambulance', 'driver', 'trip'])->latest()->get();
        $patients   = Patient::orderBy('first_name')->get();
        $ambulances = Ambulance::where('status', 'available')->orderBy('vehicle_number')->get();
        $drivers    = AmbulanceDriver::where('status', 'active')->orderBy('name')->get();
        return view('ambulance.requests.index', compact('requests', 'patients', 'ambulances', 'drivers'));
    }

    public function create()
    {
        $patients   = Patient::orderBy('first_name')->get();
        $ambulances = Ambulance::where('status', 'available')->orderBy('vehicle_number')->get();
        $drivers    = AmbulanceDriver::where('status', 'active')->orderBy('name')->get();
        return view('ambulance.requests.create', compact('patients', 'ambulances', 'drivers'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'patient_id'       => 'nullable|exists:patients,id',
            'patient_name'     => 'required_without:patient_id|nullable|string|max:255',
            'pickup_location'  => 'required|string|max:255',
            'destination'      => 'required|string|max:255',
            'emergency_level'  => 'required|in:low,medium,high,critical',
            'ambulance_id'     => 'nullable|exists:ambulances,id',
            'driver_id'        => 'nullable|exists:ambulance_drivers,id',
            'request_date'     => 'required|date',
            'request_time'     => 'required',
        ]);

        $status = 'pending';
        if ($request->ambulance_id && $request->driver_id) {
            $status = 'assigned';
        }

        DB::transaction(function () use ($request, $status) {
            $ambRequest = AmbulanceRequest::create([
                'request_number'   => AmbulanceRequest::generateRequestNumber(),
                'patient_id'       => $request->patient_id ?: null,
                'patient_name'     => $request->patient_id ? null : $request->patient_name,
                'pickup_location'  => $request->pickup_location,
                'destination'      => $request->destination,
                'emergency_level'  => $request->emergency_level,
                'ambulance_id'     => $request->ambulance_id ?: null,
                'driver_id'        => $request->driver_id ?: null,
                'requested_by_id'  => Auth::id(),
                'request_date'     => $request->request_date,
                'request_time'     => $request->request_time,
                'status'           => $status,
            ]);

            // If ambulance is assigned, set vehicle status to on_duty
            if ($request->ambulance_id) {
                Ambulance::find($request->ambulance_id)->update(['status' => 'on_duty']);
            }

            AuditLog::create([
                'user_id' => Auth::id(),
                'event_type' => 'ambulance_request_create',
                'module' => 'Ambulance',
                'description' => "Logged dispatch request {$ambRequest->request_number} to {$request->destination} (Triage: {$request->emergency_level}).",
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);
        });

        return redirect()->route('ambulance_requests.index')->with('success', 'Ambulance request logged successfully.');
    }

    public function show(AmbulanceRequest $request)
    {
        $request->load(['patient', 'ambulance', 'driver', 'requestedBy', 'trip.bill']);
        $allAmbulances = Ambulance::orderBy('vehicle_number')->get();
        $allDrivers    = AmbulanceDriver::where('status', 'active')->orderBy('name')->get();
        return view('ambulance.requests.show', compact('request', 'allAmbulances', 'allDrivers'));
    }

    public function edit(AmbulanceRequest $request)
    {
        $patients   = Patient::orderBy('first_name')->get();
        $ambulances = Ambulance::orderBy('vehicle_number')->get();
        $drivers    = AmbulanceDriver::where('status', 'active')->orderBy('name')->get();
        return view('ambulance.requests.edit', compact('request', 'patients', 'ambulances', 'drivers'));
    }

    public function update(Request $request, AmbulanceRequest $ambRequest)
    {
        $request->validate([
            'patient_id'       => 'nullable|exists:patients,id',
            'patient_name'     => 'required_without:patient_id|nullable|string|max:255',
            'pickup_location'  => 'required|string|max:255',
            'destination'      => 'required|string|max:255',
            'emergency_level'  => 'required|in:low,medium,high,critical',
            'ambulance_id'     => 'nullable|exists:ambulances,id',
            'driver_id'        => 'nullable|exists:ambulance_drivers,id',
            'status'           => 'required|in:pending,assigned,on_route,arrived,completed,cancelled',
        ]);

        $oldStatus = $ambRequest->status;
        $oldVehicleId = $ambRequest->ambulance_id;
        $newVehicleId = $request->ambulance_id;

        DB::transaction(function () use ($request, $ambRequest, $oldStatus, $oldVehicleId, $newVehicleId) {
            $ambRequest->update([
                'patient_id'       => $request->patient_id ?: null,
                'patient_name'     => $request->patient_id ? null : $request->patient_name,
                'pickup_location'  => $request->pickup_location,
                'destination'      => $request->destination,
                'emergency_level'  => $request->emergency_level,
                'ambulance_id'     => $request->ambulance_id ?: null,
                'driver_id'        => $request->driver_id ?: null,
                'status'           => $request->status,
            ]);

            // Adjust ambulance status
            if ($oldVehicleId != $newVehicleId) {
                // Return old vehicle to available
                if ($oldVehicleId) {
                    Ambulance::find($oldVehicleId)->update(['status' => 'available']);
                }
                // Mark new vehicle as on_duty
                if ($newVehicleId) {
                    Ambulance::find($newVehicleId)->update(['status' => 'on_duty']);
                }
            }

            // If status is updated to completed or cancelled, make vehicle available
            if (in_array($request->status, ['completed', 'cancelled'])) {
                if ($newVehicleId) {
                    Ambulance::find($newVehicleId)->update(['status' => 'available']);
                }
            }

            AuditLog::create([
                'user_id' => Auth::id(),
                'event_type' => 'ambulance_request_update',
                'module' => 'Ambulance',
                'description' => "Updated request status for {$ambRequest->request_number} to {$request->status}.",
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);
        });

        return redirect()->route('ambulance_requests.show', $ambRequest)->with('success', 'Ambulance request updated successfully.');
    }

    public function complete(Request $request, AmbulanceRequest $ambRequest)
    {
        if ($ambRequest->status === 'completed' || $ambRequest->status === 'cancelled') {
            return redirect()->back()->with('error', 'Request already processed.');
        }

        if (!$ambRequest->ambulance_id || !$ambRequest->driver_id) {
            return redirect()->back()->with('error', 'Cannot complete trip: An ambulance and driver must be assigned to this request before it can be completed. Please update the request to assign them first.');
        }

        $request->validate([
            'pickup_time'     => 'required|date_format:Y-m-d\TH:i',
            'arrival_time'    => 'required|date_format:Y-m-d\TH:i|after_or_equal:pickup_time',
            'completion_time' => 'required|date_format:Y-m-d\TH:i|after_or_equal:arrival_time',
            'distance'        => 'required|numeric|min:0.1',
            'charges'         => 'required|numeric|min:0',
            'payment_status'  => 'required|in:unpaid,paid',
            'notes'           => 'nullable|string|max:500',
        ]);

        $tripNumber = AmbulanceTrip::generateTripNumber();

        DB::transaction(function () use ($request, $ambRequest, $tripNumber) {
            // Update request status
            $ambRequest->update(['status' => 'completed']);

            // Free ambulance vehicle
            if ($ambRequest->ambulance_id) {
                Ambulance::find($ambRequest->ambulance_id)->update(['status' => 'available']);
            }

            // Create Trip Record
            $trip = AmbulanceTrip::create([
                'trip_number'          => $tripNumber,
                'ambulance_request_id' => $ambRequest->id,
                'patient_id'           => $ambRequest->patient_id,
                'patient_name'         => $ambRequest->patient_name ?: ($ambRequest->patient ? $ambRequest->patient->first_name . ' ' . $ambRequest->patient->last_name : 'N/A'),
                'ambulance_id'         => $ambRequest->ambulance_id,
                'driver_id'            => $ambRequest->driver_id,
                'pickup_time'          => $request->pickup_time,
                'arrival_time'         => $request->arrival_time,
                'completion_time'      => $request->completion_time,
                'distance'             => $request->distance,
                'charges'              => $request->charges,
                'payment_status'       => $request->payment_status,
                'notes'                => $request->notes,
            ]);

            // Auto-Billing Integration if patient is registered
            if ($ambRequest->patient_id && $request->charges > 0) {
                $items = [
                    [
                        'name'   => "Ambulance Trip #{$tripNumber} (Distance: {$request->distance} km, from {$ambRequest->pickup_location} to {$ambRequest->destination})",
                        'amount' => $request->charges,
                    ]
                ];
                $notes = json_encode([
                    'items'     => $items,
                    'raw_notes' => "Auto-billed from Ambulance Dispatch Trip #{$tripNumber}."
                ]);

                $bill = Bill::create([
                    'patient_id'     => $ambRequest->patient_id,
                    'bill_number'    => Bill::generateBillNumber(),
                    'bill_date'      => date('Y-m-d'),
                    'amount'         => $request->charges,
                    'discount'       => 0,
                    'tax'            => 0,
                    'total'          => $request->charges,
                    'paid_amount'    => $request->payment_status === 'paid' ? $request->charges : 0,
                    'payment_status' => $request->payment_status === 'paid' ? 'paid' : 'pending',
                    'notes'          => $notes,
                ]);

                $trip->update(['bill_id' => $bill->id]);
            }

            AuditLog::create([
                'user_id' => Auth::id(),
                'event_type' => 'ambulance_trip_complete',
                'module' => 'Ambulance',
                'description' => "Completed ambulance trip {$tripNumber} for request {$ambRequest->request_number}. Distance: {$request->distance} km, Charges: \${$request->charges}.",
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);
        });

        return redirect()->route('ambulance_requests.show', $ambRequest)->with('success', 'Dispatch completed. Ambulance trip record logged and invoice generated.');
    }

    public function destroy(AmbulanceRequest $request)
    {
        DB::transaction(function () use ($request) {
            // Free ambulance if delete happens while assigned
            if (in_array($request->status, ['assigned', 'on_route', 'arrived'])) {
                if ($request->ambulance_id) {
                    Ambulance::find($request->ambulance_id)->update(['status' => 'available']);
                }
            }
            $num = $request->request_number;
            $request->delete();

            AuditLog::create([
                'user_id' => Auth::id(),
                'event_type' => 'ambulance_request_delete',
                'module' => 'Ambulance',
                'description' => "Deleted ambulance dispatch request: {$num}.",
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
            ]);
        });

        return redirect()->route('ambulance_requests.index')->with('success', 'Ambulance request deleted successfully.');
    }
}
