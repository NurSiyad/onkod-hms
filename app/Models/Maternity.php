<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class Maternity extends Model
{
    use HasFactory;

    protected $fillable = [
        'maternity_number',
        'patient_id',
        'admission_id',
        'gravida',
        'para',
        'abortions',
        'living_children',
        'lmp',
        'edd',
        'gestational_age_weeks',
        'blood_group',
        'attending_doctor_id',
        'attending_midwife_id',
        'risk_level',
        'risk_factors',
        'notes',
        'status',
        'created_by',
    ];

    protected $casts = [
        'lmp' => 'date',
        'edd' => 'date',
        'gestational_age_weeks' => 'decimal:1',
        'gravida' => 'integer',
        'para' => 'integer',
        'abortions' => 'integer',
        'living_children' => 'integer',
    ];

    public static function generateMaternityNumber(): string
    {
        $year = date('Y');
        $prefix = "MAT-{$year}-";
        $last = static::where('maternity_number', 'like', "{$prefix}%")
            ->orderBy('id', 'desc')
            ->first();

        if ($last) {
            $lastNum = (int) substr($last->maternity_number, strlen($prefix));
            $nextNum = $lastNum + 1;
        } else {
            $nextNum = 1;
        }

        return $prefix . str_pad($nextNum, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Compute estimated gestational age in weeks from LMP.
     */
    public function getCurrentGestationalAgeAttribute(): ?float
    {
        if (!$this->lmp) {
            return $this->gestational_age_weeks ? (float)$this->gestational_age_weeks : null;
        }
        $days = Carbon::parse($this->lmp)->diffInDays(now());
        return round($days / 7, 1);
    }

    /**
     * Relationships
     */
    public function patient()
    {
        return $this->belongsTo(Patient::class, 'patient_id');
    }

    public function admission()
    {
        return $this->belongsTo(Admission::class, 'admission_id');
    }

    public function attendingDoctor()
    {
        return $this->belongsTo(Staff::class, 'attending_doctor_id');
    }

    public function attendingMidwife()
    {
        return $this->belongsTo(Staff::class, 'attending_midwife_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function ancVisits()
    {
        return $this->hasMany(MaternityAncVisit::class, 'maternity_id')->orderBy('visit_date', 'desc');
    }

    public function deliveries()
    {
        return $this->hasMany(MaternityDelivery::class, 'maternity_id')->orderBy('delivery_date', 'desc');
    }

    public function newborns()
    {
        return $this->hasMany(MaternityNewborn::class, 'maternity_id')->orderBy('birth_date_time', 'desc');
    }

    public function partographs()
    {
        return $this->hasMany(MaternityPartograph::class, 'maternity_id')->orderBy('start_time', 'desc');
    }

    /**
     * Returns a Bootstrap badge CSS class for the mother's risk level.
     * Fixes Item 29: blank accessor caused white-on-white invisible text in the Mothers table.
     */
    public function getRiskBadgeAttribute(): string
    {
        return match (strtolower($this->risk_level ?? '')) {
            'high'     => 'bg-danger text-white',
            'moderate' => 'bg-warning text-dark',
            'low'      => 'bg-success text-white',
            default    => 'bg-secondary text-white',
        };
    }

    /**
     * Returns a Bootstrap badge CSS class for the maternity record status.
     * Fixes Item 29: blank accessor caused white-on-white invisible text in the Mothers table.
     */
    public function getStatusBadgeAttribute(): string
    {
        return match (strtolower($this->status ?? '')) {
            'active'    => 'bg-primary text-white',
            'delivered' => 'bg-success text-white',
            'closed'    => 'bg-secondary text-white',
            default     => 'bg-info text-dark',
        };
    }
}
