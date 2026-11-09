<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LabTestComponent extends Model
{
    use HasFactory;

    protected $table = 'lab_test_components';

    protected $fillable = [
        'lab_test_id',
        'section',
        'name',
        'code',
        'field_type',
        'unit',
        'normal_range',
        'min_value',
        'max_value',
        'options',
        'is_required',
        'sort_order',
        'is_active',
    ];

    protected $casts = [
        'options'     => 'array',
        'is_required' => 'boolean',
        'is_active'   => 'boolean',
        'sort_order'  => 'integer',
        'min_value'   => 'decimal:2',
        'max_value'   => 'decimal:2',
    ];

    public function labTest()
    {
        return $this->belongsTo(LabTest::class, 'lab_test_id');
    }

    public function patientResults()
    {
        return $this->hasMany(LabReportComponentResult::class, 'component_id');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('sort_order', 'asc')->orderBy('name', 'asc');
    }
}
