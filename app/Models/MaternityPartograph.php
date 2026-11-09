<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class MaternityPartograph extends Model
{
    use HasFactory;

    protected $table = 'maternity_partographs';

    protected $fillable = [
        'partograph_number',
        'maternity_id',
        'patient_id',
        'admission_id',
        'doctor_id',
        'midwife_id',
        'start_time',
        'rupture_of_membranes_time',
        'initial_cervix_dilation',
        'status',
        'clinical_notes',
        'created_by',
    ];

    protected $casts = [
        'start_time' => 'datetime',
        'rupture_of_membranes_time' => 'datetime',
        'initial_cervix_dilation' => 'decimal:1',
    ];

    public static function generatePartographNumber(): string
    {
        $year = date('Y');
        $prefix = "PG-{$year}-";
        $last = static::where('partograph_number', 'like', "{$prefix}%")
            ->orderBy('id', 'desc')
            ->first();

        if ($last) {
            $lastNum = (int) substr($last->partograph_number, strlen($prefix));
            $nextNum = $lastNum + 1;
        } else {
            $nextNum = 1;
        }

        return $prefix . str_pad($nextNum, 4, '0', STR_PAD_LEFT);
    }

    public function statusBadgeClass(): string
    {
        return match ($this->status) {
            'in_progress'        => 'badge bg-warning text-dark',
            'delivered'          => 'badge bg-success',
            'completed'          => 'badge bg-primary',
            'emergency_cesarean' => 'badge bg-danger',
            'transferred'        => 'badge bg-info text-dark',
            'cancelled'          => 'badge bg-secondary',
            default              => 'badge bg-secondary',
        };
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'in_progress'        => 'In Progress',
            'delivered'          => 'Delivered',
            'completed'          => 'Completed',
            'emergency_cesarean' => 'Emergency C-Section',
            'transferred'        => 'Transferred',
            'cancelled'          => 'Cancelled',
            default              => ucfirst(str_replace('_', ' ', $this->status ?? 'unknown')),
        };
    }

    // Relationships
    public function patient()
    {
        return $this->belongsTo(Patient::class, 'patient_id');
    }

    public function maternity()
    {
        return $this->belongsTo(Maternity::class, 'maternity_id');
    }

    public function admission()
    {
        return $this->belongsTo(Admission::class, 'admission_id');
    }

    public function doctor()
    {
        return $this->belongsTo(Staff::class, 'doctor_id');
    }

    public function midwife()
    {
        return $this->belongsTo(Staff::class, 'midwife_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function observations()
    {
        return $this->hasMany(MaternityPartographObservation::class, 'partograph_id')->orderBy('recorded_at', 'asc');
    }

    public function latestObservation()
    {
        return $this->hasOne(MaternityPartographObservation::class, 'partograph_id')->latestOfMany('recorded_at');
    }
}
