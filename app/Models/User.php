<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Collection;

class User extends Authenticatable
{
    use HasFactory, Notifiable, SoftDeletes;

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'current_workspace_id',
        'avatar',
        'phone',
        'job_title',
        'department_id',
        'location_id',
        'employee_id',
        'is_active',
        'status',
        'last_login_at',
        'last_login_ip',
        'password_changed_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'is_platform_admin' => 'boolean',
            'last_login_at' => 'datetime',
            'password_changed_at' => 'datetime',
        ];
    }

    // ─── Legacy role check helpers (kept for backward compat) ────────
    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isItStaff(): bool
    {
        return $this->role === 'it_staff';
    }

    public function isTechnician(): bool
    {
        return $this->role === 'technician';
    }

    public function isEmployee(): bool
    {
        return $this->role === 'employee';
    }

    public static function getRoles(): array
    {
        return ['admin', 'it_staff', 'technician', 'helpdesk', 'employee', 'manager', 'viewer'];
    }

    public static function getRoleLabel(string $role): string
    {
        return match ($role) {
            'admin' => 'Admin',
            'it_staff' => 'IT Staff',
            'technician' => 'Technician',
            'helpdesk' => 'Helpdesk',
            'employee' => 'Employee',
            'manager' => 'Manager',
            'viewer' => 'Viewer',
            default => ucfirst($role),
        };
    }

    // ─── Relationships ───────────────────────────────────────────────
    public function employee()
    {
        return $this->hasOne(Employee::class);
    }

    public function linkedEmployee()
    {
        return $this->belongsTo(Employee::class, 'employee_id');
    }

    public function department()
    {
        return $this->belongsTo(Department::class);
    }

    public function location()
    {
        return $this->belongsTo(Location::class);
    }

    public function auditLogs()
    {
        return $this->hasMany(AuditLog::class);
    }

    // ─── RBAC Relationships ──────────────────────────────────────────
    public function roles()
    {
        return $this->belongsToMany(Role::class, 'user_role')->withTimestamps();
    }

    public function directPermissions()
    {
        return $this->belongsToMany(Permission::class, 'user_permission')
            ->withPivot('type')
            ->withTimestamps();
    }

    public function teams()
    {
        return $this->belongsToMany(Team::class, 'team_members')
            ->withPivot('role_in_team', 'joined_at', 'left_at', 'is_active')
            ->withTimestamps();
    }

    public function activeTeams()
    {
        return $this->teams()->wherePivot('is_active', true);
    }

    // ─── RBAC Permission Checks ──────────────────────────────────────
    public function hasRole(string $slug): bool
    {
        return $this->roles()->where('slug', $slug)->exists();
    }

    public function hasAnyRole(array $slugs): bool
    {
        return $this->roles()->whereIn('slug', $slugs)->exists();
    }

    public function isPlatformAdmin(): bool
    {
        return (bool) $this->is_platform_admin;
    }

    public function isSuperAdmin(): bool
    {
        return $this->isPlatformAdmin() || $this->hasRole('super-admin');
    }

    public function currentWorkspace()
    {
        return $this->belongsTo(Workspace::class, 'current_workspace_id');
    }

    public function workspaces()
    {
        return $this->belongsToMany(Workspace::class, 'workspace_user')
            ->withPivot('role')
            ->withTimestamps();
    }

    public function scopeForWorkspace(Builder $query, int $workspaceId): Builder
    {
        return $query->whereHas('workspaces', fn (Builder $workspaces): Builder => $workspaces->whereKey($workspaceId))
            ->when(PlatformSetting::isSaas(), fn (Builder $users): Builder => $users->where('is_platform_admin', false));
    }

    public function hasPermission(string $slug): bool
    {
        // Super Admin bypasses all checks
        if ($this->isSuperAdmin()) {
            return true;
        }

        // Check if permission is directly revoked
        $directRevoke = $this->directPermissions()
            ->where('slug', $slug)
            ->wherePivot('type', 'revoke')
            ->exists();

        if ($directRevoke) {
            return false;
        }

        // Check if permission is directly granted
        $directGrant = $this->directPermissions()
            ->where('slug', $slug)
            ->wherePivot('type', 'grant')
            ->exists();

        if ($directGrant) {
            return true;
        }

        // Check role-based permissions
        return $this->roles()
            ->whereHas('permissions', fn ($q) => $q->where('slug', $slug))
            ->exists();
    }

    public function hasAnyPermission(array $slugs): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        foreach ($slugs as $slug) {
            if ($this->hasPermission($slug)) {
                return true;
            }
        }

        return false;
    }

    public function getAllPermissions(): Collection
    {
        if ($this->isSuperAdmin()) {
            return Permission::all();
        }

        // Get role-based permissions
        $rolePermIds = \DB::table('role_permission')
            ->whereIn('role_id', $this->roles()->pluck('roles.id'))
            ->pluck('permission_id');

        // Get direct grants
        $grantedIds = $this->directPermissions()
            ->wherePivot('type', 'grant')
            ->pluck('permissions.id');

        // Get direct revokes
        $revokedIds = $this->directPermissions()
            ->wherePivot('type', 'revoke')
            ->pluck('permissions.id');

        $allIds = $rolePermIds->merge($grantedIds)->unique()->diff($revokedIds);

        return Permission::whereIn('id', $allIds)->get();
    }

    // ─── Status helpers ──────────────────────────────────────────────
    public function getStatusBadgeAttribute(): string
    {
        return match ($this->status) {
            'active' => 'success',
            'inactive' => 'secondary',
            'suspended' => 'danger',
            default => 'secondary',
        };
    }

    public function getStatusLabelAttribute(): string
    {
        return ucfirst($this->status ?? 'active');
    }

    public function getRoleBadgeAttribute(): string
    {
        return match ($this->role) {
            'admin' => 'primary',
            'it_staff' => 'info',
            'technician' => 'warning',
            'helpdesk' => 'success',
            'manager' => 'dark',
            'viewer' => 'secondary',
            'employee' => 'light',
            default => 'secondary',
        };
    }
}
