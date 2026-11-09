<?php

namespace App\Http\Controllers;

use App\Models\Ambulance;
use App\Models\AmbulanceDriver;
use App\Models\AmbulanceRequest;
use App\Models\AmbulanceTrip;
use App\Models\AmbulanceMaintenance;
use App\Models\AmbulanceFuelLog;
use App\Models\AuditLog;
use App\Services\IdReuseService;
use Illuminate\Http\Request;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class AmbulanceController extends Controller
{
    public function dashboard()
    {
        $stats = [
            'total_ambulances'   => Ambulance::count(),
            'available'          => Ambulance::where('status', 'available')->count(),
            'on_duty'            => Ambulance::where('status', 'on_duty')->count(),
            'under_maintenance'  => Ambulance::where('status', 'maintenance')->count(),
            'completed_trips'    => AmbulanceTrip::count(),
            'emergency_calls'    => AmbulanceRequest::whereIn('emergency_level', ['high', 'critical'])->count(),
        ];

        $recent_requests = AmbulanceRequest::with(['patient', 'ambulance', 'driver'])->latest()->limit(5)->get();
        $recent_trips    = AmbulanceTrip::with(['patient', 'ambulance', 'driver'])->latest()->limit(5)->get();

        return view('ambulance.dashboard', compact('stats', 'recent_requests', 'recent_trips'));
    }

    public function index()
    {
        $ambulances = Ambulance::with('driver')->get();
        return view('ambulance.vehicles.index', compact('ambulances'));
    }

    public function create()
    {
        $drivers = AmbulanceDriver::where('status', 'active')->get();
        return view('ambulance.vehicles.create', compact('drivers'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'vehicle_number'      => 'required|string|unique:ambulances,vehicle_number|max:50',
            'registration_number' => 'nullable|string|max:100',
            'vehicle_type'        => 'required|string|max:100',
            'model'               => 'required|string|max:100',
            'brand'               => 'required|string|max:100',
            'year'                => 'nullable|integer|min:1900|max:'.(date('Y')+1),
            'driver_id'           => 'nullable|exists:ambulance_drivers,id',
            'capacity'            => 'nullable|integer|min:1',
            'fuel_type'           => 'required|string|in:Diesel,Petrol,Hybrid,Electric',
            'insurance_number'    => 'nullable|string|max:100',
            'registration_expiry' => 'nullable|date',
            'service_due_date'    => 'nullable|date',
            'status'              => 'required|in:available,on_duty,maintenance,inactive',
            'notes'               => 'nullable|string',
        ]);

        $ambulance = app(IdReuseService::class)->create(\App\Models\Ambulance::class, [
            'vehicle_number'      => $request->vehicle_number,
            'registration_number' => $request->registration_number,
            'vehicle_type'        => $request->vehicle_type,
            'model'               => $request->model,
            'brand'               => $request->brand,
            'year'                => $request->year,
            'driver_id'           => $request->driver_id,
            'capacity'            => $request->capacity,
            'fuel_type'           => $request->fuel_type,
            'insurance_number'    => $request->insurance_number,
            'registration_expiry' => $request->registration_expiry,
            'service_due_date'    => $request->service_due_date,
            'status'              => $request->status,
            'notes'               => $request->notes,
        ], 'Ambulance created');

        AuditLog::create([
            'user_id' => Auth::id(),
            'event_type' => 'ambulance_create',
            'module' => 'Ambulance',
            'description' => "Added new ambulance: {$ambulance->vehicle_number} ({$ambulance->brand} {$ambulance->model}).",
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return redirect()->route('ambulances.index')->with('success', 'Ambulance vehicle registered successfully.');
    }

    public function show(Ambulance $ambulance)
    {
        $ambulance->load(['driver', 'trips.patient', 'maintenances', 'fuelLogs']);
        return view('ambulance.vehicles.show', compact('ambulance'));
    }

    public function edit(Ambulance $ambulance)
    {
        $drivers = AmbulanceDriver::where('status', 'active')->get();
        return view('ambulance.vehicles.edit', compact('ambulance', 'drivers'));
    }

    public function update(Request $request, Ambulance $ambulance)
    {
        $request->validate([
            'vehicle_number'      => 'required|string|max:50|unique:ambulances,vehicle_number,'.$ambulance->id,
            'registration_number' => 'nullable|string|max:100',
            'vehicle_type'        => 'required|string|max:100',
            'model'               => 'required|string|max:100',
            'brand'               => 'required|string|max:100',
            'year'                => 'nullable|integer|min:1900|max:'.(date('Y')+1),
            'driver_id'           => 'nullable|exists:ambulance_drivers,id',
            'capacity'            => 'nullable|integer|min:1',
            'fuel_type'           => 'required|string|in:Diesel,Petrol,Hybrid,Electric',
            'insurance_number'    => 'nullable|string|max:100',
            'registration_expiry' => 'nullable|date',
            'service_due_date'    => 'nullable|date',
            'status'              => 'required|in:available,on_duty,maintenance,inactive',
            'notes'               => 'nullable|string',
        ]);

        $ambulance->update($request->all());

        AuditLog::create([
            'user_id' => Auth::id(),
            'event_type' => 'ambulance_update',
            'module' => 'Ambulance',
            'description' => "Updated ambulance details for: {$ambulance->vehicle_number}.",
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return redirect()->route('ambulances.show', $ambulance)->with('success', 'Ambulance details updated successfully.');
    }

    public function destroy(Ambulance $ambulance)
    {
        return DB::transaction(function () use ($ambulance) {
            $ambulance = Ambulance::where('id', $ambulance->id)->lockForUpdate()->first();

            if (!$ambulance) {
                return redirect()->route('ambulances.index')->with('error', 'Ambulance record not found.');
            }

            if (\DB::table('ambulance_trips')->where('ambulance_id', $ambulance->id)->exists() ||
                \DB::table('ambulance_requests')->where('ambulance_id', $ambulance->id)->exists() ||
                \DB::table('ambulance_maintenances')->where('ambulance_id', $ambulance->id)->exists() ||
                \DB::table('ambulance_fuel_logs')->where('ambulance_id', $ambulance->id)->exists()) {
                return back()->with('error', 'Cannot delete ambulance with existing trip logs, requests, or maintenance records.');
            }

            $num = $ambulance->vehicle_number;
            app(IdReuseService::class)->release($ambulance, 'Ambulance deleted');
            $ambulance->delete();

            AuditLog::create([
                'user_id'    => Auth::id(),
                'event_type' => 'ambulance_delete',
                'module'     => 'Ambulance',
                'description'=> "Deleted ambulance vehicle record: {$num}.",
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
            ]);

            return redirect()->route('ambulances.index')->with('success', 'Ambulance record deleted.');
        });
    }

    public function maintenanceIndex()
    {
        $maintenances = AmbulanceMaintenance::with('ambulance')->latest()->get();
        $ambulances   = Ambulance::orderBy('vehicle_number')->get();
        return view('ambulance.maintenance', compact('maintenances', 'ambulances'));
    }

    public function maintenanceStore(Request $request)
    {
        $request->validate([
            'ambulance_id'      => 'required|exists:ambulances,id',
            'service_date'      => 'required|date',
            'maintenance_type'  => 'required|string|max:255',
            'cost'              => 'required|numeric|min:0',
            'next_service_date' => 'nullable|date|after:service_date',
            'vendor'            => 'nullable|string|max:255',
            'notes'             => 'nullable|string',
        ]);

        DB::transaction(function () use ($request) {
            AmbulanceMaintenance::create($request->all());
            
            // Set ambulance status to maintenance
            $ambulance = Ambulance::find($request->ambulance_id);
            $ambulance->update([
                'status' => 'maintenance',
                'service_due_date' => $request->next_service_date
            ]);

            AuditLog::create([
                'user_id' => Auth::id(),
                'event_type' => 'ambulance_maintenance',
                'module' => 'Ambulance',
                'description' => "Recorded maintenance for vehicle: {$ambulance->vehicle_number} (Type: {$request->maintenance_type}, Cost: \${$request->cost}).",
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);
        });

        return redirect()->route('ambulance_maintenances.index')->with('success', 'Maintenance record created successfully.');
    }

    public function maintenanceDestroy(AmbulanceMaintenance $maintenance)
    {
        $maintenance->delete();
        return redirect()->route('ambulance_maintenances.index')->with('success', 'Maintenance record removed.');
    }

    public function fuelLogIndex()
    {
        $fuelLogs   = AmbulanceFuelLog::with('ambulance')->latest()->get();
        $ambulances = Ambulance::orderBy('vehicle_number')->get();
        return view('ambulance.fuel_logs', compact('fuelLogs', 'ambulances'));
    }

    public function fuelLogStore(Request $request)
    {
        $request->validate([
            'ambulance_id'     => 'required|exists:ambulances,id',
            'fuel_amount'      => 'required|numeric|min:0.1',
            'cost'             => 'required|numeric|min:0',
            'date'             => 'required|date',
            'odometer_reading' => 'nullable|integer|min:0',
        ]);

        AmbulanceFuelLog::create($request->all());

        return redirect()->route('ambulance_fuel_logs.index')->with('success', 'Fuel purchase logged successfully.');
    }

    public function fuelLogDestroy(AmbulanceFuelLog $fuelLog)
    {
        $fuelLog->delete();
        return redirect()->route('ambulance_fuel_logs.index')->with('success', 'Fuel log entry removed.');
    }

    public function reports(Request $request)
    {
        $type = $request->get('type', 'trips');
        $start_date = $request->get('start_date', Carbon::today()->subMonth()->format('Y-m-d'));
        $end_date = $request->get('end_date', Carbon::today()->format('Y-m-d'));

        $data = collect();

        if ($type === 'trips') {
            $data = AmbulanceTrip::with(['patient', 'ambulance', 'driver'])
                ->whereBetween('pickup_time', [$start_date . ' 00:00:00', $end_date . ' 23:59:59'])
                ->latest()
                ->get();
        } elseif ($type === 'revenue') {
            $data = AmbulanceTrip::with(['patient', 'ambulance', 'driver'])
                ->where('payment_status', 'paid')
                ->whereBetween('completion_time', [$start_date . ' 00:00:00', $end_date . ' 23:59:59'])
                ->get();
        } elseif ($type === 'usage') {
            // Group trip distances by vehicle
            $data = AmbulanceTrip::select('ambulance_id', DB::raw('SUM(distance) as total_distance'), DB::raw('COUNT(id) as total_trips'))
                ->with('ambulance')
                ->whereBetween('pickup_time', [$start_date . ' 00:00:00', $end_date . ' 23:59:59'])
                ->groupBy('ambulance_id')
                ->get();
        } elseif ($type === 'drivers') {
            // Group trip counts by driver
            $data = AmbulanceTrip::select('driver_id', DB::raw('COUNT(id) as total_trips'), DB::raw('SUM(charges) as total_revenue'))
                ->with('driver')
                ->whereBetween('pickup_time', [$start_date . ' 00:00:00', $end_date . ' 23:59:59'])
                ->groupBy('driver_id')
                ->get();
        } elseif ($type === 'maintenance') {
            $data = AmbulanceMaintenance::with('ambulance')
                ->whereBetween('service_date', [$start_date, $end_date])
                ->get();
        } elseif ($type === 'fuel') {
            $data = AmbulanceFuelLog::with('ambulance')
                ->whereBetween('date', [$start_date, $end_date])
                ->get();
        }

        return view('ambulance.reports', compact('type', 'start_date', 'end_date', 'data'));
    }
}
