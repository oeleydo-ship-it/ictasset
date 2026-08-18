<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AssetAudit extends Model
{
    protected $fillable = [
        'asset_id',
        'audit_date',
        'audit_status',
        'audited_by',
        'location_id',
        'condition_found',
        'notes',
    ];

    protected $casts = [
        'audit_date' => 'date',
    ];

    public function asset()
    {
        return $this->belongsTo(Asset::class);
    }

    public function auditedBy()
    {
        return $this->belongsTo(User::class, 'audited_by');
    }

    public function location()
    {
        return $this->belongsTo(Location::class);
    }

    public function getStatusColorAttribute(): string
    {
        return match ($this->audit_status) {
            'verified'  => 'success',
            'missing'   => 'danger',
            'damaged'   => 'warning',
            'relocated' => 'info',
            'pending'   => 'secondary',
            default     => 'secondary',
        };
    }
}
