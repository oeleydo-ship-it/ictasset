<?php

namespace App\Services;

use App\Exceptions\QuotaExceededException;
use App\Models\Accessory;
use App\Models\Asset;
use App\Models\AssetDocument;
use App\Models\AssetModel;
use App\Models\Brand;
use App\Models\Component;
use App\Models\Consumable;
use App\Models\Employee;
use App\Models\ItemRequest;
use App\Models\Location;
use App\Models\MaintenanceRecord;
use App\Models\Plan;
use App\Models\PlatformSetting;
use App\Models\SoftwareLicense;
use App\Models\User;
use App\Models\Workspace;
use App\Models\WorkspaceInvitation;
use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class WorkspaceQuotaService
{
    /**
     * Quota resource definitions mapped to their plan/workspace column and labels.
     *
     * @var array<string, array{column: string, label: string, unit: string}>
     */
    public const RESOURCES = [
        'assets' => ['column' => 'max_assets', 'label' => 'Assets', 'unit' => ''],
        'users' => ['column' => 'max_users', 'label' => 'Users', 'unit' => ''],
        'employees' => ['column' => 'max_employees', 'label' => 'Employees', 'unit' => ''],
        'locations' => ['column' => 'max_locations', 'label' => 'Locations', 'unit' => ''],
        'licenses' => ['column' => 'max_licenses', 'label' => 'Software Licenses', 'unit' => ''],
        'accessories' => ['column' => 'max_accessories', 'label' => 'Accessories', 'unit' => ''],
        'consumables' => ['column' => 'max_consumables', 'label' => 'Consumables', 'unit' => ''],
        'components' => ['column' => 'max_components', 'label' => 'Components', 'unit' => ''],
        'storage_mb' => ['column' => 'max_storage_mb', 'label' => 'File Storage', 'unit' => 'MB'],
    ];

    /**
     * @return array{
     *     assets_used: int,
     *     assets_limit: ?int,
     *     assets_percent: int,
     *     users_used: int,
     *     users_limit: ?int,
     *     users_percent: int,
     *     resources: array<string, array{
     *         label: string,
     *         unit: string,
     *         used: int,
     *         limit: ?int,
     *         percent: int,
     *         remaining: ?int,
     *         is_over_limit: bool,
     *         is_near_limit: bool
     *     }>
     * }
     */
    public function usage(Workspace $workspace): array
    {
        $plan = $workspace->currentSubscription()?->plan;
        $resources = [];

        foreach (self::RESOURCES as $key => $meta) {
            $limit = $this->limitFor($workspace, $key, $plan);
            $used = $this->usedFor($workspace, $key);
            $percent = $limit ? min(100, (int) round(($used / $limit) * 100)) : 0;
            $remaining = $limit !== null ? max(0, $limit - $used) : null;

            $resources[$key] = [
                'label' => $meta['label'],
                'unit' => $meta['unit'],
                'used' => $used,
                'limit' => $limit,
                'percent' => $percent,
                'remaining' => $remaining,
                'is_over_limit' => $limit !== null && $used > $limit,
                'is_near_limit' => $limit !== null && $percent >= 80,
            ];
        }

        return [
            'assets_used' => $resources['assets']['used'],
            'assets_limit' => $resources['assets']['limit'],
            'assets_percent' => $resources['assets']['percent'],
            'users_used' => $resources['users']['used'],
            'users_limit' => $resources['users']['limit'],
            'users_percent' => $resources['users']['percent'],
            'resources' => $resources,
        ];
    }

    public function limitFor(Workspace $workspace, string $resource, ?Plan $plan = null): ?int
    {
        $column = self::RESOURCES[$resource]['column'] ?? 'max_'.$resource;
        $plan ??= $workspace->currentSubscription()?->plan;

        $override = $workspace->{$column} ?? null;
        if ($override !== null && (int) $override > 0) {
            return (int) $override;
        }

        $planLimit = $plan?->{$column} ?? null;

        return ($planLimit !== null && (int) $planLimit > 0) ? (int) $planLimit : null;
    }

    public function usedFor(Workspace $workspace, string $resource): int
    {
        $workspaceId = $workspace->id;

        return match ($resource) {
            'assets' => Asset::forWorkspace($workspaceId)->count(),
            'users' => User::query()->forWorkspace($workspaceId)->count(),
            'employees' => Employee::forWorkspace($workspaceId)->count(),
            'locations' => Location::forWorkspace($workspaceId)->count(),
            'licenses' => SoftwareLicense::forWorkspace($workspaceId)->count(),
            'accessories' => Accessory::forWorkspace($workspaceId)->count(),
            'consumables' => Consumable::forWorkspace($workspaceId)->count(),
            'components' => Component::forWorkspace($workspaceId)->count(),
            'storage_mb' => (int) round($this->storageUsedBytes($workspace) / 1048576),
            default => 0,
        };
    }

    public function storageUsedBytes(Workspace $workspace): int
    {
        $workspaceId = $workspace->id;
        $bytes = (int) AssetDocument::whereHas('asset', fn ($q) => $q->forWorkspace($workspaceId))->sum('file_size');

        $paths = collect([$workspace->logo])
            ->merge(Asset::forWorkspace($workspaceId)->whereNotNull('image')->pluck('image'))
            ->merge(AssetModel::forWorkspace($workspaceId)->whereNotNull('image')->pluck('image'))
            ->merge(Brand::forWorkspace($workspaceId)->whereNotNull('logo')->pluck('logo'))
            ->merge(Component::forWorkspace($workspaceId)->whereNotNull('image')->pluck('image'))
            ->merge(Component::forWorkspace($workspaceId)->whereNotNull('attachment')->pluck('attachment'))
            ->merge(Consumable::forWorkspace($workspaceId)->whereNotNull('image')->pluck('image'))
            ->merge(Consumable::forWorkspace($workspaceId)->whereNotNull('attachment')->pluck('attachment'))
            ->merge(Employee::forWorkspace($workspaceId)->whereNotNull('photo')->pluck('photo'))
            ->merge(User::query()->forWorkspace($workspaceId)->whereNotNull('avatar')->pluck('avatar'))
            ->merge(MaintenanceRecord::forWorkspace($workspaceId)->whereNotNull('attachment')->pluck('attachment'))
            ->merge(ItemRequest::forWorkspace($workspaceId)->whereNotNull('attachment')->pluck('attachment'))
            ->filter()
            ->unique();

        $disk = Storage::disk('public');
        foreach ($paths as $path) {
            if ($disk->exists($path)) {
                $bytes += (int) $disk->size($path);
            }
        }

        return $bytes;
    }

    public function canCreate(Workspace $workspace, string $resource, int $adding = 1): bool
    {
        if (PlatformSetting::isSingleCompany()) {
            return true;
        }

        $limit = $this->limitFor($workspace, $resource);
        if ($limit === null) {
            return true;
        }

        return ($this->usedFor($workspace, $resource) + $adding) <= $limit;
    }

    public function canInviteUser(Workspace $workspace, int $adding = 1): bool
    {
        if (PlatformSetting::isSingleCompany()) {
            return true;
        }

        $limit = $this->limitFor($workspace, 'users');
        if ($limit === null) {
            return true;
        }

        $used = $this->usedFor($workspace, 'users');
        $pendingInvites = WorkspaceInvitation::query()
            ->where('workspace_id', $workspace->id)
            ->whereNull('accepted_at')
            ->where('expires_at', '>', now())
            ->count();

        return ($used + $pendingInvites + $adding) <= $limit;
    }

    public function canUploadBytes(Workspace $workspace, int $bytes): bool
    {
        if (PlatformSetting::isSingleCompany() || $bytes <= 0) {
            return true;
        }

        $limitMb = $this->limitFor($workspace, 'storage_mb');
        if ($limitMb === null) {
            return true;
        }

        return ($this->storageUsedBytes($workspace) + $bytes) <= ($limitMb * 1048576);
    }

    public function canCreateAsset(Workspace $workspace, int $adding = 1): bool
    {
        return $this->canCreate($workspace, 'assets', $adding);
    }

    public function canCreateUser(Workspace $workspace, int $adding = 1): bool
    {
        return $this->canCreate($workspace, 'users', $adding);
    }

    public function quotaExceededMessage(Workspace $workspace, string $resource): string
    {
        $meta = self::RESOURCES[$resource] ?? ['label' => ucfirst($resource), 'unit' => ''];
        $limit = $this->limitFor($workspace, $resource);
        $unitSuffix = $meta['unit'] !== '' ? ' '.$meta['unit'] : '';

        return "{$meta['label']} quota reached ({$limit}{$unitSuffix} maximum on your current plan). Please upgrade your plan to add more.";
    }

    /**
     * Lock the workspace row and check the resource quota inside an atomic transaction.
     */
    public function withLock(Workspace $workspace, string $resource, int $adding, Closure $callback): mixed
    {
        return DB::transaction(function () use ($workspace, $resource, $adding, $callback) {
            $locked = Workspace::query()->lockForUpdate()->findOrFail($workspace->id);

            if (! $this->canCreate($locked, $resource, $adding)) {
                throw new QuotaExceededException($this->quotaExceededMessage($locked, $resource));
            }

            return $callback($locked);
        });
    }

    /**
     * Check whether downgrading or switching to $targetPlan would violate current usage.
     *
     * @return array<int, string>
     */
    public function downgradeConflicts(Workspace $workspace, Plan $targetPlan): array
    {
        $conflicts = [];

        foreach (self::RESOURCES as $key => $meta) {
            $column = $meta['column'];
            $override = $workspace->{$column} ?? null;
            $limit = ($override !== null && (int) $override > 0)
                ? (int) $override
                : (($targetPlan->{$column} !== null && (int) $targetPlan->{$column} > 0) ? (int) $targetPlan->{$column} : null);

            if ($limit === null) {
                continue;
            }

            $used = $this->usedFor($workspace, $key);
            if ($used > $limit) {
                $unit = $meta['unit'] !== '' ? ' '.$meta['unit'] : '';
                $conflicts[] = "{$meta['label']} ({$used}{$unit} in use vs {$limit}{$unit} allowed)";
            }
        }

        return $conflicts;
    }
}
