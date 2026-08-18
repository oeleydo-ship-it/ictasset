<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LocationTransfer extends Model
{
    protected $fillable = [
        'transferable_type',
        'transferable_id',
        'from_location_id',
        'to_location_id',
        'quantity',
        'transfer_date',
        'transferred_by',
        'received_by',
        'remarks',
    ];

    protected $casts = [
        'transfer_date' => 'date',
    ];

    public function transferable()
    {
        return $this->morphTo();
    }

    public function fromLocation()
    {
        return $this->belongsTo(Location::class, 'from_location_id');
    }

    public function toLocation()
    {
        return $this->belongsTo(Location::class, 'to_location_id');
    }

    public function transferredBy()
    {
        return $this->belongsTo(User::class, 'transferred_by');
    }

    public function receivedBy()
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    public function getTransferableNameAttribute(): string
    {
        $model = $this->transferable;
        if (!$model) return 'Unknown';
        return $model->name ?? ('ID: ' . $this->transferable_id);
    }

    public function getTransferableTypeShortAttribute(): string
    {
        return match ($this->transferable_type) {
            'App\\Models\\Asset'      => 'Asset',
            'App\\Models\\Accessory'  => 'Accessory',
            'App\\Models\\Consumable' => 'Consumable',
            default                   => class_basename($this->transferable_type),
        };
    }
}
