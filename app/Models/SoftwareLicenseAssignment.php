<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SoftwareLicenseAssignment extends Model
{
    protected $fillable = [
        'software_license_id',
        'software_license_key_id',
        'assignment_target_type',
        'assignment_target_id',
        'assigned_by',
        'assigned_at',
        'revoked_by',
        'revoked_at',
        'unassigned_at',
        'status',
        'seat_count',
        'device_name',
        'hostname',
        'installation_path',
        'version_installed',
        'notes',
    ];

    protected $casts = [
        'assigned_at' => 'datetime',
        'revoked_at' => 'datetime',
        'unassigned_at' => 'datetime',
        'seat_count' => 'integer',
    ];

    public function softwareLicense()
    {
        return $this->belongsTo(SoftwareLicense::class);
    }

    public function licenseKey()
    {
        return $this->belongsTo(SoftwareLicenseKey::class, 'software_license_key_id');
    }

    public function assignedByUser()
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }

    public function revokedByUser()
    {
        return $this->belongsTo(User::class, 'revoked_by');
    }

    // Polymorphic-style target resolution
    public function getTargetAttribute()
    {
        return match ($this->assignment_target_type) {
            'user' => User::find($this->assignment_target_id),
            'employee' => Employee::find($this->assignment_target_id),
            'asset' => Asset::find($this->assignment_target_id),
            'department' => Department::find($this->assignment_target_id),
            'location' => Location::find($this->assignment_target_id),
            default => null,
        };
    }

    public function getTargetNameAttribute(): string
    {
        $target = $this->target;
        if (! $target) {
            return 'Unknown';
        }

        return match ($this->assignment_target_type) {
            'asset' => $target->name.' ('.$target->asset_code.')',
            default => $target->name,
        };
    }

    public function getStatusBadgeAttribute(): string
    {
        return match ($this->status) {
            'assigned' => 'success',
            'revoked' => 'warning',
            'expired' => 'danger',
            'inactive' => 'secondary',
            default => 'secondary',
        };
    }
}
