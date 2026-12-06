<?php

namespace App\Services;

use App\Models\Accessory;
use App\Models\Asset;
use App\Models\Component;
use App\Models\Consumable;
use App\Models\Notification;
use App\Models\Workspace;
use Carbon\Carbon;

class InventoryAlertService
{
    /**
     * Scan all active/trial workspaces and send deduplicated warranty and low-stock alerts.
     *
     * @return array{warranty_alerts: int, low_stock_alerts: int}
     */
    public function sendAlerts(): array
    {
        $stats = ['warranty_alerts' => 0, 'low_stock_alerts' => 0];

        $workspaces = Workspace::query()
            ->whereIn('status', ['active', 'trial'])
            ->get();

        foreach ($workspaces as $workspace) {
            $this->sendWarrantyAlerts($workspace, $stats);
            $this->sendLowStockAlerts($workspace, $stats);
        }

        return $stats;
    }

    /**
     * @param  array{warranty_alerts: int, low_stock_alerts: int}  $stats
     */
    protected function sendWarrantyAlerts(Workspace $workspace, array &$stats): void
    {
        $assets = Asset::forWorkspace($workspace->id)
            ->whereNotNull('warranty_end')
            ->whereNotIn('status', ['retired', 'disposed', 'lost', 'stolen'])
            ->whereDate('warranty_end', '>=', today())
            ->whereDate('warranty_end', '<=', today()->addDays(30))
            ->get();

        foreach ($assets as $asset) {
            $warrantyDate = Carbon::parse($asset->warranty_end)->toDateString();
            $daysLeft = (int) today()->diffInDays(Carbon::parse($asset->warranty_end)->startOfDay(), false);
            $window = $daysLeft <= 7 ? 7 : 30;
            $alertKey = "warranty_expiry_{$asset->id}_{$warrantyDate}_{$window}d";

            if ($this->alreadySent($alertKey)) {
                continue;
            }

            NotificationService::notifyAdmins(
                'warranty',
                "Warranty expiring in {$daysLeft} day(s): {$asset->asset_code}",
                "Asset {$asset->name} ({$asset->asset_code}) warranty expires on {$warrantyDate}.",
                [
                    'asset_id' => $asset->id,
                    'url' => route('assets.show', $asset),
                    'alert_key' => $alertKey,
                ],
                $workspace->id
            );

            $stats['warranty_alerts']++;
        }
    }

    /**
     * @param  array{warranty_alerts: int, low_stock_alerts: int}  $stats
     */
    protected function sendLowStockAlerts(Workspace $workspace, array &$stats): void
    {
        $monthBucket = now()->format('Y-m');

        $groups = [
            ['type' => 'accessory', 'model' => Accessory::class, 'route' => 'accessories.show', 'label' => 'Accessory'],
            ['type' => 'consumable', 'model' => Consumable::class, 'route' => 'consumables.show', 'label' => 'Consumable'],
            ['type' => 'component', 'model' => Component::class, 'route' => 'components.show', 'label' => 'Component'],
        ];

        foreach ($groups as $group) {
            $modelClass = $group['model'];
            $items = $modelClass::forWorkspace($workspace->id)
                ->where('status', 'active')
                ->where('min_stock_level', '>', 0)
                ->whereColumn('available_quantity', '<=', 'min_stock_level')
                ->get();

            foreach ($items as $item) {
                $alertKey = "low_stock_{$group['type']}_{$item->id}_{$monthBucket}";
                if ($this->alreadySent($alertKey)) {
                    continue;
                }

                NotificationService::notifyAdmins(
                    'stock_alert',
                    "Low stock {$group['label']}: {$item->name}",
                    "{$item->name} has {$item->available_quantity} unit(s) remaining (minimum level: {$item->min_stock_level}).",
                    [
                        'item_type' => $group['type'],
                        'item_id' => $item->id,
                        'url' => route($group['route'], $item),
                        'alert_key' => $alertKey,
                    ],
                    $workspace->id
                );

                $stats['low_stock_alerts']++;
            }
        }
    }

    protected function alreadySent(string $alertKey): bool
    {
        return Notification::query()
            ->where('data->alert_key', $alertKey)
            ->exists();
    }
}
