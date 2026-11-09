<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BloodIssue extends Model
{
    protected $fillable = [
        'issue_number', 'patient_id', 'blood_request_id', 'blood_group',
        'units_issued', 'issue_date', 'issued_by_id', 'billing_status',
        'bill_id', 'notes',
    ];

    protected $casts = [
        'issue_date' => 'date',
    ];

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function bloodRequest()
    {
        return $this->belongsTo(BloodRequest::class);
    }

    public function issuedBy()
    {
        return $this->belongsTo(User::class, 'issued_by_id');
    }

    public function bill()
    {
        return $this->belongsTo(Bill::class);
    }

    public static function generateIssueNumber(): string
    {
        $last = static::orderBy('id', 'desc')->first();
        $next = ($last && preg_match('/BSI-(\d+)/', $last->issue_number ?? '', $m))
            ? (int) $m[1] + 1
            : (static::count() + 1);
        return 'BSI-' . str_pad($next, 5, '0', STR_PAD_LEFT);
    }
}
