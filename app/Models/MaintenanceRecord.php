<?php

namespace App\Models;

use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Model;

class MaintenanceRecord extends Model
{
    use BelongsToWorkspace;

    public const TYPES = [
        'preventive', 'corrective', 'repair', 'inspection',
        'upgrade', 'cleaning', 'replacement',
    ];

    public const STATUSES = [
        'scheduled', 'pending', 'ongoing', 'completed', 'cancelled', 'on_hold',
    ];

    public const PRIORITIES = ['low', 'medium', 'high', 'critical'];

    protected $fillable = [
        'workspace_id',
        'asset_id',
        'title',
        'type',
        'description',
        'issue_reported',
        'priority',
        'service_provider',
        'technician',
        'cost',
        'warranty_claim',
        'claim_number',
        'start_date',
        'due_date',
        'end_date',
        'completion_date',
        'downtime_hours',
        'status',
        'previous_asset_status',
        'result',
        'parts_replaced',
        'notes',
        'attachment',
        'created_by',
    ];

    protected $casts = [
        'start_date' => 'date',
        'due_date' => 'date',
        'end_date' => 'date',
        'completion_date' => 'date',
        'cost' => 'decimal:2',
        'downtime_hours' => 'decimal:2',
        'warranty_claim' => 'boolean',
    ];

    // ── Relationships ────────────────────────────────────────────

    public function asset()
    {
        return $this->belongsTo(Asset::class)->withTrashed();
    }

    public function createdByUser()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    // ── Scopes ───────────────────────────────────────────────────

    public function scopeActive($query)
    {
        return $query->whereIn('status', ['scheduled', 'pending', 'ongoing', 'on_hold']);
    }

    public function scopeCompleted($query)
    {
        return $query->where('status', 'completed');
    }

    public function scopeOverdue($query)
    {
        return $query->whereIn('status', ['scheduled', 'pending', 'ongoing'])
            ->whereNotNull('due_date')
            ->where('due_date', '<', now());
    }

    // ── Accessors ────────────────────────────────────────────────

    public function getStatusBadgeAttribute(): string
    {
        return match ($this->status) {
            'scheduled' => 'secondary',
            'pending' => 'warning',
            'ongoing' => 'info',
            'completed' => 'success',
            'cancelled' => 'dark',
            'on_hold' => 'warning',
            default => 'secondary',
        };
    }

    public function getPriorityBadgeAttribute(): string
    {
        return match ($this->priority) {
            'critical' => 'danger',
            'high' => 'warning',
            'medium' => 'info',
            'low' => 'secondary',
            default => 'secondary',
        };
    }

    public function getTypeLabelAttribute(): string
    {
        return ucfirst(str_replace('_', ' ', $this->type ?? ''));
    }

    public function getIsOverdueAttribute(): bool
    {
        if (! $this->due_date) {
            return false;
        }
        if (in_array($this->status, ['completed', 'cancelled'])) {
            return false;
        }

        return $this->due_date->isPast();
    }

    public function getEffectiveEndDateAttribute()
    {
        return $this->completion_date ?? $this->end_date;
    }
}
