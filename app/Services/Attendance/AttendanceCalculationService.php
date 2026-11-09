<?php

namespace App\Services\Attendance;

use App\Models\Staff;
use Carbon\Carbon;

class AttendanceCalculationService
{
    /**
     * Automatically determine attendance status based on actual clock-in/out vs scheduled times.
     *
     * Rules:
     *  - No clock-in                          → absent
     *  - Clock-in only, > 15 min late         → late
     *  - Clock-in only, on time               → present
     *  - Worked < 50% of scheduled hours      → half_day
     *  - Clocked out > 30 min early, 50-74%   → half_day
     *  - Clocked out > 30 min early, ≥ 75%    → early_departure
     *  - Clocked out AFTER scheduled end      → overtime
     *  - Clock-in > 15 min after scheduled    → late
     *  - Otherwise                            → present
     */
    public static function determineStatus(Staff $staff, ?string $clockIn, ?string $clockOut): string
    {
        // No clock-in: absent
        if (!$clockIn) {
            return 'absent';
        }

        $sinTime  = Carbon::parse($staff->schedule_clock_in)->format('H:i:s');
        $soutTime = Carbon::parse($staff->schedule_clock_out)->format('H:i:s');
        $cinTime  = Carbon::parse($clockIn)->format('H:i:s');

        $scheduledIn  = Carbon::parse('2000-01-01 ' . $sinTime);
        $scheduledOut = Carbon::parse('2000-01-01 ' . $soutTime);
        $cin          = Carbon::parse('2000-01-01 ' . $cinTime);
        if ($scheduledOut->lt($scheduledIn)) {
            $scheduledOut->addDay();
        }

        // Ensure scheduled duration is at least 30 minutes to avoid division by zero
        $totalScheduledMins = max(30, $scheduledIn->diffInMinutes($scheduledOut));

        // Per-employee late grace period (default: 15 minutes)
        $lateGrace = max(0, (int)($staff->late_grace_period ?? 15));

        // Employee is late ONLY if clock-in exceeds scheduled clock-in + grace period
        $isLate = $cin->gt($scheduledIn->copy()->addMinutes($lateGrace));

        // Only clock-in, no clock-out
        if (!$clockOut) {
            return $isLate ? 'late' : 'present';
        }

        $coutTime = Carbon::parse($clockOut)->format('H:i:s');
        $cout     = Carbon::parse('2000-01-01 ' . $coutTime);
        if ($cout->lt($cin)) {
            $cout->addDay();
        }

        $workedMins = max(0, $cin->diffInMinutes($cout));

        // Half day: worked less than 50% of scheduled hours
        $halfDayThreshold = $totalScheduledMins * 0.50;
        if ($workedMins < $halfDayThreshold) {
            return 'half_day';
        }

        // Overtime: clocked out AFTER scheduled end time
        if ($cout->gt($scheduledOut)) {
            return 'overtime';
        }

        // Early departure: clocked out BEFORE scheduled end time
        if ($cout->lt($scheduledOut)) {
            return 'early_departure';
        }

        return $isLate ? 'late' : 'present';
    }

    /**
     * Calculate decimal hours worked between clock_in and clock_out.
     */
    public static function calculateHoursWorked(?string $clockIn, ?string $clockOut): ?float
    {
        if ($clockIn && $clockOut) {
            $start = Carbon::parse($clockIn);
            $end   = Carbon::parse($clockOut);
            if ($end->gte($start)) {
                return round($start->diffInMinutes($end) / 60, 2);
            }
        }
        return null;
    }
}
