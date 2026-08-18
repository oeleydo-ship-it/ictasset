<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ComponentUnit extends Model
{
    protected $fillable = [
        'component_id', 'serial_number', 'asset_tag',
        'status', 'installed_in_asset_id', 'condition', 'notes',
    ];

    public function component()
    {
        return $this->belongsTo(Component::class);
    }

    public function installedInAsset()
    {
        return $this->belongsTo(Asset::class, 'installed_in_asset_id');
    }

    public function installations()
    {
        return $this->hasMany(ComponentInstallation::class)->latest('performed_at');
    }

    public function getStatusBadgeAttribute(): string
    {
        return match ($this->status) {
            'available' => 'success',
            'installed' => 'primary',
            'damaged'   => 'warning',
            'lost'      => 'danger',
            'retired'   => 'dark',
            default     => 'secondary',
        };
    }
}
