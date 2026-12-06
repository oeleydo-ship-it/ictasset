<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class SoftwareLicenseKey extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'software_license_id',
        'key_label',
        'license_key',
        'seat_count',
        'used_count',
        'expiry_date',
        'activation_date',
        'renewal_due_date',
        'is_overridden_expiry',
        'grace_period_days',
        'auto_renew',
        'last_checked_at',
        'status',
        'is_primary',
        'notes',
    ];

    protected $casts = [
        'expiry_date' => 'date',
        'activation_date' => 'date',
        'renewal_due_date' => 'date',
        'last_checked_at' => 'datetime',
        'is_primary' => 'boolean',
        'is_overridden_expiry' => 'boolean',
        'auto_renew' => 'boolean',
        'seat_count' => 'integer',
        'used_count' => 'integer',
        'grace_period_days' => 'integer',
    ];

    public function softwareLicense()
    {
        return $this->belongsTo(SoftwareLicense::class);
    }

    public function assignments()
    {
        return $this->hasMany(SoftwareLicenseAssignment::class);
    }

    public function activeAssignments()
    {
        return $this->hasMany(SoftwareLicenseAssignment::class)->where('status', 'assigned');
    }

    public function getMaskedKeyAttribute(): string
    {
        $key = $this->license_key;
        if (strlen($key) <= 8) {
            return str_repeat('•', strlen($key));
        }

        return substr($key, 0, 4).str_repeat('•', strlen($key) - 8).substr($key, -4);
    }

    public function getAvailableSeatsAttribute(): int
    {
        return max(0, $this->seat_count - $this->used_count);
    }

    public function getUsableAvailableSeatsAttribute(): int
    {
        if (in_array($this->status, ['expired', 'suspended', 'inactive'])) {
            return 0;
        }

        return $this->available_seats;
    }

    public function getDaysUntilExpiryAttribute(): ?int
    {
        if (! $this->expiry_date) {
            return null;
        }

        return (int) now()->startOfDay()->diffInDays(Carbon::parse($this->expiry_date)->startOfDay(), false);
    }

    public function getEffectiveGraceDaysAttribute(): int
    {
        return $this->grace_period_days ?? $this->softwareLicense?->grace_period_days ?? 0;
    }

    public function getIsExpiredAttribute(): bool
    {
        if (! $this->expiry_date) {
            return false;
        }
        $effective = Carbon::parse($this->expiry_date)->addDays($this->effective_grace_days);

        return now()->greaterThan($effective);
    }

    public function getIsExpiringSoonAttribute(): bool
    {
        if (! $this->expiry_date || $this->is_expired) {
            return false;
        }

        return $this->days_until_expiry !== null && $this->days_until_expiry <= 90;
    }

    public function getIsPerpetualAttribute(): bool
    {
        return $this->expiry_date === null;
    }

    public function getExpiryLabelAttribute(): string
    {
        if ($this->is_perpetual) {
            return 'Perpetual';
        }
        if ($this->is_expired) {
            return 'Expired';
        }
        $graceDays = $this->effective_grace_days;
        if ($graceDays > 0 && $this->expiry_date && now()->greaterThan(Carbon::parse($this->expiry_date)) && now()->lte(Carbon::parse($this->expiry_date)->addDays($graceDays))) {
            return 'In Grace Period';
        }
        if ($this->is_expiring_soon) {
            return 'Expiring Soon';
        }

        return 'Active';
    }

    public function getStatusBadgeAttribute(): string
    {
        return match ($this->status) {
            'active' => 'success',
            'expiring_soon' => 'warning',
            'expired' => 'danger',
            'suspended' => 'secondary',
            'inactive' => 'secondary',
            'revoked' => 'warning',
            default => 'secondary',
        };
    }
}
