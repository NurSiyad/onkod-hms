<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LabReportComponentResult extends Model
{
    use HasFactory;

    protected $table = 'lab_report_component_results';

    protected $fillable = [
        'lab_report_id',
        'lab_test_id',
        'component_id',
        'section',
        'component_name',
        'component_code',
        'field_type',
        'unit',
        'normal_range',
        'result_value',
        'remarks',
        'interpretation',
        'sort_order',
    ];

    protected $casts = [
        'sort_order' => 'integer',
    ];

    public function labReport()
    {
        return $this->belongsTo(LabReport::class, 'lab_report_id');
    }

    public function labTest()
    {
        return $this->belongsTo(LabTest::class, 'lab_test_id');
    }

    public function component()
    {
        return $this->belongsTo(LabTestComponent::class, 'component_id');
    }
}
