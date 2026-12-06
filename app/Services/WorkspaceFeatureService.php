<?php

namespace App\Services;

use App\Models\Plan;
use App\Models\PlatformSetting;
use App\Models\Workspace;

class WorkspaceFeatureService
{
    public function allows(?Workspace $workspace, string $feature): bool
    {
        if (PlatformSetting::isSingleCompany() || ! $workspace) {
            return true;
        }

        $overrides = $workspace->feature_overrides;
        if (is_array($overrides) && array_key_exists($feature, $overrides) && $overrides[$feature] !== null) {
            return (bool) $overrides[$feature];
        }

        $plan = $workspace->currentSubscription()?->plan;

        if (! $plan) {
            return true;
        }

        return $plan->hasFeature($feature);
    }

    /**
     * Return every catalog feature with its effective enabled state and source for the workspace.
     *
     * @return array<string, array{label: string, category: string, description: string, enabled: bool, source: string}>
     */
    public function allFor(?Workspace $workspace): array
    {
        $overrides = $workspace?->feature_overrides ?? [];
        $plan = $workspace?->currentSubscription()?->plan;
        $result = [];

        foreach (Plan::FEATURE_CATALOG as $key => $meta) {
            if (PlatformSetting::isSingleCompany() || ! $workspace) {
                $enabled = true;
                $source = 'standalone';
            } elseif (is_array($overrides) && array_key_exists($key, $overrides) && $overrides[$key] !== null) {
                $enabled = (bool) $overrides[$key];
                $source = 'override';
            } elseif ($plan) {
                $enabled = $plan->hasFeature($key);
                $source = 'plan';
            } else {
                $enabled = true;
                $source = 'default';
            }

            $result[$key] = [
                'label' => $meta['label'],
                'category' => $meta['category'],
                'description' => $meta['description'],
                'enabled' => $enabled,
                'source' => $source,
            ];
        }

        return $result;
    }

    public function minimumPlanFor(string $feature): ?Plan
    {
        return Plan::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('price_monthly')
            ->get()
            ->first(fn (Plan $plan): bool => $plan->hasFeature($feature));
    }

    public function upgradeMessage(?Workspace $workspace, string $feature): string
    {
        $label = Plan::FEATURE_CATALOG[$feature]['label'] ?? ucfirst(str_replace('_', ' ', $feature));
        $planName = $workspace?->currentSubscription()?->plan?->name;
        $recommended = $this->minimumPlanFor($feature);

        $prefix = $planName
            ? "{$label} is not included in the {$planName} plan."
            : "{$label} is not available on your current plan.";

        if ($recommended && $recommended->name !== $planName) {
            return "{$prefix} Upgrade to {$recommended->name} or higher to unlock this feature.";
        }

        return "{$prefix} Please upgrade your workspace plan to unlock this feature.";
    }
}
