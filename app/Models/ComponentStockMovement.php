<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ComponentStockMovement extends Model
{
    protected $fillable = [
        'component_id', 'component_unit_id', 'type', 'quantity',
        'stock_before', 'stock_after', 'asset_id',
        'from_location_id', 'to_location_id',
        'performed_by', 'reference', 'reason',
    ];

    public function component()
    {
        return $this->belongsTo(Component::class);
    }

    public function componentUnit()
    {
        return $this->belongsTo(ComponentUnit::class);
    }

    public function asset()
    {
        return $this->belongsTo(Asset::class);
    }

    public function fromLocation()
    {
        return $this->belongsTo(Location::class, 'from_location_id');
    }

    public function toLocation()
    {
        return $this->belongsTo(Location::class, 'to_location_id');
    }

    public function performedBy()
    {
        return $this->belongsTo(User::class, 'performed_by');
    }

    public function getTypeBadgeAttribute(): string
    {
        return match ($this->type) {
            'stock_in'   => 'success',
            'stock_out'  => 'danger',
            'install'    => 'primary',
            'remove'     => 'warning',
            'return'     => 'info',
            'adjustment' => 'secondary',
            'damaged'    => 'warning',
            'lost'       => 'danger',
            'transfer'   => 'dark',
            default      => 'secondary',
        };
    }

    public function getTypeLabelAttribute(): string
    {
        return ucwords(str_replace('_', ' ', $this->type));
    }
}
