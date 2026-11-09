<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AttendanceImportBatch extends Model
{
    use HasFactory;

    protected $fillable = [
        'batch_reference',
        'attendance_device_id',
        'uploaded_filename',
        'file_hash',
        'date_range_start',
        'date_range_end',
        'total_rows',
        'new_punches',
        'duplicate_punches',
        'matched_punches',
        'unmapped_punches',
        'conflict_records',
        'imported_attendances',
        'status',
        'imported_by',
    ];

    protected $casts = [
        'date_range_start' => 'date',
        'date_range_end'   => 'date',
    ];

    public function attendanceDevice()
    {
        return $this->belongsTo(AttendanceDevice::class);
    }

    public function punchLogs()
    {
        return $this->hasMany(BiometricPunchLog::class);
    }

    public function importedBy()
    {
        return $this->belongsTo(User::class, 'imported_by');
    }
}
