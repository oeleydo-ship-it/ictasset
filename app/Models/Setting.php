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

    public static function get(string $key, mixed $default = null): mixed
    {
        $workspaceId = WorkspaceContext::id() ?? 'global';

        $cached = Cache::rememberForever('setting_'.$workspaceId.'_'.$key, function () use ($key) {
            $setting = self::query()
                ->where('key', $key)
                ->where('workspace_id', WorkspaceContext::id())
                ->first();

            return [
                'found' => (bool) $setting,
                'value' => $setting?->value,
            ];
        });

        if (is_array($cached) && array_key_exists('found', $cached)) {
            return $cached['found'] ? $cached['value'] : $default;
        }

        return $cached ?? $default;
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
