<?php

namespace App\Models;

use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Model;

class Assignment extends Model
{
    use BelongsToWorkspace;

    protected $fillable = [
        'workspace_id',
        'asset_id',
        'assignment_type',
        'employee_id',
        'location_id',
        'department_id',
        'assigned_by',
        'assigned_date',
        'expected_return_date',
        'returned_date',
        'condition_on_issue',
        'condition_on_return',
        'purpose',
        'status',
        'notes',
        'return_notes',
        'acknowledged',
        'acknowledged_at',
        'acknowledgment_signature',
        'transferred_from_id',
    ];

    protected $casts = [
        'assigned_date' => 'date',
        'expected_return_date' => 'date',
        'returned_date' => 'date',
        'acknowledged_at' => 'datetime',
        'acknowledged' => 'boolean',
    ];

    // ── Relationships ────────────────────────────────────────────

    public function asset()
    {
        return $this->belongsTo(Asset::class)->withTrashed();
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public function location()
    {
        return $this->belongsTo(Location::class);
    }

    public function department()
    {
        return $this->belongsTo(Department::class);
    }

    public function assignedByUser()
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }

    public function transferredFrom()
    {
        return $this->belongsTo(Assignment::class, 'transferred_from_id');
    }

    // ── Scopes ───────────────────────────────────────────────────

    public function scopeActive($query)
    {
        return $query->whereIn('status', ['assigned', 'deployed']);
    }

    public function scopeOverdue($query)
    {
        return $query->whereIn('status', ['assigned', 'deployed'])
            ->whereNotNull('expected_return_date')
            ->where('expected_return_date', '<', now());
    }

    // ── Accessors ────────────────────────────────────────────────

    public function getAssignedToNameAttribute(): string
    {
        return match ($this->assignment_type) {
            'employee' => $this->employee?->name ?? '-',
            'location' => $this->location?->full_location ?? $this->location?->name ?? '-',
            'department' => $this->department?->name ?? '-',
            default => '-',
        };
    }

    public function getAssignedToLabelAttribute(): string
    {
        $icon = match ($this->assignment_type) {
            'employee' => 'bi-person',
            'location' => 'bi-geo-alt',
            'department' => 'bi-building',
            default => 'bi-dash',
        };

        return '<i class="bi '.$icon.' me-1"></i>'.e($this->assigned_to_name);
    }

    public function getIsOverdueAttribute(): bool
    {
        if (! $this->expected_return_date) {
            return false;
        }
        if (in_array($this->status, ['returned', 'transferred', 'cancelled'])) {
            return false;
        }

        return $this->expected_return_date->isPast();
    }

    public function getStatusBadgeAttribute(): string
    {
        if ($this->is_overdue && in_array($this->status, ['assigned', 'deployed'])) {
            return 'danger';
        }

        return match ($this->status) {
            'assigned' => 'primary',
            'deployed' => 'info',
            'returned' => 'success',
            'overdue' => 'danger',
            'transferred' => 'warning',
            'cancelled' => 'secondary',
            default => 'secondary',
        };
    }

    public function getStatusLabelAttribute(): string
    {
        if ($this->is_overdue && in_array($this->status, ['assigned', 'deployed'])) {
            return 'Overdue';
        }

        return ucfirst($this->status);
    }

    public function getTypeBadgeAttribute(): string
    {
        return match ($this->assignment_type) {
            'employee' => 'primary',
            'location' => 'info',
            'department' => 'warning',
            default => 'secondary',
        };
    }
}
