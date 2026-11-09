<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class Attendance extends Model
{
    use HasFactory;

    protected $fillable = [
        'staff_id', 'attendance_date', 'status',
        'clock_in', 'clock_out', 'hours_worked', 'notes', 'marked_by',
    ];

    protected $casts = [
        'attendance_date' => 'date',
    ];

    public function staff()
    {
        return $this->belongsTo(Staff::class);
    }

    public function markedBy()
    {
        return $this->belongsTo(User::class, 'marked_by');
    }

    public function getStatusBadgeAttribute(): string
    {
        return match($this->status) {
            'present'         => '<span class="badge bg-success">Present</span>',
            'absent'          => '<span class="badge bg-danger">Absent</span>',
            'late'            => '<span class="badge bg-warning text-dark">Late</span>',
            'half_day'        => '<span class="badge bg-info text-dark">Half Day</span>',
            'leave'           => '<span class="badge bg-secondary">On Leave</span>',
            'holiday'         => '<span class="badge bg-primary">Holiday</span>',
            'overtime'        => '<span class="badge" style="background-color:#6f42c1;">Overtime</span>',
            'early_departure' => '<span class="badge" style="background-color:#fd7e14;">Early Departure</span>',
            'sick'            => '<span class="badge" style="background-color:#c0392b;">Sick</span>',
            default           => '<span class="badge bg-secondary">' . ucfirst(str_replace('_', ' ', $this->status)) . '</span>',
        };
    }

    public function scopeForMonth($query, int $month, int $year)
    {
        return $query->whereMonth('attendance_date', $month)
                     ->whereYear('attendance_date', $year);
    }

    public function scopeForDate($query, string $date)
    {
        return $query->whereDate('attendance_date', $date);
    }
}
