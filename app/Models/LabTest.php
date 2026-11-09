<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LabTest extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'category_id',
        'category',
        'cost',
        'description',
        'status',
    ];

    protected $casts = [
        'cost'   => 'decimal:2',
        'status' => 'boolean',
    ];

    public function testCategory()
    {
        return $this->belongsTo(LabTestCategory::class, 'category_id');
    }

    public function categoryRelation()
    {
        return $this->testCategory();
    }

    public function labReports()
    {
        return $this->hasMany(LabReport::class);
    }

    public function labReportTests()
    {
        return $this->belongsToMany(LabReport::class, 'lab_report_test')
            ->withPivot(['result_value', 'normal_range', 'remarks', 'interpretation'])
            ->withTimestamps();
    }

    public function sections()
    {
        return $this->hasMany(LabTestSection::class, 'lab_test_id')
            ->orderBy('sort_order', 'asc')
            ->orderBy('id', 'asc');
    }

    public function activeSections()
    {
        return $this->hasMany(LabTestSection::class, 'lab_test_id')
            ->where('is_active', true)
            ->orderBy('sort_order', 'asc')
            ->orderBy('id', 'asc');
    }

    public function components()
    {
        return $this->hasMany(LabTestComponent::class, 'lab_test_id')
            ->orderBy('sort_order', 'asc')
            ->orderBy('name', 'asc');
    }

    public function activeComponents()
    {
        return $this->hasMany(LabTestComponent::class, 'lab_test_id')
            ->where('is_active', true)
            ->orderBy('sort_order', 'asc')
            ->orderBy('name', 'asc');
    }

    public function componentResults()
    {
        return $this->hasMany(LabReportComponentResult::class, 'lab_test_id');
    }

    public function hasComponents(): bool
    {
        return $this->relationLoaded('components')
            ? $this->components->isNotEmpty()
            : $this->components()->exists();
    }

    /**
     * Fallback accessor to guarantee category name is always available
     */
    public function getCategoryNameAttribute(): string
    {
        return $this->testCategory?->name ?? $this->category ?? 'UNCATEGORIZED';
    }
}
