<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\Staff;
use App\Models\Department;
use Carbon\Carbon;

class DoctorAnalyticsController extends Controller
{
    public function __construct()
    {
        // Controller-level safety net — RoleMiddleware already enforces this at the route level
        // but this guard provides defence-in-depth.
        // hasPermission() enforces BOTH Level 1 (sidebar_menus gate) and Level 2 (role permission).
        $this->middleware(function ($request, $next) {
            $user = auth()->user();
            if (!$user) {
                return redirect()->route('login');
            }
            // Root Admin always bypasses
            if (method_exists($user, 'isRootAdmin') && $user->isRootAdmin()) {
                return $next($request);
            }
            $routeName = $request->route()?->getName();
            if ($routeName === 'doctor-analytics.export') {
                if (!$user->hasPermission('doctor_analytics.export')) {
                    abort(403, 'You do not have permission to export Doctor Analytics data.');
                }
            } else {
                if (!$user->hasPermission('doctor_analytics.view')) {
                    abort(403, 'You do not have permission to view Doctor Analytics.');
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
                $request->input('date_from', $today->startOfMonth()->toDateString()),
                $request->input('date_to', Carbon::today()->endOfMonth()->toDateString()),
            ],
            default  => [$today->startOfMonth()->toDateString(), Carbon::today()->endOfMonth()->toDateString()],
        };
    }

    /**
     * Main analytics dashboard.
     */
    public function index(Request $request)
    {
        [$dateFrom, $dateTo] = $this->resolveDates($request);

        // Load filters
        $departments = Department::where('status', 1)->orderBy('name')->get();
        $doctors     = Staff::where('designation', 'Doctor')
                            ->where('status', 1)
                            ->orderBy('first_name')
                            ->with('department')
                            ->get();

        $selectedDoctor = $request->input('doctor_id', 'all');
        $selectedDept   = $request->input('department_id', 'all');
        $period         = $request->input('period', 'month');

        // Build performance data for each doctor
        $performanceData = $this->buildPerformanceData($dateFrom, $dateTo, $selectedDoctor, $selectedDept);

        // Summary cards
        $summary = $this->buildSummary($performanceData);

        // Trend data for line chart (last 6 months)
        $trendData = $this->buildTrendData($selectedDoctor, $selectedDept);

        return view('doctor_analytics.index', compact(
            'departments', 'doctors', 'performanceData', 'summary',
            'trendData', 'dateFrom', 'dateTo', 'period',
            'selectedDoctor', 'selectedDept'
        ));
    }

    /**
     * Doctor detail page.
     */
    public function show(Request $request, int $staffId)
    {
        [$dateFrom, $dateTo] = $this->resolveDates($request);
        $period = $request->input('period', 'month');

        $doctor = Staff::with('department', 'user')->findOrFail($staffId);

        // Appointments (patient encounters)
        $appointments = DB::table('appointments as a')
            ->join('patients as p', 'a.patient_id', '=', 'p.id')
            ->leftJoin('bills as b', 'b.appointment_id', '=', 'a.id')
            ->where('a.staff_id', $staffId)
            ->whereBetween('a.appointment_date', [$dateFrom, $dateTo])
            ->select(
                'a.id as appointment_id', 'a.appointment_date', 'a.status as apt_status',
                'a.card_fee', 'p.id as patient_id',
                DB::raw("CONCAT(p.first_name, ' ', p.last_name) as patient_name"),
                'b.id as bill_id', 'b.bill_number', 'b.total as bill_total',
                'b.paid_amount', 'b.payment_status'
            )
            ->orderByDesc('a.appointment_date')
            ->orderByDesc('a.id')
            ->get();

        // Lab Reports referred by this doctor
        $labReports = DB::table('lab_reports as lr')
            ->join('lab_tests as lt', 'lr.lab_test_id', '=', 'lt.id')
            ->join('patients as p', 'lr.patient_id', '=', 'p.id')
            ->leftJoin('bills as b', 'lr.bill_id', '=', 'b.id')
            ->where('lr.staff_id', $staffId)
            ->whereBetween('lr.test_date', [$dateFrom, $dateTo])
            ->select(
                'lr.id as lab_id', 'lr.test_date', 'lr.status',
                'lt.name as test_name', 'lt.cost as test_cost',
                'p.id as patient_id',
                DB::raw("CONCAT(p.first_name, ' ', p.last_name) as patient_name"),
                'b.id as bill_id', 'b.bill_number', 'b.total as bill_total', 'b.payment_status'
            )
            ->orderByDesc('lr.test_date')
            ->orderByDesc('lr.id')
            ->get();

        // Radiology requests by this doctor
        $radiologyRequests = DB::table('radiology_requests as rr')
            ->join('patients as p', 'rr.patient_id', '=', 'p.id')
            ->leftJoin('bills as b', 'rr.bill_id', '=', 'b.id')
            ->where('rr.staff_id', $staffId)
            ->whereBetween('rr.request_date', [$dateFrom, $dateTo])
            ->select(
                'rr.id', 'rr.request_date', 'rr.service_name', 'rr.cost',
                'rr.status',
                DB::raw("CASE 
                    WHEN rr.bill_id IS NULL THEN 'na' 
                    WHEN b.payment_status = 'paid' THEN 'paid' 
                    WHEN b.payment_status = 'partial' THEN 'partial' 
                    ELSE 'unpaid' 
                END as payment_status"),
                'p.id as patient_id',
                DB::raw("CONCAT(p.first_name, ' ', p.last_name) as patient_name"),
                'b.id as bill_id', 'b.bill_number'
            )
            ->orderByDesc('rr.request_date')
            ->orderByDesc('rr.id')
            ->get();

        // Prescriptions by this doctor
        $prescriptions = DB::table('prescriptions as pr')
            ->join('patients as p', 'pr.patient_id', '=', 'p.id')
            ->where('pr.staff_id', $staffId)
            ->whereBetween('pr.prescribed_date', [$dateFrom, $dateTo])
            ->select(
                'pr.id', 'pr.prescription_number', 'pr.prescribed_date', 'pr.status',
                'pr.medicines', 'p.id as patient_id',
                DB::raw("CONCAT(p.first_name, ' ', p.last_name) as patient_name")
            )
            ->orderByDesc('pr.prescribed_date')
            ->orderByDesc('pr.id')
            ->get();

        // Calculate summary metrics for this doctor
        $patientsSeenIds  = $appointments->pluck('patient_id')->unique()->count();
        $consultationCount = $appointments->count();
        $consultationRevBilled = $appointments->sum('card_fee');
        $consultationRevPaid   = $appointments->where('payment_status', 'paid')->sum('card_fee')
                               + $appointments->where('payment_status', 'partial')->sum('paid_amount');

        $labCount   = $labReports->count();
        $labRevBilled = $labReports->sum('test_cost');

        $radCount   = $radiologyRequests->count();
        $radRevBilled = $radiologyRequests->sum('cost');

        $prescriptionCount = $prescriptions->count();

        $totalBilledRev = $consultationRevBilled + $labRevBilled + $radRevBilled;
        $avgRevPerPatient = $patientsSeenIds > 0 ? round($totalBilledRev / $patientsSeenIds, 2) : 0;

        return view('doctor_analytics.show', compact(
            'doctor', 'dateFrom', 'dateTo', 'period',
            'appointments', 'labReports', 'radiologyRequests', 'prescriptions',
            'patientsSeenIds', 'consultationCount', 'consultationRevBilled', 'consultationRevPaid',
            'labCount', 'labRevBilled',
            'radCount', 'radRevBilled',
            'prescriptionCount',
            'totalBilledRev', 'avgRevPerPatient'
        ));
    }

    /**
     * Build per-doctor performance data array.
     */
    private function buildPerformanceData(string $dateFrom, string $dateTo, $selectedDoctor, $selectedDept): array
    {
        // Get doctors scope
        $doctorQuery = Staff::where('designation', 'Doctor')->where('status', 1);

        if ($selectedDoctor !== 'all') {
            $doctorQuery->where('id', $selectedDoctor);
        }
        if ($selectedDept !== 'all') {
            $doctorQuery->where('department_id', $selectedDept);
        }

        $doctors = $doctorQuery->with('department')->get();
        $results = [];

        foreach ($doctors as $doctor) {
            $sid = $doctor->id;

            // ---- 1. Appointments (patient encounters + consultation revenue) ----
            $aptRows = DB::table('appointments as a')
                ->leftJoin('bills as b', 'b.appointment_id', '=', 'a.id')
                ->where('a.staff_id', $sid)
                ->whereBetween('a.appointment_date', [$dateFrom, $dateTo])
                ->select(
                    'a.id as apt_id', 'a.patient_id', 'a.card_fee',
                    'b.total as bill_total', 'b.paid_amount', 'b.payment_status'
                )
                ->get();

            $patientsSeenIds     = $aptRows->pluck('patient_id')->unique()->count();
            $consultationCount   = $aptRows->count();
            $consultationBilled  = $aptRows->sum('card_fee');
            $consultationPaid    = $aptRows->where('payment_status', 'paid')->sum('card_fee')
                                 + $aptRows->where('payment_status', 'partial')->sum('paid_amount');

            // ---- 2. Lab Reports ----
            $labRows = DB::table('lab_reports as lr')
                ->join('lab_tests as lt', 'lr.lab_test_id', '=', 'lt.id')
                ->where('lr.staff_id', $sid)
                ->whereBetween('lr.test_date', [$dateFrom, $dateTo])
                ->select('lr.id', 'lr.patient_id', 'lt.cost')
                ->get();

            $labCount  = $labRows->count();
            $labBilled = $labRows->sum('cost');

            // ---- 3. Radiology Requests ----
            $radRows = DB::table('radiology_requests')
                ->where('staff_id', $sid)
                ->whereBetween('request_date', [$dateFrom, $dateTo])
                ->select('id', 'patient_id', 'cost', 'payment_status')
                ->get();

            $radCount  = $radRows->count();
            $radBilled = $radRows->sum('cost');

            // ---- 4. Prescriptions ----
            $rxCount = DB::table('prescriptions')
                ->where('staff_id', $sid)
                ->whereBetween('prescribed_date', [$dateFrom, $dateTo])
                ->count();

            // ---- 5. Totals ----
            $totalBilled = $consultationBilled + $labBilled + $radBilled;
            $avgPerPatient = $patientsSeenIds > 0 ? round($totalBilled / $patientsSeenIds, 2) : 0;

            $results[] = [
                'staff_id'             => $doctor->id,
                'name'                 => $doctor->first_name . ' ' . $doctor->last_name,
                'department'           => $doctor->department?->name ?? '—',
                'designation'          => $doctor->designation,
                'patients_seen'        => $patientsSeenIds,
                'consultations'        => $consultationCount,
                'consultation_billed'  => $consultationBilled,
                'consultation_paid'    => $consultationPaid,
                'lab_count'            => $labCount,
                'lab_billed'           => $labBilled,
                'radiology_count'      => $radCount,
                'radiology_billed'     => $radBilled,
                'prescription_count'   => $rxCount,
                'total_billed'         => $totalBilled,
                'avg_per_patient'      => $avgPerPatient,
            ];
        }

        // Sort by total_billed desc by default
        usort($results, fn($a, $b) => $b['total_billed'] <=> $a['total_billed']);

        return $results;
    }

    /**
     * Summary cards from performance data.
     */
    private function buildSummary(array $data): array
    {
        $totalDoctors   = count($data);
        $totalPatients  = array_sum(array_column($data, 'patients_seen'));
        $totalConsultRev = array_sum(array_column($data, 'consultation_billed'));
        $totalLabRev    = array_sum(array_column($data, 'lab_billed'));
        $totalRadRev    = array_sum(array_column($data, 'radiology_billed'));
        $totalRev       = array_sum(array_column($data, 'total_billed'));
        $avgPatientsPerDoctor = $totalDoctors > 0 ? round($totalPatients / $totalDoctors, 1) : 0;
        $avgRevPerDoctor = $totalDoctors > 0 ? round($totalRev / $totalDoctors, 2) : 0;

        return compact(
            'totalDoctors', 'totalPatients', 'totalConsultRev',
            'totalLabRev', 'totalRadRev', 'totalRev',
            'avgPatientsPerDoctor', 'avgRevPerDoctor'
        );
    }

    /**
     * Build monthly trend data for the last 6 months.
     */
    private function buildTrendData($selectedDoctor, $selectedDept): array
    {
        $months = [];
        for ($i = 5; $i >= 0; $i--) {
            $month = Carbon::now()->subMonths($i);
            $from  = $month->copy()->startOfMonth()->toDateString();
            $to    = $month->copy()->endOfMonth()->toDateString();
            $label = $month->format('M Y');

            $perf = $this->buildPerformanceData($from, $to, $selectedDoctor, $selectedDept);

            $months[] = [
                'label'    => $label,
                'patients' => array_sum(array_column($perf, 'patients_seen')),
                'revenue'  => array_sum(array_column($perf, 'total_billed')),
            ];
        }
        return $months;
    }

    /**
     * Export / print-friendly PDF view.
     */
    public function export(Request $request)
    {
        [$dateFrom, $dateTo] = $this->resolveDates($request);

        $selectedDoctor = $request->input('doctor_id', 'all');
        $selectedDept   = $request->input('department_id', 'all');
        $period         = $request->input('period', 'month');

        $doctors     = Staff::where('designation', 'Doctor')->where('status', 1)->with('department')->get();
        $departments = \App\Models\Department::where('status', 1)->orderBy('name')->get();

        $performanceData = $this->buildPerformanceData($dateFrom, $dateTo, $selectedDoctor, $selectedDept);
        $summary         = $this->buildSummary($performanceData);

        return view('doctor_analytics.export', compact(
            'performanceData', 'summary', 'dateFrom', 'dateTo', 'period',
            'selectedDoctor', 'selectedDept', 'doctors', 'departments'
        ));
    }

    /**
     * JSON API for AJAX filter refresh.
     */
    public function apiData(Request $request): \Illuminate\Http\JsonResponse
    {
        [$dateFrom, $dateTo] = $this->resolveDates($request);
        $selectedDoctor = $request->input('doctor_id', 'all');
        $selectedDept   = $request->input('department_id', 'all');

        $performanceData = $this->buildPerformanceData($dateFrom, $dateTo, $selectedDoctor, $selectedDept);
        $summary         = $this->buildSummary($performanceData);
        $trendData       = $this->buildTrendData($selectedDoctor, $selectedDept);

        return response()->json([
            'performance' => $performanceData,
            'summary'     => $summary,
            'trend'       => $trendData,
        ]);
    }
}
