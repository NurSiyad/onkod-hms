<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Staff;
use App\Models\Attendance;
use App\Models\LeaveRequest;
use App\Models\Payroll;
use App\Models\SalaryAdvance;
use Carbon\Carbon;

class HrmReportController extends Controller
{
    public function dashboard()
    {
        $today = Carbon::today()->toDateString();
        $thisMonth = Carbon::now()->month;
        $thisYear = Carbon::now()->year;

        $stats = [
            'total_staff'      => Staff::where('status', 1)->count(),
            'present_today'    => Attendance::whereDate('attendance_date', $today)->where('status', 'present')->count(),
            'absent_today'     => Attendance::whereDate('attendance_date', $today)->where('status', 'absent')->count(),
            'late_today'       => Attendance::whereDate('attendance_date', $today)->where('status', 'late')->count(),
            'on_leave_today'   => Attendance::whereDate('attendance_date', $today)->where('status', 'leave')->count(),
            'active_leaves'    => LeaveRequest::where('status', 'approved')->whereDate('start_date', '<=', $today)->whereDate('end_date', '>=', $today)->count(),
            'pending_leaves'   => LeaveRequest::where('status', 'pending')->count(),
            'pending_advances' => SalaryAdvance::where('status', 'pending')->count(),
            'monthly_payroll'  => Payroll::where('pay_period_month', $thisMonth)->where('pay_period_year', $thisYear)->sum('net_salary'),
        ];

        $recentLeaves = LeaveRequest::with('staff.department')->latest()->limit(5)->get();
        $recentAdvances = SalaryAdvance::with('staff.department')->latest()->limit(5)->get();

        return view('hrm.dashboard', compact('stats', 'recentLeaves', 'recentAdvances'));
    }

    public function attendance(Request $request)
    {
        $from = $request->get('from', Carbon::now()->startOfMonth()->toDateString());
        $to   = $request->get('to',   Carbon::now()->endOfMonth()->toDateString());
        $staffId = $request->get('staff_id');

        $query = Attendance::with(['staff.department'])
            ->whereBetween('attendance_date', [$from, $to]);

        if ($staffId) {
            $query->where('staff_id', $staffId);
        }

        $records = $query->orderBy('attendance_date', 'desc')->get();
        $staffList = Staff::where('status', 1)->orderBy('first_name')->get();

        $summary = [
            'present'         => $records->where('status', 'present')->count(),
            'absent'          => $records->where('status', 'absent')->count(),
            'late'            => $records->where('status', 'late')->count(),
            'half_day'        => $records->where('status', 'half_day')->count(),
            'leave'           => $records->where('status', 'leave')->count(),
            'overtime'        => $records->where('status', 'overtime')->count(),
            'early_departure' => $records->where('status', 'early_departure')->count(),
            'holiday'         => $records->where('status', 'holiday')->count(),
            'sick'            => $records->where('status', 'sick')->count(),
        ];

        return view('hrm.reports.attendance', compact('records', 'staffList', 'from', 'to', 'summary', 'staffId'));
    }

    public function payroll(Request $request)
    {
        $month = $request->get('month', Carbon::now()->month);
        $year  = $request->get('year', Carbon::now()->year);

        $payrolls = Payroll::with('staff.department')
            ->where('pay_period_month', $month)
            ->where('pay_period_year', $year)
            ->latest()
            ->get();

        $months = range(1, 12);
        $totalGross = $payrolls->sum('gross_salary');
        $totalNet   = $payrolls->sum('net_salary');

        return view('hrm.reports.payroll', compact('payrolls', 'month', 'year', 'months', 'totalGross', 'totalNet'));
    }

    public function payrollDetailed(Request $request)
    {
        $month = $request->get('month', Carbon::now()->month);
        $year  = $request->get('year', Carbon::now()->year);

        $payrolls = Payroll::with('staff.department')
            ->where('pay_period_month', $month)
            ->where('pay_period_year', $year)
            ->orderBy('pay_period_year')
            ->orderBy('pay_period_month')
            ->get()
            ->sortBy(fn($p) => $p->staff?->first_name . ' ' . $p->staff?->last_name);

        $months = range(1, 12);

        $summary = [
            'total_gross'       => $payrolls->sum('gross_salary'),
            'total_net'         => $payrolls->sum('net_salary'),
            'total_basic'       => $payrolls->sum('basic_salary'),
            'total_allowances'  => $payrolls->sum('allowances'),
            'total_overtime'    => $payrolls->sum('overtime_pay'),
            'total_tax'         => $payrolls->sum('tax_deduction'),
            'total_nssf'        => $payrolls->sum('nssf_deduction'),
            'total_nhif'        => $payrolls->sum('nhif_deduction'),
            'total_advance'     => $payrolls->sum('advance_deduction'),
            'total_other_ded'   => $payrolls->sum('other_deductions'),
            'paid_count'        => $payrolls->where('status', 'paid')->count(),
            'unpaid_count'      => $payrolls->where('status', '!=', 'paid')->count(),
        ];

        return view('hrm.reports.payroll_detailed', compact('payrolls', 'month', 'year', 'months', 'summary'));
    }

    public function leave(Request $request)
    {
        $from = $request->get('from', Carbon::now()->startOfMonth()->toDateString());
        $to   = $request->get('to',   Carbon::now()->endOfMonth()->toDateString());
        $status = $request->get('status', 'all');

        $query = LeaveRequest::with(['staff.department', 'leaveType'])
            ->whereBetween('start_date', [$from, $to]);

        if ($status !== 'all') {
            $query->where('status', $status);
        }

        $leaves = $query->latest()->get();

        return view('hrm.reports.leave', compact('leaves', 'from', 'to', 'status'));
    }
}
