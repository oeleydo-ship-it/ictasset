<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UpdateLog extends Model
{
    protected $fillable = [
        'version', 'previous_version', 'type', 'source', 'file_name',
        'description', 'changelog', 'migrations_run', 'files_updated',
        'status', 'error_message', 'backup_path', 'applied_by', 'applied_at',
    ];

    protected $casts = [
        'migrations_run' => 'boolean',
        'applied_at'     => 'datetime',
    ];

    public function appliedByUser()
    {
        return $this->belongsTo(User::class, 'applied_by');
    }

    public function getStatusBadgeAttribute(): string
    {
        return match ($this->status) {
            'completed'   => 'success',
            'applying'    => 'info',
            'pending'     => 'warning',
            'failed'      => 'danger',
            'rolled_back' => 'secondary',
            default       => 'secondary',
        };
    }
}
