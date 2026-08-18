<?php

namespace App\Models;

use App\Models\Concerns\BelongsToWorkspace;
use App\Support\WorkspaceContext;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Setting extends Model
{
    use BelongsToWorkspace, HasFactory;

    protected $fillable = ['workspace_id', 'key', 'value'];

    public static function get($key, $default = null)
    {
        $workspaceId = WorkspaceContext::id() ?? 'global';

        return Cache::rememberForever('setting_'.$workspaceId.'_'.$key, function () use ($key, $default) {
            $query = self::query()->where('key', $key);
            $setting = $query->first();

            return $setting ? $setting->value : $default;
        });
    }

    public static function set($key, $value)
    {
        $workspaceId = WorkspaceContext::id();

        $setting = self::withoutGlobalScope('workspace')->updateOrCreate(
            ['key' => $key, 'workspace_id' => $workspaceId],
            ['value' => $value]
        );

        Cache::forget('setting_'.($workspaceId ?? 'global').'_'.$key);

        return $setting;
    }
}
