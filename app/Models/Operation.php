<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Operation extends Model
{
    protected $fillable = [
        'operation_number', 'patient_id', 'surgeon_id', 'assistant_surgeon_id',
        'anesthetist_id', 'nurse_team', 'admission_id', 'bill_id', 'department_id',
        'operation_date', 'operation_type', 'status',
        'pre_op_notes', 'post_op_notes', 'notes', 'completed_at',
    ];

    protected $casts = [
        'nurse_team'     => 'array',
        'operation_date' => 'datetime',
        'completed_at'   => 'datetime',
    ];

    public static function generateOperationNumber(): string
    {
        $last = static::orderBy('id', 'desc')->first();
        $next = $last ? ($last->id + 1) : 1;
        return 'OT-' . str_pad($next, 5, '0', STR_PAD_LEFT);
    }

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function surgeon()
    {
        return $this->belongsTo(Staff::class, 'surgeon_id');
    }

    public function assistantSurgeon()
    {
        return $this->belongsTo(Staff::class, 'assistant_surgeon_id');
    }

    public function anesthetist()
    {
        return $this->belongsTo(Staff::class, 'anesthetist_id');
    }

    public function admission()
    {
        return $this->belongsTo(Admission::class);
    }

    public function bill()
    {
        return $this->belongsTo(Bill::class);
    }

    public function department()
    {
        return $this->belongsTo(Department::class);
    }

    public function statusBadgeClass(): string
    {
        return match ($this->status) {
            'scheduled'   => 'bg-info text-dark',
            'in_progress' => 'bg-warning text-dark',
            'completed'   => 'bg-success',
            'cancelled'   => 'bg-danger',
            default       => 'bg-secondary',
        };
    }
}
