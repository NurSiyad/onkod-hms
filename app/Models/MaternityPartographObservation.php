<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MaternityPartographObservation extends Model
{
    use HasFactory;

    protected $table = 'maternity_partograph_observations';

    protected $fillable = [
        'partograph_id',
        'recorded_at',
        'fetal_heart_rate',
        'amniotic_fluid',
        'moulding',
        'cervix_dilation',
        'fetal_head_descent',
        'contractions_count',
        'contractions_duration',
        'contractions_intensity_seconds',
        'pulse',
        'systolic_bp',
        'diastolic_bp',
        'temperature',
        'urine_protein',
        'urine_glucose',
        'urine_acetone',
        'urine_volume_ml',
        'oxytocin_units',
        'oxytocin_drops_per_min',
        'iv_fluids',
        'drugs_given',
        'remarks',
        'recorded_by',
    ];

    protected $casts = [
        'recorded_at'                    => 'datetime',
        'cervix_dilation'                => 'decimal:1',
        'temperature'                    => 'decimal:2',
        'oxytocin_units'                 => 'decimal:2',
        'fetal_heart_rate'               => 'integer',
        'fetal_head_descent'             => 'integer',
        'contractions_count'             => 'integer',
        'contractions_intensity_seconds' => 'integer',
        'pulse'                          => 'integer',
        'systolic_bp'                    => 'integer',
        'diastolic_bp'                   => 'integer',
        'urine_volume_ml'                => 'integer',
        'oxytocin_drops_per_min'         => 'integer',
    ];

    public function partograph()
    {
        return $this->belongsTo(MaternityPartograph::class, 'partograph_id');
    }

    public function recordedBy()
    {
        return $this->belongsTo(Staff::class, 'recorded_by');
    }

    public function amnioticFluidLabel(): string
    {
        return match ($this->amniotic_fluid) {
            'I'     => 'Intact (I)',
            'C'     => 'Clear (C)',
            'M'     => 'Meconium-stained (M)',
            'B'     => 'Blood-stained (B)',
            'A'     => 'Absent (A)',
            default => $this->amniotic_fluid ?? '—',
        };
    }

    public function mouldingLabel(): string
    {
        return match ($this->moulding) {
            '0'     => '0 - Bones separated',
            '+'     => '+ - Bones touching',
            '++'    => '++ - Overlapping reducible',
            '+++'   => '+++ - Overlapping irreducible',
            default => $this->moulding ?? '—',
        };
    }
}
