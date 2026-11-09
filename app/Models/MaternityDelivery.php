<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MaternityDelivery extends Model
{
    use HasFactory;

    protected $table = 'maternity_deliveries';

    protected $fillable = [
        'delivery_number',
        'maternity_id',
        'patient_id',
        'admission_id',
        'labour_start_time',
        'delivery_date',
        'delivery_type',
        'attending_doctor_id',
        'attending_midwife_id',
        'anesthetist_id',
        'episiotomy',
        'episiotomy_repair_status',
        'perineal_tear',
        'blood_loss_ml',
        'placenta_delivery_mode',
        'placenta_complete',
        'complications',
        'notes',
        'delivery_status',
        'charges',
        'bill_id',
        'created_by',
    ];

    protected $casts = [
        'labour_start_time' => 'datetime',
        'delivery_date' => 'datetime',
        'episiotomy' => 'boolean',
        'placenta_complete' => 'boolean',
        'blood_loss_ml' => 'decimal:1',
        'charges' => 'decimal:2',
    ];

    public static function generateDeliveryNumber(): string
    {
        $year = date('Y');
        $prefix = "DEL-{$year}-";
        $last = static::where('delivery_number', 'like', "{$prefix}%")
            ->orderBy('id', 'desc')
            ->first();

        if ($last) {
            $lastNum = (int) substr($last->delivery_number, strlen($prefix));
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

    public function anesthetist()
    {
        return $this->belongsTo(Staff::class, 'anesthetist_id');
    }

    public function newborns()
    {
        return $this->hasMany(MaternityNewborn::class, 'delivery_id')->orderBy('birth_date_time', 'desc');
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
