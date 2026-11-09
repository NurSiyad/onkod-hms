<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BloodDonation extends Model
{
    protected $fillable = [
        'donation_number', 'blood_donor_id', 'blood_group',
        'collection_date', 'collection_time', 'quantity', 'bag_number',
        'expiry_date', 'collection_staff_id', 'collection_location', 'status', 'remarks',
    ];

    protected $casts = [
        'collection_date' => 'date',
        'expiry_date'     => 'date',
    ];

    public function donor()
    {
        return $this->belongsTo(BloodDonor::class, 'blood_donor_id');
    }

    public function collectionStaff()
    {
        return $this->belongsTo(Staff::class, 'collection_staff_id');
    }

    public static function generateDonationNumber(): string
    {
        $last = static::orderBy('id', 'desc')->first();
        $next = ($last && preg_match('/DON-(\d+)/', $last->donation_number ?? '', $m))
            ? (int) $m[1] + 1
            : (static::count() + 1);
        return 'DON-' . str_pad($next, 5, '0', STR_PAD_LEFT);
    }

    public function getStatusBadgeAttribute(): string
    {
        return match ($this->status) {
            'approved'  => '<span class="badge bg-success">Approved</span>',
            'pending'   => '<span class="badge bg-warning text-dark">Pending</span>',
            'rejected'  => '<span class="badge bg-danger">Rejected</span>',
            'expired'   => '<span class="badge bg-secondary">Expired</span>',
            'discarded' => '<span class="badge bg-dark">Discarded</span>',
            default     => '<span class="badge bg-secondary">' . ucfirst($this->status) . '</span>',
        };
    }
}
