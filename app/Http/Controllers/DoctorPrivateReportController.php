<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\Staff;
use App\Models\User;
use Carbon\Carbon;

class DoctorPrivateReportController extends Controller
{
    public function __construct()
    {
        // Controller-level enforcement for My Performance & Financials (Level 1 + Level 2).
        // RoleMiddleware at the route level already enforces the same permissions;
        // this guard is the defence-in-depth layer.
        $this->middleware(function ($request, $next) {
            $user = auth()->user();
            if (!$user) {
                return redirect()->route('login');
            }
            if (method_exists($user, 'isRootAdmin') && $user->isRootAdmin()) {
                return $next($request);
            }
            $routeName = $request->route()?->getName();
            if ($routeName === 'doctor.my_report.export') {
                // Export requires either the explicit export permission or at minimum view
                if (!$user->hasPermission('doctor_my_report.export') && !$user->hasPermission('doctor_my_report.view')) {
                    abort(403, 'You do not have permission to export this report.');
                }
            } else {
                if (!$user->hasPermission('doctor_my_report.view')) {
                    abort(403, 'You do not have permission to view this report.');
                }
            }
            return $next($request);
        });
    }

    /**
     * Resolve date range from request.
     */
    private function resolveDates(Request $request): array
    {
        $period = $request->input('period', 'month');
        $today  = Carbon::today();

        return match ($period) {
            'today'  => [$today->toDateString(), $today->toDateString()],
            'week'   => [$today->startOfWeek()->toDateString(), Carbon::today()->endOfWeek()->toDateString()],
            'year'   => [$today->startOfYear()->toDateString(), $today->endOfYear()->toDateString()],
            'custom' => [
                $request->input('date_from', $today->startOfMonth()->toDateString()) ?: $today->startOfMonth()->toDateString(),
                $request->input('date_to', Carbon::today()->endOfMonth()->toDateString()) ?: Carbon::today()->endOfMonth()->toDateString(),
            ],
            default  => [$today->startOfMonth()->toDateString(), Carbon::today()->endOfMonth()->toDateString()],
        };
    }

    /**
     * Resolve authoritative doctor Staff record for the authenticated user.
     * Enforces strict server-side scoping and prevents client-side tampering.
     */
    public function resolveDoctorStaff(Request $request): ?Staff
    {
        $user = auth()->user();
        if (!$user) {
            abort(401);
        }

        // 1. Normal Doctor: strictly locked to own staff ID (ignores any ?doctor_id parameter)
        if ($user->isDoctor() && !$user->isRootAdmin() && !$user->isAdmin()) {
            return Staff::where('user_id', $user->id)->first();
        }

        // 2. Administrators: Root Admin, Super Admin, Admin can inspect any active doctor
        if ($user->isRootAdmin() || $user->isAdmin()) {
            $doctorSlugs = \App\Models\Role::slugsForSystemRole('doctor');
            $doctorScope = function ($q) use ($doctorSlugs) {
                $q->where('designation', 'Doctor')
                  ->orWhere('designation', 'Consultant')
                  ->orWhere('designation', 'Specialist')
                  ->orWhereHas('user', fn($uq) => $uq->whereIn('role', $doctorSlugs));
            };

            if ($request->filled('doctor_id')) {
                $requested = Staff::where($doctorScope)
                                  ->find((int) $request->input('doctor_id'));
                if ($requested) {
                    return $requested;
                }
            }

            // Default to admin's own staff record if doctor, otherwise first active doctor
            $selfStaff = Staff::where('user_id', $user->id)
                              ->where($doctorScope)
                              ->first();

            return $selfStaff ?: Staff::where($doctorScope)->where('status', 1)->first();
        }

        // 3. Unauthorized roles (Nurse, Receptionist, Pharmacist, Lab Tech, Patient, etc.)
        abort(403, 'You do not have permission to view doctor performance reports.');
    }

    /**
     * Main Doctor Private Report view.
     */
    public function index(Request $request)
    {
        [$dateFrom, $dateTo] = $this->resolveDates($request);
        $period = $request->input('period', 'month');

        $doctor = $this->resolveDoctorStaff($request);
        $user = auth()->user();
        $isAdmin = ($user->isRootAdmin() || $user->isAdmin());

        // Load active doctors list ONLY for administrator selector dropdown
        $doctorSlugs = \App\Models\Role::slugsForSystemRole('doctor');
        $allDoctors = $isAdmin
            ? Staff::where(function ($q) use ($doctorSlugs) {
                    $q->where('designation', 'Doctor')
                      ->orWhere('designation', 'Consultant')
                      ->orWhere('designation', 'Specialist')
                      ->orWhereHas('user', fn($uq) => $uq->whereIn('role', $doctorSlugs));
                })
                ->where('status', 1)
                ->orderBy('first_name')
                ->with('department')
                ->get()
            : collect();

        $data = $this->buildReportData($doctor, $dateFrom, $dateTo);

        return view('doctor_reports.my_report', array_merge([
            'doctor'      => $doctor,
            'isAdmin'     => $isAdmin,
            'allDoctors'  => $allDoctors,
            'dateFrom'    => $dateFrom,
            'dateTo'      => $dateTo,
            'period'      => $period,
        ], $data));
    }

    /**
     * Print / Export view for the private doctor report.
     */
    public function export(Request $request)
    {
        [$dateFrom, $dateTo] = $this->resolveDates($request);
        $period = $request->input('period', 'month');

        $doctor = $this->resolveDoctorStaff($request);
        $data = $this->buildReportData($doctor, $dateFrom, $dateTo);

        return view('doctor_reports.export', array_merge([
            'doctor'   => $doctor,
            'dateFrom' => $dateFrom,
            'dateTo'   => $dateTo,
            'period'   => $period,
        ], $data));
    }

    /**
     * Build all clinical and Model B financial data for the selected doctor.
     */
    public function buildReportData(?Staff $doctor, string $dateFrom, string $dateTo): array
    {
        if (!$doctor) {
            return [
                'hasDoctorProfile'           => false,
                'appointments'               => collect(),
                'admissions'                 => collect(),
                'labReports'                 => collect(),
                'radiologyRequests'          => collect(),
                'prescriptions'              => collect(),
                'operations'                 => collect(),
                'uniquePatientsCount'        => 0,
                'completedConsultationsCount'=> 0,
                'totalConsultationsCount'    => 0,
                'consultationStatusCounts'   => [],
                'consultationBilled'         => 0.0,
                'consultationPaid'           => 0.0,
                'consultationOutstanding'    => 0.0,
                'labCount'                   => 0,
                'labReferralValue'           => 0.0,
                'radCount'                   => 0,
                'radReferralValue'           => 0.0,
                'diagnosticReferralValue'    => 0.0,
                'totalAdmissionsCount'       => 0,
                'activeAdmissionsCount'      => 0,
                'dischargedAdmissionsCount'  => 0,
                'prescriptionsCount'         => 0,
                'surgeriesCount'             => 0,
            ];
        }

        $sid = $doctor->id;

        // 1. Appointments & Direct Consultation Billing
        $appointments = DB::table('appointments as a')
            ->join('patients as p', 'a.patient_id', '=', 'p.id')
            ->leftJoin('bills as b', 'b.appointment_id', '=', 'a.id')
            ->where('a.staff_id', $sid)
            ->whereBetween('a.appointment_date', [$dateFrom, $dateTo])
            ->select(
                'a.id as appointment_id', 'a.appointment_date', 'a.status as apt_status',
                'a.token_card_no', 'a.card_fee', 'p.id as patient_id',
                DB::raw("CONCAT(p.first_name, ' ', p.last_name) as patient_name"),
                'b.id as bill_id', 'b.bill_number', 'b.total as bill_total',
                'b.paid_amount', 'b.payment_status'
            )
            ->orderByDesc('a.appointment_date')
            ->orderByDesc('a.id')
            ->get();

        // Financials: Model B (Direct Consultation Attribution)
        $activeApts = $appointments->where('apt_status', '!=', 'cancelled');
        
        $consultationBilled = 0.0;
        $consultationPaid   = 0.0;

        foreach ($activeApts as $apt) {
            $fee = $apt->bill_total !== null ? (float) $apt->bill_total : (float) $apt->card_fee;
            $paid = $apt->paid_amount !== null ? (float) $apt->paid_amount : 0.0;
            $consultationBilled += $fee;
            $consultationPaid += $paid;
        }

        $consultationOutstanding = max(0.0, $consultationBilled - $consultationPaid);

        // Consultation Counts & Statuses
        $completedConsultationsCount = $appointments->where('apt_status', 'completed')->count();
        $totalConsultationsCount     = $activeApts->count();
        $consultationStatusCounts    = [
            'completed'   => $appointments->where('apt_status', 'completed')->count(),
            'in_progress' => $appointments->where('apt_status', 'in_progress')->count(),
            'confirmed'   => $appointments->where('apt_status', 'confirmed')->count(),
            'pending'     => $appointments->where('apt_status', 'pending')->count(),
            'cancelled'   => $appointments->where('apt_status', 'cancelled')->count(),
        ];

        // 2. IPD Inpatient Admissions
        $admissions = DB::table('admissions as adm')
            ->join('patients as p', 'adm.patient_id', '=', 'p.id')
            ->leftJoin('wards as w', 'adm.ward_id', '=', 'w.id')
            ->leftJoin('beds as bd', 'adm.bed_id', '=', 'bd.id')
            ->where('adm.staff_id', $sid)
            ->whereBetween('adm.admission_date', [$dateFrom, $dateTo])
            ->select(
                'adm.id as admission_id', 'adm.admission_date', 'adm.actual_discharge_date',
                'adm.status as adm_status', 'p.id as patient_id',
                DB::raw("CONCAT(p.first_name, ' ', p.last_name) as patient_name"),
                'w.name as ward_name', 'bd.bed_number'
            )
            ->orderByDesc('adm.admission_date')
            ->orderByDesc('adm.id')
            ->get();

        $totalAdmissionsCount      = $admissions->count();
        $activeAdmissionsCount     = $admissions->whereIn('adm_status', ['admitted', 'under_treatment', 'critical', 'stable'])->count();
        $dischargedAdmissionsCount = $admissions->where('adm_status', 'discharged')->count();

        // 3. Diagnostic Referrals: Lab Reports
        $labReports = DB::table('lab_reports as lr')
            ->join('lab_tests as lt', 'lr.lab_test_id', '=', 'lt.id')
            ->join('patients as p', 'lr.patient_id', '=', 'p.id')
            ->where('lr.staff_id', $sid)
            ->whereBetween('lr.test_date', [$dateFrom, $dateTo])
            ->select(
                'lr.id as lab_id', 'lr.test_date', 'lr.status',
                'lt.name as test_name', 'lt.cost as test_cost',
                'p.id as patient_id',
                DB::raw("CONCAT(p.first_name, ' ', p.last_name) as patient_name")
            )
            ->orderByDesc('lr.test_date')
            ->get();

        $labCount         = $labReports->count();
        $labReferralValue = (float) $labReports->sum('test_cost');

        // 4. Diagnostic Referrals: Radiology Requests
        $radiologyRequests = DB::table('radiology_requests as rr')
            ->join('patients as p', 'rr.patient_id', '=', 'p.id')
            ->where('rr.staff_id', $sid)
            ->where('rr.status', '!=', 'cancelled')
            ->whereBetween('rr.request_date', [$dateFrom, $dateTo])
            ->select(
                'rr.id as rad_id', 'rr.request_date', 'rr.service_name', 'rr.cost',
                'rr.status', 'p.id as patient_id',
                DB::raw("CONCAT(p.first_name, ' ', p.last_name) as patient_name")
            )
            ->orderByDesc('rr.request_date')
            ->get();

        $radCount         = $radiologyRequests->count();
        $radReferralValue = (float) $radiologyRequests->sum('cost');

        $diagnosticReferralValue = $labReferralValue + $radReferralValue;

        // 5. Prescriptions
        $prescriptions = DB::table('prescriptions as pr')
            ->join('patients as p', 'pr.patient_id', '=', 'p.id')
            ->where('pr.staff_id', $sid)
            ->where('pr.status', '!=', 'cancelled')
            ->whereBetween('pr.prescribed_date', [$dateFrom, $dateTo])
            ->select(
                'pr.id', 'pr.prescription_number', 'pr.prescribed_date', 'pr.status',
                'pr.medicines', 'p.id as patient_id',
                DB::raw("CONCAT(p.first_name, ' ', p.last_name) as patient_name")
            )
            ->orderByDesc('pr.prescribed_date')
            ->get();

        $prescriptionsCount = $prescriptions->count();

        // 6. Surgeries / Procedures
        $operations = DB::table('operations as op')
            ->join('patients as p', 'op.patient_id', '=', 'p.id')
            ->where('op.surgeon_id', $sid)
            ->where('op.status', '!=', 'cancelled')
            ->whereBetween('op.operation_date', [$dateFrom . ' 00:00:00', $dateTo . ' 23:59:59'])
            ->select(
                'op.id', 'op.operation_date', 'op.status',
                'p.id as patient_id',
                DB::raw("CONCAT(p.first_name, ' ', p.last_name) as patient_name")
            )
            ->orderByDesc('op.operation_date')
            ->get();

        $surgeriesCount = $operations->where('status', 'completed')->count();

        // 7. Unique Patients Seen (Distinct patient IDs from active encounters)
        $uniquePatientIds = collect()
            ->concat($activeApts->pluck('patient_id'))
            ->concat($admissions->pluck('patient_id'))
            ->concat($operations->pluck('patient_id'))
            ->unique();

        $uniquePatientsCount = $uniquePatientIds->count();

        return [
            'hasDoctorProfile'           => true,
            'appointments'               => $appointments,
            'admissions'                 => $admissions,
            'labReports'                 => $labReports,
            'radiologyRequests'          => $radiologyRequests,
            'prescriptions'              => $prescriptions,
            'operations'                 => $operations,
            'uniquePatientsCount'        => $uniquePatientsCount,
            'completedConsultationsCount'=> $completedConsultationsCount,
            'totalConsultationsCount'    => $totalConsultationsCount,
            'consultationStatusCounts'   => $consultationStatusCounts,
            'consultationBilled'         => $consultationBilled,
            'consultationPaid'           => $consultationPaid,
            'consultationOutstanding'    => $consultationOutstanding,
            'labCount'                   => $labCount,
            'labReferralValue'           => $labReferralValue,
            'radCount'                   => $radCount,
            'radReferralValue'           => $radReferralValue,
            'diagnosticReferralValue'    => $diagnosticReferralValue,
            'totalAdmissionsCount'       => $totalAdmissionsCount,
            'activeAdmissionsCount'      => $activeAdmissionsCount,
            'dischargedAdmissionsCount'  => $dischargedAdmissionsCount,
            'prescriptionsCount'         => $prescriptionsCount,
            'surgeriesCount'             => $surgeriesCount,
        ];
    }
}