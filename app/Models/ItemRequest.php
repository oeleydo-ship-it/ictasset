<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class ItemRequest extends Model
{
    use HasFactory, \App\Models\Concerns\BelongsToWorkspace;

    protected $table = 'item_requests';

    protected $fillable = [
        'workspace_id',
        'request_number', 'requested_by', 'request_type', 'department_id', 'location_id',
        'priority', 'status', 'purpose', 'justification', 'needed_by_date',
        'reviewed_by', 'reviewed_at', 'approved_by', 'approved_at',
        'rejected_by', 'rejected_at', 'rejection_reason',
        'fulfilled_by', 'fulfilled_at', 'notes', 'attachment',
    ];

    protected $casts = [
        'needed_by_date' => 'date',
        'reviewed_at'    => 'datetime',
        'approved_at'    => 'datetime',
        'rejected_at'    => 'datetime',
        'fulfilled_at'   => 'datetime',
    ];

    // ─── Relationships ────────────────────────────────────────────

    public function requester()
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function department()
    {
        return $this->belongsTo(Department::class);
    }

    public function location()
    {
        return $this->belongsTo(Location::class);
    }

    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function rejector()
    {
        return $this->belongsTo(User::class, 'rejected_by');
    }

    public function fulfiller()
    {
        return $this->belongsTo(User::class, 'fulfilled_by');
    }

    public function items()
    {
        return $this->hasMany(RequestItem::class, 'request_id');
    }

    public function comments()
    {
        return $this->hasMany(RequestComment::class, 'request_id');
    }

    // ─── Scopes ───────────────────────────────────────────────────

    public function scopePending($query)
    {
        return $query->whereIn('status', ['submitted', 'under_review']);
    }

    public function scopeApproved($query)
    {
        return $query->whereIn('status', ['approved', 'partially_approved']);
    }

    public function scopeOpen($query)
    {
        return $query->whereNotIn('status', ['fulfilled', 'rejected', 'cancelled']);
    }

    public function scopeForUser($query, $userId)
    {
        return $query->where('requested_by', $userId);
    }

    // ─── Helpers ──────────────────────────────────────────────────

    public static function generateRequestNumber(): string
    {
        $prefix = 'REQ-' . date('Ym') . '-';
        $last = static::where('request_number', 'like', $prefix . '%')
            ->orderByDesc('request_number')
            ->value('request_number');

        $seq = $last ? ((int) substr($last, strlen($prefix)) + 1) : 1;

        return $prefix . str_pad($seq, 4, '0', STR_PAD_LEFT);
    }

    public function getStatusBadgeAttribute(): string
    {
        return match ($this->status) {
            'draft'               => 'secondary',
            'submitted'           => 'primary',
            'under_review'        => 'info',
            'approved'            => 'success',
            'partially_approved'  => 'warning',
            'rejected'            => 'danger',
            'fulfilled'           => 'success',
            'partially_fulfilled' => 'warning',
            'cancelled'           => 'secondary',
            default               => 'secondary',
        };
    }

    public function getPriorityBadgeAttribute(): string
    {
        return match ($this->priority) {
            'low'    => 'secondary',
            'medium' => 'primary',
            'high'   => 'warning',
            'urgent' => 'danger',
            default  => 'secondary',
        };
    }

    public function getStatusLabelAttribute(): string
    {
        return ucwords(str_replace('_', ' ', $this->status));
    }

    public function getPriorityLabelAttribute(): string
    {
        return ucfirst($this->priority);
    }

    public function canBeEdited(): bool
    {
        return in_array($this->status, ['draft', 'submitted']);
    }

    public function canBeCancelled(): bool
    {
        return in_array($this->status, ['draft', 'submitted', 'under_review']);
    }

    public function canBeApproved(): bool
    {
        return in_array($this->status, ['submitted', 'under_review']);
    }

    public function canBeFulfilled(): bool
    {
        return in_array($this->status, ['approved', 'partially_approved', 'partially_fulfilled']);
    }
}
