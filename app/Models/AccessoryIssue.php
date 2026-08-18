<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AccessoryIssue extends Model
{
    protected $fillable = [
        'accessory_id',
        'accessory_unit_id',
        'issue_type',
        'tracking_type',
        'issued_to_type',
        'issued_to_id',
        'quantity',
        'issued_by',
        'issued_at',
        'expected_return_date',
        'returned_at',
        'returned_by',
        'returned_quantity',
        'status',
        'condition_on_issue',
        'condition_on_return',
        'remarks',
    ];

    protected $casts = [
        'issued_at'            => 'datetime',
        'returned_at'          => 'datetime',
        'expected_return_date' => 'date',
        'returned_quantity'    => 'integer',
    ];

    public function accessory()
    {
        return $this->belongsTo(Accessory::class);
    }

    public function accessoryUnit()
    {
        return $this->belongsTo(AccessoryUnit::class);
    }

    public function issuedByUser()
    {
        return $this->belongsTo(User::class, 'issued_by');
    }

    public function returnedByUser()
    {
        return $this->belongsTo(User::class, 'returned_by');
    }

    public function getIssuedToAttribute(): ?Model
    {
        return match ($this->issued_to_type) {
            'employee'   => Employee::find($this->issued_to_id),
            'department' => Department::find($this->issued_to_id),
            'location'   => Location::find($this->issued_to_id),
            default      => null,
        };
    }

    public function getStatusColorAttribute(): string
    {
        return match ($this->status) {
            'issued'             => 'primary',
            'returned'           => 'success',
            'partially_returned' => 'info',
            'consumed'           => 'secondary',
            'voided'             => 'dark',
            'lost'               => 'danger',
            'damaged'            => 'warning',
            default              => 'secondary',
        };
    }

    public function getRemainingQuantityAttribute(): int
    {
        $returned = (int) ($this->returned_quantity ?? 0);
        return max(0, (int) $this->quantity - $returned);
    }

    public function getHasRemainingToReturnAttribute(): bool
    {
        return $this->issue_type === 'returnable' && $this->remaining_quantity > 0;
    }
}
