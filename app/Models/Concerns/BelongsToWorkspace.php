<?php

namespace App\Models\Concerns;

use App\Models\Workspace;
use App\Support\WorkspaceContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

trait BelongsToWorkspace
{
    public static function bootBelongsToWorkspace(): void
    {
        static::addGlobalScope('workspace', function (Builder $query) {
            $workspaceId = WorkspaceContext::id();

            if ($workspaceId) {
                $query->where($query->getModel()->getTable().'.workspace_id', $workspaceId);
            }
        });

        static::creating(function (Model $model) {
            if (! $model->workspace_id && WorkspaceContext::id()) {
                $model->workspace_id = WorkspaceContext::id();
            }
        });
    }

    public function workspace()
    {
        return $this->belongsTo(Workspace::class);
    }

    public function scopeForWorkspace(Builder $query, int $workspaceId): Builder
    {
        return $query->withoutGlobalScope('workspace')->where($query->getModel()->getTable().'.workspace_id', $workspaceId);
    }
}
