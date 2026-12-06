<?php

namespace App\Models;

use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Employee extends Model
{
    use BelongsToWorkspace, HasFactory, SoftDeletes;

    protected $fillable = [
        'workspace_id',
        'user_id',
        'employee_code',
        'name',
        'first_name', 'middle_name', 'last_name',
        'email', 'work_email',
        'phone', 'alternate_phone',
        'photo',
        'department_id',
        'designation', 'job_title',
        'location_id',
        'manager_id', 'team_id',
        'employment_type', 'status',
        'joining_date', 'end_date',
        'is_active',
        'address', 'city', 'state', 'country', 'postal_code',
        'emergency_contact_name', 'emergency_contact_phone',
        'notes',
    ];

    protected $casts = [
        'joining_date' => 'date',
        'end_date' => 'date',
        'is_active' => 'boolean',
    ];

    public const STATUSES = ['active', 'inactive', 'on_leave', 'resigned', 'terminated'];

    public const EMPLOYMENT_TYPES = ['full_time', 'part_time', 'contract', 'intern'];

    // ─── Relationships ────────────────────────────────────────────

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function department()
    {
        return $this->belongsTo(Department::class);
    }

    public function location()
    {
        return $this->belongsTo(Location::class);
    }

    public function manager()
    {
        return $this->belongsTo(Employee::class, 'manager_id');
    }

    public function subordinates()
    {
        return $this->hasMany(Employee::class, 'manager_id');
    }

    public function team()
    {
        return $this->belongsTo(Team::class);
    }

    public function assignments()
    {
        return $this->hasMany(Assignment::class);
    }

    public function activeAssignments()
    {
        return $this->hasMany(Assignment::class)->where('status', 'assigned');
    }

    public function licenseAssignments()
    {
        return $this->hasMany(SoftwareLicenseAssignment::class, 'assignment_target_id')
            ->where('assignment_target_type', 'employee');
    }

    public function activeLicenseAssignments()
    {
        return $this->hasMany(SoftwareLicenseAssignment::class, 'assignment_target_id')
            ->where('assignment_target_type', 'employee')
            ->where('status', 'assigned');
    }

    public function stockTransactions()
    {
        return $this->hasMany(StockTransaction::class);
    }

    // ─── Accessors ────────────────────────────────────────────────

    public function getFullNameAttribute(): string
    {
        if ($this->first_name || $this->last_name) {
            return trim(collect([$this->first_name, $this->middle_name, $this->last_name])->filter()->implode(' '));
        }

        return $this->name ?? '';
    }

    public function getDisplayNameAttribute(): string
    {
        return $this->full_name ?: $this->name;
    }

    public function getInitialsAttribute(): string
    {
        $words = explode(' ', $this->display_name);
        $initials = collect($words)->take(2)->map(fn ($w) => strtoupper(substr($w, 0, 1)))->implode('');

        return $initials ?: '?';
    }

    public function getStatusBadgeAttribute(): string
    {
        return match ($this->status ?? 'active') {
            'active' => 'success',
            'inactive' => 'secondary',
            'on_leave' => 'warning',
            'resigned' => 'dark',
            'terminated' => 'danger',
            default => 'secondary',
        };
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status ?? 'active') {
            'active' => 'Active',
            'inactive' => 'Inactive',
            'on_leave' => 'On Leave',
            'resigned' => 'Resigned',
            'terminated' => 'Terminated',
            default => ucfirst($this->status ?? 'active'),
        };
    }

    public function getEmploymentTypeLabelAttribute(): string
    {
        return match ($this->employment_type ?? 'full_time') {
            'full_time' => 'Full Time',
            'part_time' => 'Part Time',
            'contract' => 'Contract',
            'intern' => 'Intern',
            default => ucfirst($this->employment_type ?? 'full_time'),
        };
    }

    public function getJobTitleDisplayAttribute(): string
    {
        return $this->job_title ?? $this->designation ?? '—';
    }

    public function getFullLocationLabelAttribute(): string
    {
        return $this->location?->full_location ?? $this->location?->name ?? '—';
    }
}
