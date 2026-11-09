<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class InvCategory extends Model
{
    use HasFactory;

    protected $table = 'inv_categories';

    protected $fillable = [
        'name', 'parent_id', 'description', 'status', 'is_pharma',
    ];

    protected $casts = [
        'is_pharma' => 'boolean',
    ];

    /**
     * Returns true when this category is a medicine/pharmaceutical category.
     * Checked via the is_pharma flag rather than string-matching, so adding a
     * new pharma category only requires toggling the flag — no code changes.
     */
    public function isMedicineCategory(): bool
    {
        return (bool) $this->is_pharma;
    }

    public function parent()
    {
        return $this->belongsTo(InvCategory::class, 'parent_id');
    }

    public function children()
    {
        return $this->hasMany(InvCategory::class, 'parent_id');
    }

    public function items()
    {
        return $this->hasMany(InvItem::class, 'category_id');
    }
}
