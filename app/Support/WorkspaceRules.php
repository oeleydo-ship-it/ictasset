<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;
use Illuminate\Validation\Rules\Unique;

class WorkspaceRules
{
    /**
     * @param  class-string<Model>  $modelClass
     */
    public static function exists(string $modelClass): Exists
    {
        $model = new $modelClass;
        $workspaceId = WorkspaceContext::id() ?? 0;
        $query = $model->newQuery();

        if ($model instanceof User) {
            $query->forWorkspace($workspaceId);
        } else {
            $query->where($model->qualifyColumn('workspace_id'), $workspaceId);
        }

        return Rule::exists($modelClass, $model->getKeyName())
            ->whereIn($model->getKeyName(), $query->select($model->getQualifiedKeyName()));
    }

    /**
     * @param  class-string<Model>  $modelClass
     */
    public static function unique(string $modelClass, string $column, mixed $ignore = null): Unique
    {
        $model = new $modelClass;
        $workspaceId = WorkspaceContext::id() ?? 0;

        $rule = Rule::unique($model->getTable(), $column)
            ->where('workspace_id', $workspaceId);

        if ($ignore !== null) {
            $rule->ignore($ignore);
        }

        return $rule;
    }
}
