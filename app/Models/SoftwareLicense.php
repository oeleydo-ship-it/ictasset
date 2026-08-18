<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class SoftwareLicense extends Model
{
    use \App\Models\Concerns\BelongsToWorkspace, SoftDeletes;

    protected $fillable = [
        'workspace_id',
        'name',
        'category_id',
        'publisher',
        'version',
        'edition',
        'license_type',
        'assignment_type',
        'billing_cycle',
        'total_seats',
        'used_seats',
        'reserved_seats',
        'revoked_seats',
        'status',
        'compliance_status',
        'purchase_date',
        'activation_date',
        'expiry_date',
        'renewal_due_date',
        'contract_start_date',
        'contract_end_date',
        'next_key_expiry_date',
        'active_keys_count',
        'expiring_soon_keys_count',
        'expired_keys_count',
        'partially_expired',
        'grace_period_days',
        'auto_renew',
        'renewal_cost',
        'cost',
        'currency',
        'supplier_id',
        'reseller',
        'purchase_order_number',
        'invoice_number',
        'contract_number',
        'platform',
        'deployment_method',
        'license_key',
        'notes',
        'is_active',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'purchase_date'            => 'date',
        'activation_date'          => 'date',
        'expiry_date'              => 'date',
        'renewal_due_date'         => 'date',
        'contract_start_date'      => 'date',
        'contract_end_date'        => 'date',
        'next_key_expiry_date'     => 'date',
        'cost'                     => 'decimal:2',
        'renewal_cost'             => 'decimal:2',
        'is_active'                => 'boolean',
        'auto_renew'               => 'boolean',
        'partially_expired'        => 'boolean',
        'total_seats'              => 'integer',
        'used_seats'               => 'integer',
        'reserved_seats'           => 'integer',
        'revoked_seats'            => 'integer',
        'grace_period_days'        => 'integer',
        'active_keys_count'        => 'integer',
        'expiring_soon_keys_count' => 'integer',
        'expired_keys_count'       => 'integer',
    ];

    // ── Relationships ──

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updatedBy()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function keys()
    {
        return $this->hasMany(SoftwareLicenseKey::class);
    }

    public function activeKeys()
    {
        return $this->hasMany(SoftwareLicenseKey::class)->whereIn('status', ['active', 'expiring_soon']);
    }

    public function expiredKeys()
    {
        return $this->hasMany(SoftwareLicenseKey::class)->where('status', 'expired');
    }

    public function expiringSoonKeys()
    {
        return $this->hasMany(SoftwareLicenseKey::class)->where('status', 'expiring_soon');
    }

    public function primaryKey()
    {
        return $this->hasOne(SoftwareLicenseKey::class)->where('is_primary', true);
    }

    public function licenseAssignments()
    {
        return $this->hasMany(SoftwareLicenseAssignment::class);
    }

    public function activeAssignments()
    {
        return $this->hasMany(SoftwareLicenseAssignment::class)->where('status', 'assigned');
    }

    // Legacy relation kept for backward compat
    public function assignments()
    {
        return $this->hasMany(SoftwareLicenseAssignment::class);
    }

    public function renewals()
    {
        return $this->hasMany(SoftwareLicenseRenewal::class)->orderByDesc('renewal_date');
    }

    public function audits()
    {
        return $this->hasMany(SoftwareLicenseAudit::class)->orderByDesc('audit_date');
    }

    // ── Computed Attributes ──

    public function getAvailableSeatsAttribute(): int
    {
        return max(0, $this->total_seats - $this->used_seats - $this->reserved_seats);
    }

    public function getUsableAvailableSeatsAttribute(): int
    {
        return $this->keys()
            ->whereIn('status', ['active', 'expiring_soon'])
            ->get()
            ->sum(fn ($k) => max(0, $k->seat_count - $k->used_count));
    }

    public function getExpiredSeatsAttribute(): int
    {
        return $this->keys()->where('status', 'expired')->sum('seat_count');
    }

    public function getContractExpiryAttribute(): ?\Carbon\Carbon
    {
        return $this->expiry_date;
    }

    public function getIsExpiredAttribute(): bool
    {
        if (!$this->expiry_date) return false;
        $graceDays = $this->grace_period_days ?? 0;
        return now()->greaterThan(\Carbon\Carbon::parse($this->expiry_date)->addDays($graceDays));
    }

    public function getIsExpiringSoonAttribute(): bool
    {
        if (!$this->expiry_date || $this->is_expired) return false;
        $days = (int) now()->startOfDay()->diffInDays(\Carbon\Carbon::parse($this->expiry_date)->startOfDay(), false);
        return $days <= 90;
    }

    public function getDaysUntilExpiryAttribute(): ?int
    {
        if (!$this->expiry_date) return null;
        return (int) now()->startOfDay()->diffInDays(\Carbon\Carbon::parse($this->expiry_date)->startOfDay(), false);
    }

    public function getDaysUntilNextKeyExpiryAttribute(): ?int
    {
        if (!$this->next_key_expiry_date) return null;
        return (int) now()->startOfDay()->diffInDays(\Carbon\Carbon::parse($this->next_key_expiry_date)->startOfDay(), false);
    }

    public function getHasMismatchedKeyExpiryAttribute(): bool
    {
        if (!$this->expiry_date) return false;
        return $this->keys()
            ->whereNotNull('expiry_date')
            ->where('expiry_date', '<', $this->expiry_date)
            ->whereIn('status', ['active', 'expiring_soon'])
            ->exists();
    }

    public function getUtilizationPercentAttribute(): float
    {
        if ($this->total_seats <= 0) return 0;
        return round(($this->used_seats / $this->total_seats) * 100, 1);
    }

    // ── Status & Compliance Helpers ──

    public function recalculateSeats(): void
    {
        app(\App\Services\LicenseSeatService::class)->recalculateSeats($this);
    }

    public function syncSeatState(): void
    {
        $this->recalculateSeats();
        $this->refresh();
        $this->recalculateStatus();
    }

    public function recalculateStatus(): void
    {
        app(\App\Services\LicenseStatusService::class)->recalculateLicense($this);
        $this->refresh();
        $this->recalculateCompliance();
    }

    public function recalculateCompliance(): void
    {
        $compliance = 'compliant';
        if ($this->status === 'expired') {
            $compliance = 'expired';
        } elseif ($this->used_seats > $this->total_seats) {
            $compliance = 'overutilized';
        } elseif ($this->total_seats > 0 && $this->utilization_percent >= 100) {
            $compliance = 'fully_utilized';
        } elseif ($this->total_seats > 0 && $this->utilization_percent < 30) {
            $compliance = 'underutilized';
        }
        $this->update(['compliance_status' => $compliance]);
    }

    // ── Badge Helpers ──

    public function getStatusBadgeAttribute(): string
    {
        return match ($this->status) {
            'active'            => 'success',
            'expired'           => 'danger',
            'expiring_soon'     => 'warning',
            'partially_expired' => 'orange',
            'renewal_due'       => 'info',
            'inactive'          => 'secondary',
            'suspended'         => 'dark',
            'exhausted'         => 'info',
            'overused'          => 'danger',
            default             => 'secondary',
        };
    }

    public function getComplianceBadgeAttribute(): string
    {
        return match ($this->compliance_status) {
            'compliant'      => 'success',
            'underutilized'  => 'info',
            'fully_utilized' => 'warning',
            'overutilized'   => 'danger',
            'expired'        => 'danger',
            default          => 'secondary',
        };
    }

    public function getLicenseTypeLabelAttribute(): string
    {
        return ucfirst(str_replace('_', ' ', $this->license_type ?? ''));
    }

    public function getAssignmentTypeLabelAttribute(): string
    {
        return ucfirst(str_replace('_', ' ', $this->assignment_type ?? ''));
    }
}
