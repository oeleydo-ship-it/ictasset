<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ComponentInstallation extends Model
{
    protected $fillable = [
        'component_id', 'component_unit_id', 'asset_id', 'action', 'quantity',
        'replaced_by_component_id', 'replaced_by_unit_id',
        'performed_by', 'performed_at',
        'condition_before', 'condition_after', 'reason', 'notes',
    ];

    protected $casts = [
        'performed_at' => 'datetime',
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

    public function replacedByComponent()
    {
        return $this->belongsTo(Component::class, 'replaced_by_component_id');
    }

    public function replacedByUnit()
    {
        return $this->belongsTo(ComponentUnit::class, 'replaced_by_unit_id');
    }

    public function performedByUser()
    {
        return $this->belongsTo(User::class, 'performed_by');
    }

    public function getActionBadgeAttribute(): string
    {
        return match ($this->action) {
            'install' => 'success',
            'remove'  => 'warning',
            'replace' => 'info',
            default   => 'secondary',
        };
    }
}
