<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BloodRequest extends Model
{
    protected $fillable = [
        'request_number', 'patient_id', 'doctor_id', 'blood_group',
        'required_units', 'priority', 'department_id', 'diagnosis',
        'request_date', 'status',
    ];

    protected $casts = [
        'request_date' => 'date',
    ];

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function doctor()
    {
        return $this->belongsTo(Staff::class, 'doctor_id');
    }

    public function department()
    {
        return $this->belongsTo(Department::class);
    }

    public function issues()
    {
        return $this->hasMany(BloodIssue::class);
    }

    public static function generateRequestNumber(): string
    {
        $last = static::orderBy('id', 'desc')->first();
        $next = ($last && preg_match('/BR-(\d+)/', $last->request_number ?? '', $m))
            ? (int) $m[1] + 1
            : (static::count() + 1);
        return 'BR-' . str_pad($next, 5, '0', STR_PAD_LEFT);
    }

    public function getPriorityBadgeAttribute(): string
    {
        return match (strtolower(trim($this->priority ?? ''))) {
            'normal'    => '<span class="badge bg-info text-dark">Normal</span>',
            'urgent'    => '<span class="badge bg-warning text-dark">Urgent</span>',
            'emergency' => '<span class="badge bg-danger">Emergency</span>',
            default     => '<span class="badge bg-secondary">Unknown</span>',
        };
    }

    public function getStatusBadgeAttribute(): string
    {
        return match (strtolower(trim($this->status ?? ''))) {
            'pending'   => '<span class="badge bg-warning text-dark">Pending</span>',
            'approved'  => '<span class="badge bg-info text-dark">Approved</span>',
            'rejected'  => '<span class="badge bg-danger">Rejected</span>',
            'completed' => '<span class="badge bg-success">Completed</span>',
            default     => '<span class="badge bg-secondary">Unknown</span>',
        };
    }
}
