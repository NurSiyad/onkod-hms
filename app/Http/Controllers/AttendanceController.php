<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Attendance;
use App\Models\Staff;
use Carbon\Carbon;

class AttendanceController extends Controller
{
    public function index(Request $request)
    {
        $month   = $request->get('month', Carbon::now()->month);
        $year    = $request->get('year', Carbon::now()->year);
        $staffId = $request->get('staff_id');

        $query = Attendance::with('staff.department')
            ->forMonth($month, $year)
            ->orderBy('attendance_date', 'desc')
            ->orderBy('created_at', 'desc')
            ->orderBy('id', 'desc');

        if ($staffId) {
            $query->where('staff_id', $staffId);
        }

        $records   = $query->get();
        $staffList = Staff::where('status', 1)->orderBy('first_name')->get();
        $months    = range(1, 12);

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

        return view('hrm.attendance.index', compact('records', 'staffList', 'month', 'year', 'months', 'summary', 'staffId'));
    }

    public function daily(Request $request)
    {
        $date      = $request->get('date', Carbon::today()->toDateString());
        $staffList = Staff::with(['department', 'shift', 'attendances' => fn($q) => $q->whereDate('attendance_date', $date)])
                         ->where('status', 1)
                         ->orderBy('first_name')
                         ->get();

        $existing = Attendance::whereDate('attendance_date', $date)
                              ->pluck('status', 'staff_id');

        return view('hrm.attendance.daily', compact('date', 'staffList', 'existing'));
    }

    /**
     * Automatically determine attendance status based on actual clock-in/out vs scheduled times.
     * Delegates to the shared AttendanceCalculationService to ensure one authoritative calculation engine.
     */
    private function determineStatus(Staff $staff, ?string $clockIn, ?string $clockOut): string
    {
        return \App\Services\Attendance\AttendanceCalculationService::determineStatus($staff, $clockIn, $clockOut);
    }

    public function markBulk(Request $request)
    {
        $request->validate([
            'date'         => 'required|date',
            'attendance'   => 'nullable|array',
            'clock_in'     => 'nullable|array',
            'clock_out'    => 'nullable|array',
            'notes'        => 'nullable|array',
        ]);

        $date      = $request->date;
        $staffList = Staff::where('status', 1)->with('shift')->get()->keyBy('id');

        // Build set of submitted staff IDs
        $submittedIds = array_merge(
            array_keys($request->attendance ?? []),
            array_keys($request->clock_in   ?? []),
            array_keys($request->clock_out  ?? [])
        );
        $submittedIds = array_unique($submittedIds);

        foreach ($submittedIds as $staffId) {
            $staff    = $staffList->get($staffId);
            if (!$staff) continue;

            $clockIn  = ($request->clock_in[$staffId]  ?? null) ?: null;
            $clockOut = ($request->clock_out[$staffId] ?? null) ?: null;

            // ── Automatic status determination ────────────────────────────────────
            $autoStatus = $this->determineStatus($staff, $clockIn, $clockOut);

            // If the admin manually selected leave, holiday, absent, or sick, respect that
            $manualStatus = $request->attendance[$staffId] ?? null;
            $status = in_array($manualStatus, ['leave', 'holiday', 'absent', 'sick']) ? $manualStatus : $autoStatus;

            // Calculate hours worked
            $hoursWorked = null;
            if ($clockIn && $clockOut) {
                $start = Carbon::parse($clockIn);
                $end   = Carbon::parse($clockOut);
                if ($end->gte($start)) {
                    $hoursWorked = round($start->diffInMinutes($end) / 60, 2);
                }
            }

            Attendance::updateOrCreate(
                ['staff_id' => $staffId, 'attendance_date' => $date],
                [
                    'status'       => $status,
                    'clock_in'     => $clockIn,
                    'clock_out'    => $clockOut,
                    'hours_worked' => $hoursWorked,
                    'notes'        => $request->notes[$staffId] ?? null,
                    'marked_by'    => auth()->id(),
                ]
            );
        }

        return redirect()->route('attendance.daily', ['date' => $date])
                         ->with('success', 'Attendance saved for ' . Carbon::parse($date)->format('F d, Y') . '. Status was determined automatically based on working hours.');
    }

    public function monthly(Request $request)
    {
        $month    = $request->get('month', Carbon::now()->month);
        $year     = $request->get('year', Carbon::now()->year);
        $staffId  = $request->get('staff_id');

        $query = Staff::with(['attendances' => fn($q) => $q->forMonth($month, $year)])
                      ->where('status', 1)
                      ->orderBy('first_name');

        if ($staffId) {
            $query->where('id', $staffId);
        }

        $staffList = $query->get();
        $staffAll  = Staff::where('status', 1)->orderBy('first_name')->get();

        $daysInMonth = Carbon::createFromDate($year, $month, 1)->daysInMonth;
        $months      = range(1, 12);

        return view('hrm.attendance.monthly', compact('staffList', 'staffAll', 'month', 'year', 'daysInMonth', 'months', 'staffId'));
    }
}
