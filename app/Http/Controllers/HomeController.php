<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Patient;
use App\Models\Staff;
use App\Models\Appointment;
use App\Models\Bill;
use App\Models\Ward;
use App\Models\Medicine;
use App\Models\Admission;
use App\Models\Bed;
use Carbon\Carbon;

class HomeController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    protected function getDoctorStaffId(): ?int
    {
        if (auth()->check() && auth()->user()->isDoctor() && !auth()->user()->isAdmin()) {
            $staff = Staff::where('user_id', auth()->id())->first();
            return $staff ? (int) $staff->id : -1; // -1 represents a doctor with no staff record
        }
        return null;
    }

    protected function buildStats(?int $doctorStaffId = null): array
    {
        if ($doctorStaffId !== null) {
            // Scoped queries for Doctor
            $totalPatients = Patient::where(function ($query) use ($doctorStaffId) {
                $query->whereHas('appointments', fn($q) => $q->where('staff_id', $doctorStaffId))
                      ->orWhereHas('admissions', fn($q) => $q->where('staff_id', $doctorStaffId))
                      ->orWhereHas('prescriptions', fn($q) => $q->where('staff_id', $doctorStaffId))
                      ->orWhereHas('emergencyCases', fn($q) => $q->where('staff_id', $doctorStaffId))
                      ->orWhereHas('operations', fn($q) => $q->where('surgeon_id', $doctorStaffId));
            })->count();

            return [
                // OPD Stats (Doctor Scoped)
                'total_patients'       => $totalPatients,
                'total_doctors'        => Staff::where('designation', 'Doctor')->where('status', 1)->count(),
                'total_staff'          => Staff::where('status', 1)->count(),
                'today_appointments'   => Appointment::where('staff_id', $doctorStaffId)->whereDate('appointment_date', Carbon::today())->count(),
                'pending_appointments' => Appointment::where('staff_id', $doctorStaffId)->where('status', 'pending')->count(),
                'total_revenue'        => app(\App\Services\FinancialBalanceService::class)->getBillIncome(),
                'pending_bills'        => Bill::whereColumn('paid_amount', '<', 'total')->whereNotIn('payment_status', ['rejected', 'cancelled', 'paid'])->count(),
                'available_beds'       => Bed::where('status', 'available')->count(),
                'low_stock_medicines'  => Medicine::where('stock', '<=', 10)->where('status', 1)->count(),

                // IPD Stats (Doctor Scoped)
                'admitted_patients'    => Admission::where('staff_id', $doctorStaffId)->whereNotIn('status', ['discharged'])->count(),
                'critical_patients'    => Admission::where('staff_id', $doctorStaffId)->where('status', 'critical')->count(),
                'discharged_today'     => Admission::where('staff_id', $doctorStaffId)->whereDate('actual_discharge_date', Carbon::today())->where('status', 'discharged')->count(),
                'occupied_beds'        => Bed::where('status', 'occupied')->count(),
                'total_beds'           => Bed::count(),
            ];
        }

        // Global Stats (Admin / Root Admin / Unrestricted Management)
        return [
            'total_patients'       => Patient::count(),
            'total_doctors'        => Staff::where('designation', 'Doctor')->where('status', 1)->count(),
            'total_staff'          => Staff::where('status', 1)->count(),
            'today_appointments'   => Appointment::whereDate('appointment_date', Carbon::today())->count(),
            'pending_appointments' => Appointment::where('status', 'pending')->count(),
            'total_revenue'        => app(\App\Services\FinancialBalanceService::class)->getBillIncome(),
            'pending_bills'        => Bill::whereColumn('paid_amount', '<', 'total')->whereNotIn('payment_status', ['rejected', 'cancelled', 'paid'])->count(),
            'available_beds'       => Bed::where('status', 'available')->count(),
            'low_stock_medicines'  => Medicine::where('stock', '<=', 10)->where('status', 1)->count(),

            'admitted_patients'    => Admission::whereNotIn('status', ['discharged'])->count(),
            'critical_patients'    => Admission::where('status', 'critical')->count(),
            'discharged_today'     => Admission::whereDate('actual_discharge_date', Carbon::today())->where('status', 'discharged')->count(),
            'occupied_beds'        => Bed::where('status', 'occupied')->count(),
            'total_beds'           => Bed::count(),
        ];
    }

    public function index()
    {
        $doctorStaffId = $this->getDoctorStaffId();
        $stats = $this->buildStats($doctorStaffId);

        if ($doctorStaffId !== null) {
            // Scoped Recent Records for Doctor
            $recent_patients = Patient::where(function ($query) use ($doctorStaffId) {
                $query->whereHas('appointments', fn($q) => $q->where('staff_id', $doctorStaffId))
                      ->orWhereHas('admissions', fn($q) => $q->where('staff_id', $doctorStaffId))
                      ->orWhereHas('prescriptions', fn($q) => $q->where('staff_id', $doctorStaffId))
                      ->orWhereHas('emergencyCases', fn($q) => $q->where('staff_id', $doctorStaffId))
                      ->orWhereHas('operations', fn($q) => $q->where('surgeon_id', $doctorStaffId));
            })->latest()->limit(6)->get();

            $recent_appointments = Appointment::where('staff_id', $doctorStaffId)
                                              ->with(['patient', 'staff', 'department'])
                                              ->latest()->limit(5)->get();

            $recent_admissions = Admission::where('staff_id', $doctorStaffId)
                                          ->with(['patient', 'ward', 'bed', 'staff'])
                                          ->whereNotIn('status', ['discharged'])
                                          ->latest()->limit(5)->get();
        } else {
            // Unrestricted Recent Records for Admin / Management
            $recent_patients = Patient::latest()->limit(6)->get();

            $recent_appointments = Appointment::with(['patient', 'staff', 'department'])
                                              ->latest()->limit(5)->get();

            $recent_admissions = Admission::with(['patient', 'ward', 'bed', 'staff'])
                                          ->whereNotIn('status', ['discharged'])
                                          ->latest()->limit(5)->get();
        }

        return view('home', compact('stats', 'recent_patients', 'recent_appointments', 'recent_admissions'));
    }

    public function statsJson()
    {
        $doctorStaffId = $this->getDoctorStaffId();
        $stats = $this->buildStats($doctorStaffId);

        return response()->json($stats);
    }
}
