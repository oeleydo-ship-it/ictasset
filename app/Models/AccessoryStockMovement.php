<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AccessoryStockMovement extends Model
{
    protected $fillable = [
        'accessory_id',
        'accessory_unit_id',
        'movement_type',
        'quantity',
        'reference_type',
        'reference_id',
        'from_location_id',
        'to_location_id',
        'performed_by',
        'notes',
    ];

    public function accessory()
    {
        return $this->belongsTo(Accessory::class);
    }

    public function accessoryUnit()
    {
        return $this->belongsTo(AccessoryUnit::class);
    }

    public function performedBy()
    {
        return $this->belongsTo(User::class, 'performed_by');
    }

    public function fromLocation()
    {
        return $this->belongsTo(Location::class, 'from_location_id');
    }

    public function toLocation()
    {
        return $this->belongsTo(Location::class, 'to_location_id');
    }

    public function getAssignedToLabelAttribute(): ?string
    {
        if ($this->reference_type !== AccessoryIssue::class || !$this->reference_id) {
            return null;
        }

        $issue = AccessoryIssue::find($this->reference_id);
        if (!$issue) {
            return null;
        }

        $issuedTo = $issue->issued_to;
        if (!$issuedTo) {
            return null;
        }

        $label = match ($issue->issued_to_type) {
            'employee'   => $issuedTo->name ?? null,
            'department' => $issuedTo->name ?? null,
            'location'   => $issuedTo->full_location ?? $issuedTo->name ?? null,
            default      => null,
        };

        return $label ? ucfirst($issue->issued_to_type) . ': ' . $label : null;
    }

    public function getMovementColorAttribute(): string
    {
        return match ($this->movement_type) {
            'stock_in', 'return'             => 'success',
            'stock_out', 'issue', 'dispose'  => 'warning',
            'damage', 'lost'                 => 'danger',
            'adjustment', 'transfer'         => 'info',
            default                          => 'secondary',
        };
    }
}
