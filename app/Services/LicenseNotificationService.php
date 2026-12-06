<?php

namespace App\Services;

use App\Models\Notification;
use App\Models\SoftwareLicense;
use App\Models\SoftwareLicenseKey;
use Carbon\Carbon;

class LicenseNotificationService
{
    /**
     * Warning intervals in days.
     */
    public const ALERT_INTERVALS = [90, 60, 30, 7, 0];

    /**
     * Run all expiry alert checks. Called by scheduled command.
     */
    public function sendExpiryAlerts(): array
    {
        $stats = ['key_alerts' => 0, 'contract_alerts' => 0, 'renewal_alerts' => 0];

        $this->sendKeyExpiryAlerts($stats);
        $this->sendContractExpiryAlerts($stats);
        $this->sendRenewalDueAlerts($stats);

        return $stats;
    }

    /**
     * Send alerts for individual key expiry dates.
     */
    protected function sendKeyExpiryAlerts(array &$stats): void
    {
        $keys = SoftwareLicenseKey::with('softwareLicense.workspace')
            ->whereHas('softwareLicense', function ($q) {
                $q->whereDoesntHave('workspace', fn ($wq) => $wq->whereIn('status', ['suspended', 'cancelled']));
            })
            ->whereNotNull('expiry_date')
            ->whereIn('status', ['active', 'expiring_soon'])
            ->get();

        foreach ($keys as $key) {
            $expiryDate = Carbon::parse($key->expiry_date)->startOfDay();
            $daysUntil = (int) now()->startOfDay()->diffInDays($expiryDate, false);

            $interval = $this->matchInterval($daysUntil);
            if ($interval === null) {
                continue;
            }

            $alertKey = "key_expiry_{$key->id}_{$expiryDate->toDateString()}_{$interval}d";

            if ($this->alreadySent($alertKey)) {
                continue;
            }

            $licenseName = $key->softwareLicense->name ?? 'Unknown License';
            $keyLabel = $key->key_label ?? ('Key #'.$key->id);

            if ($interval === 0) {
                $title = 'License key expired';
                $message = "License key {$key->masked_key} ({$keyLabel}) under {$licenseName} has expired.";
            } else {
                $title = "License key expiring in {$interval} days";
                $message = "License key {$key->masked_key} ({$keyLabel}) under {$licenseName} will expire in {$interval} days.";
            }

            $this->notifyAdmins($title, $message, 'license_key_expiry', [
                'software_license_id' => $key->software_license_id,
                'software_license_key_id' => $key->id,
                'days_until_expiry' => $daysUntil,
                'interval' => $interval,
                'alert_key' => $alertKey,
            ], $key->softwareLicense->workspace_id);

            $stats['key_alerts']++;
        }
    }

    /**
     * Send alerts for parent contract expiry dates.
     */
    protected function sendContractExpiryAlerts(array &$stats): void
    {
        $licenses = SoftwareLicense::whereNotNull('expiry_date')
            ->whereDoesntHave('workspace', fn ($wq) => $wq->whereIn('status', ['suspended', 'cancelled']))
            ->whereIn('status', ['active', 'expiring_soon', 'partially_expired'])
            ->get();

        foreach ($licenses as $license) {
            $expiryDate = Carbon::parse($license->expiry_date)->startOfDay();
            $daysUntil = (int) now()->startOfDay()->diffInDays($expiryDate, false);

            $interval = $this->matchInterval($daysUntil);
            if ($interval === null) {
                continue;
            }

            $alertKey = "contract_expiry_{$license->id}_{$expiryDate->toDateString()}_{$interval}d";

            if ($this->alreadySent($alertKey)) {
                continue;
            }

            if ($interval === 0) {
                $title = 'License contract expired';
                $message = "{$license->name} contract has expired.";
            } else {
                $title = "License contract expiring in {$interval} days";
                $message = "{$license->name} contract expires on {$license->expiry_date->format('M d, Y')} ({$interval} days).";
            }

            $this->notifyAdmins($title, $message, 'license_contract_expiry', [
                'software_license_id' => $license->id,
                'days_until_expiry' => $daysUntil,
                'interval' => $interval,
                'alert_key' => $alertKey,
            ], $license->workspace_id);

            $stats['contract_alerts']++;
        }
    }

    /**
     * Send alerts for renewal due dates.
     */
    protected function sendRenewalDueAlerts(array &$stats): void
    {
        $licenses = SoftwareLicense::whereNotNull('renewal_due_date')
            ->whereDoesntHave('workspace', fn ($wq) => $wq->whereIn('status', ['suspended', 'cancelled']))
            ->whereIn('status', ['active', 'expiring_soon', 'partially_expired'])
            ->get();

        foreach ($licenses as $license) {
            $renewalDate = Carbon::parse($license->renewal_due_date)->startOfDay();
            $daysUntil = (int) now()->startOfDay()->diffInDays($renewalDate, false);

            $interval = $this->matchInterval($daysUntil);
            if ($interval === null) {
                continue;
            }

            $alertKey = "renewal_due_{$license->id}_{$renewalDate->toDateString()}_{$interval}d";

            if ($this->alreadySent($alertKey)) {
                continue;
            }

            if ($interval === 0) {
                $title = 'License renewal due today';
                $message = "{$license->name} renewal is due today.";
            } else {
                $title = "License renewal due in {$interval} days";
                $message = "{$license->name} renewal is due on {$license->renewal_due_date->format('M d, Y')} ({$interval} days).";
            }

            $this->notifyAdmins($title, $message, 'license_renewal_due', [
                'software_license_id' => $license->id,
                'days_until_renewal' => $daysUntil,
                'interval' => $interval,
                'alert_key' => $alertKey,
            ], $license->workspace_id);

            $stats['renewal_alerts']++;
        }
    }

    /**
     * Match days-until to the nearest alert interval.
     */
    protected function matchInterval(int $daysUntil): ?int
    {
        foreach (self::ALERT_INTERVALS as $interval) {
            if ($daysUntil === $interval) {
                return $interval;
            }
        }

        return null;
    }

    /**
     * Check if this specific alert was already sent (prevent duplicates).
     */
    protected function alreadySent(string $alertKey): bool
    {
        return Notification::where('type', 'like', 'license_%')
            ->where('data->alert_key', $alertKey)
            ->exists();
    }

    /**
     * Send notification to all admin users.
     */
    protected function notifyAdmins(string $title, string $message, string $type, array $data = [], ?int $workspaceId = null): void
    {
        NotificationService::notifyAdmins($type, $title, $message, $data, $workspaceId);
    }
}
