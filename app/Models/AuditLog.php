<?php

namespace App\Models;

use App\Models\Concerns\BelongsToWorkspace;
use App\Support\WorkspaceContext;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AuditLog extends Model
{
    use BelongsToWorkspace, HasFactory;

    protected $fillable = [
        'workspace_id',
        'user_id',
        'action',
        'model_type',
        'model_id',
        'description',
        'old_values',
        'new_values',
        'ip_address',
    ];

    protected $casts = [
        'old_values' => 'array',
        'new_values' => 'array',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // Helper to create audit log entries
    public static function log($action, $model = null, $description = null, $oldValues = null, $newValues = null)
    {
        $workspaceId = WorkspaceContext::id();
        if (! $workspaceId && $model && isset($model->workspace_id)) {
            $workspaceId = $model->workspace_id;
        }

        return self::create([
            'workspace_id' => $workspaceId,
            'user_id' => auth()->id(),
            'action' => $action,
            'model_type' => $model ? get_class($model) : 'System',
            'model_id' => $model ? $model->id : null,
            'description' => $description,
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'ip_address' => request()?->ip(),
        ]);
    }
}
