<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MaternityAncVisit extends Model
{
    use HasFactory;

    protected $table = 'maternity_anc_visits';

    protected $fillable = [
        'visit_number',
        'maternity_id',
        'patient_id',
        'visit_date',
        'gestational_age_weeks',
        'weight',
        'systolic_bp',
        'diastolic_bp',
        'fundal_height',
        'fetal_heart_rate',
        'fetal_movement',
        'fetal_presentation',
        'urine_protein',
        'urine_sugar',
        'hemoglobin',
        'next_visit_date',
        'staff_id',
        'midwife_id',
        'clinical_notes',
        'treatment_prescribed',
        'charges',
        'bill_id',
        'payment_status',
        'created_by',
    ];

    protected $casts = [
        'visit_date' => 'date',
        'next_visit_date' => 'date',
        'gestational_age_weeks' => 'decimal:1',
        'weight' => 'decimal:2',
        'fundal_height' => 'decimal:1',
        'hemoglobin' => 'decimal:1',
        'charges' => 'decimal:2',
    ];

    public static function generateVisitNumber(): string
    {
        $year = date('Y');
        $prefix = "ANC-{$year}-";
        $last = static::where('visit_number', 'like', "{$prefix}%")
            ->orderBy('id', 'desc')
            ->first();

        if ($last) {
            $lastNum = (int) substr($last->visit_number, strlen($prefix));
            $nextNum = $lastNum + 1;
        } else {
            $nextNum = 1;
        }

        return $prefix . str_pad($nextNum, 4, '0', STR_PAD_LEFT);
    }

    public function maternity()
    {
        return $this->belongsTo(Maternity::class, 'maternity_id');
    }

    public function patient()
    {
        return $this->belongsTo(Patient::class, 'patient_id');
    }

    public function staff()
    {
        return $this->belongsTo(Staff::class, 'staff_id');
    }

    public function midwife()
    {
        return $this->belongsTo(Staff::class, 'midwife_id');
    }

    public function bill()
    {
        return $this->belongsTo(Bill::class, 'bill_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
