<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LabTestCategory extends Model
{
    use HasFactory;

    protected $table = 'lab_test_categories';

    protected $fillable = [
        'name',
        'code',
        'description',
        'sort_order',
        'is_active',
    ];

    protected $casts = [
        'is_active'  => 'boolean',
        'sort_order' => 'integer',
    ];

    public function labTests()
    {
        return $this->hasMany(LabTest::class, 'category_id');
    }

    public function activeLabTests()
    {
        return $this->hasMany(LabTest::class, 'category_id')->where('status', true);
    }
}
