<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MaternityNewborn extends Model
{
    use HasFactory;

    protected $table = 'maternity_newborns';

    protected $fillable = [
        'newborn_number',
        'delivery_id',
        'maternity_id',
        'mother_id',
        'patient_id',
        'baby_name',
        'birth_order',
        'birth_condition',
        'birth_condition_other',
        'gender',
        'birth_date_time',
        'birth_weight_kg',
        'birth_length_cm',
        'head_circumference_cm',
        'apgar_score_1min',
        'apgar_score_5min',
        'apgar_score_10min',
        'gestational_age_at_birth',
        'cry_status',
        'resuscitation_done',
        'birth_defects',
        'vaccines_given',
        'clinical_notes',
        'health_status',
        'created_by',
    ];

    protected $casts = [
        'birth_date_time' => 'datetime',
        'birth_weight_kg' => 'decimal:2',
        'birth_length_cm' => 'decimal:1',
        'head_circumference_cm' => 'decimal:1',
        'gestational_age_at_birth' => 'decimal:1',
        'resuscitation_done' => 'boolean',
        'apgar_score_1min' => 'integer',
        'apgar_score_5min' => 'integer',
        'apgar_score_10min' => 'integer',
    ];

    public static function generateNewbornNumber(): string
    {
        $year = date('Y');
        $prefix = "NB-{$year}-";
        $last = static::where('newborn_number', 'like', "{$prefix}%")
            ->orderBy('id', 'desc')
            ->first();

        if ($last) {
            $lastNum = (int) substr($last->newborn_number, strlen($prefix));
            $nextNum = $lastNum + 1;
        } else {
            $nextNum = 1;
        }

        return $prefix . str_pad($nextNum, 4, '0', STR_PAD_LEFT);
    }

    public function delivery()
    {
        return $this->belongsTo(MaternityDelivery::class, 'delivery_id');
    }

    public function maternity()
    {
        return $this->belongsTo(Maternity::class, 'maternity_id');
    }

    public function mother()
    {
        return $this->belongsTo(Patient::class, 'mother_id');
    }

    public function patient()
    {
        return $this->belongsTo(Patient::class, 'patient_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
