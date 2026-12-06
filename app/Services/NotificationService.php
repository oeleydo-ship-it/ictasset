<?php

namespace App\Services;

use App\Models\Notification;
use App\Models\User;
use App\Support\WorkspaceContext;

class NotificationService
{
    /**
     * Send a notification to a specific user.
     */
    public static function notify(int $userId, string $type, string $title, string $message, array $data = []): Notification
    {
        return Notification::create([
            'user_id' => $userId,
            'type' => $type,
            'title' => $title,
            'message' => $message,
            'data' => $data,
        ]);
    }

    /**
     * Send a notification to all admin users.
     */
    public static function notifyAdmins(string $type, string $title, string $message, array $data = [], ?int $workspaceId = null): void
    {
        $workspaceId ??= WorkspaceContext::id();

        if (! $workspaceId) {
            return;
        }

        $admins = User::forWorkspace($workspaceId)->where('role', 'admin')->where('is_active', true)->where('status', 'active')->get();
        foreach ($admins as $admin) {
            self::notify($admin->id, $type, $title, $message, $data);
        }
    }

    /**
     * Send a notification to all admin and IT staff users.
     */
    public static function notifyStaff(string $type, string $title, string $message, array $data = []): void
    {
        $workspaceId = WorkspaceContext::id();

        if (! $workspaceId) {
            return;
        }

        $staff = User::forWorkspace($workspaceId)->whereIn('role', ['admin', 'it_staff'])->where('is_active', true)->where('status', 'active')->get();
        foreach ($staff as $user) {
            self::notify($user->id, $type, $title, $message, $data);
        }
    }

    // ── Convenience helpers for common events ────────────────────────

    public static function stockAlert(string $itemType, string $itemName, int $available, int $minLevel, string $url = ''): void
    {
        self::notifyStaff(
            'stock_alert',
            "Low Stock: {$itemName}",
            "{$itemType} \"{$itemName}\" is low on stock. Available: {$available}, Min Level: {$minLevel}.",
            ['url' => $url, 'item_type' => $itemType, 'item_name' => $itemName]
        );
    }

    public static function assetAssigned(int $userId, string $assetName, string $assignedTo, string $url = ''): void
    {
        self::notify(
            $userId,
            'assignment',
            "Asset Assigned: {$assetName}",
            "Asset \"{$assetName}\" has been assigned to {$assignedTo}.",
            ['url' => $url]
        );
    }

    public static function maintenanceDue(string $assetName, string $dueDate, string $url = ''): void
    {
        self::notifyStaff(
            'maintenance',
            "Maintenance Due: {$assetName}",
            "Asset \"{$assetName}\" has maintenance scheduled for {$dueDate}.",
            ['url' => $url]
        );
    }

    public static function warrantyExpiring(string $assetName, string $expiryDate, string $url = ''): void
    {
        self::notifyStaff(
            'warranty',
            "Warranty Expiring: {$assetName}",
            "Warranty for \"{$assetName}\" expires on {$expiryDate}.",
            ['url' => $url]
        );
    }

    public static function licenseExpiring(string $licenseName, string $expiryDate, string $url = ''): void
    {
        self::notifyStaff(
            'license',
            "License Expiring: {$licenseName}",
            "Software license \"{$licenseName}\" expires on {$expiryDate}.",
            ['url' => $url]
        );
    }
}
