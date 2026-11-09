<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class InvStockRequest extends Model
{
    use HasFactory;

    protected $table = 'inv_stock_requests';

    protected $fillable = [
        'serial_number', 'request_number', 'department_id', 'warehouse_id', 'requested_by',
        'status', 'notes', 'rejection_reason', 'approved_by', 'approved_at',
        'issued_by', 'issued_at'
    ];

    public static function nextSerialNumber(): int
    {
        return \App\Services\DocumentSequenceService::nextSerialNumber(static::class);
    }

    protected $casts = [
        'approved_at' => 'datetime',
        'issued_at' => 'datetime',
    ];

    public function department()
    {
        return $this->belongsTo(Department::class, 'department_id');
    }

    public function warehouse()
    {
        return $this->belongsTo(Warehouse::class, 'warehouse_id');
    }

    public function requester()
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function issuer()
    {
        return $this->belongsTo(User::class, 'issued_by');
    }

    public function items()
    {
        return $this->hasMany(InvStockRequestItem::class, 'stock_request_id');
    }

    public static function generateRequestNumber(): string
    {
        $last = static::orderByDesc('id')->first();
        $num  = $last ? ((int) substr($last->request_number, 4)) + 1 : 1;
        return 'ISR-' . str_pad($num, 5, '0', STR_PAD_LEFT);
    }

    public function getStatusBadgeAttribute(): string
    {
        return match($this->status) {
            'draft'     => '<span class="badge bg-secondary">Draft</span>',
            'submitted' => '<span class="badge bg-warning text-dark">Submitted</span>',
            'approved'  => '<span class="badge bg-info">Approved</span>',
            'issued'    => '<span class="badge bg-success">Issued</span>',
            'rejected'  => '<span class="badge bg-danger">Rejected</span>',
            'cancelled' => '<span class="badge bg-dark">Cancelled</span>',
            default     => '<span class="badge bg-secondary">' . ucfirst($this->status) . '</span>',
        };
    }
}
