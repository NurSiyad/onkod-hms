<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BiometricPunchLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'attendance_import_batch_id',
        'attendance_device_id',
        'external_user_id',
        'staff_id',
        'punch_time',
        'punch_date',
        'punch_time_only',
        'punch_state',
        'verify_mode',
        'workcode',
        'raw_hash',
        'raw_payload',
        'mapping_status',
    ];

    protected $casts = [
        'punch_time'   => 'datetime',
        'punch_date'   => 'date',
        'raw_payload'  => 'array',
    ];

    public function attendanceImportBatch()
    {
        return $this->belongsTo(AttendanceImportBatch::class);
    }

    public function attendanceDevice()
    {
        return $this->belongsTo(AttendanceDevice::class);
    }

    public function staff()
    {
        return $this->belongsTo(Staff::class);
    }
}
