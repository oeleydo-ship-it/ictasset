<?php

namespace App\Services;

use App\Models\SoftwareLicense;
use App\Models\SoftwareLicenseKey;
use Carbon\Carbon;

class LicenseStatusService
{
    /**
     * Default warning windows in days for expiring-soon detection.
     */
    public const WARNING_WINDOWS = [90, 60, 30, 7];

    /**
     * Default warning threshold (outermost window).
     */
    public const DEFAULT_WARNING_DAYS = 90;

    /**
     * Recalculate a single key's status based on its expiry_date and grace period.
     */
    public function recalculateKeyStatus(SoftwareLicenseKey $key): string
    {
        if ($key->status === 'suspended' || $key->status === 'inactive') {
            return $key->status;
        }

        $expiryDate = $key->expiry_date;

        // Perpetual key (no expiry)
        if (! $expiryDate) {
            return 'active';
        }

        $graceDays = $key->grace_period_days ?? $key->softwareLicense->grace_period_days ?? 0;
        $effectiveExpiry = Carbon::parse($expiryDate)->addDays($graceDays);

        if (now()->greaterThan($effectiveExpiry)) {
            return 'expired';
        }

        if (now()->greaterThan(Carbon::parse($expiryDate))) {
            // In grace period — still treat as expiring_soon
            return 'expiring_soon';
        }

        if (Carbon::parse($expiryDate)->diffInDays(now(), false) <= self::DEFAULT_WARNING_DAYS
            && Carbon::parse($expiryDate)->isFuture()) {
            // Within warning window
            $daysUntil = (int) now()->diffInDays(Carbon::parse($expiryDate), false);
            if ($daysUntil <= self::DEFAULT_WARNING_DAYS) {
                return 'expiring_soon';
            }
        }

        return 'active';
    }

    /**
     * Recalculate and persist the status for a single key.
     */
    public function updateKeyStatus(SoftwareLicenseKey $key): void
    {
        $newStatus = $this->recalculateKeyStatus($key);
        if ($key->status !== $newStatus) {
            $key->update(['status' => $newStatus, 'last_checked_at' => now()]);
        } else {
            $key->update(['last_checked_at' => now()]);
        }
    }

    /**
     * Recalculate all key statuses for a license, then derive parent status.
     */
    public function recalculateLicense(SoftwareLicense $license): void
    {
        $keys = $license->keys()->with('softwareLicense')->get();

        $activeCount = 0;
        $expiringSoonCount = 0;
        $expiredCount = 0;
        $nextKeyExpiry = null;

        foreach ($keys as $key) {
            $this->updateKeyStatus($key);

            match ($key->status) {
                'active' => $activeCount++,
                'expiring_soon' => $expiringSoonCount++,
                'expired' => $expiredCount++,
                default => null,
            };

            // Compute next key expiry from active/expiring_soon keys
            if (in_array($key->status, ['active', 'expiring_soon']) && $key->expiry_date) {
                if (! $nextKeyExpiry || Carbon::parse($key->expiry_date)->lt(Carbon::parse($nextKeyExpiry))) {
                    $nextKeyExpiry = $key->expiry_date;
                }
            }
        }

        $partiallyExpired = $expiredCount > 0 && ($activeCount > 0 || $expiringSoonCount > 0);

        // Derive parent status
        $status = $this->deriveParentStatus($license, $activeCount, $expiringSoonCount, $expiredCount, $keys->count());

        $license->update([
            'active_keys_count' => $activeCount,
            'expiring_soon_keys_count' => $expiringSoonCount,
            'expired_keys_count' => $expiredCount,
            'partially_expired' => $partiallyExpired,
            'next_key_expiry_date' => $nextKeyExpiry,
            'status' => $status,
        ]);
    }

    /**
     * Derive the parent license status from child key states and contract dates.
     */
    protected function deriveParentStatus(
        SoftwareLicense $license,
        int $activeCount,
        int $expiringSoonCount,
        int $expiredCount,
        int $totalKeys
    ): string {
        // If manually set to inactive/suspended, respect that
        if (in_array($license->status, ['suspended'])) {
            return $license->status;
        }

        // If no keys exist, fall back to contract-level logic
        if ($totalKeys === 0) {
            return $this->deriveStatusFromContract($license);
        }

        // All keys expired
        if ($expiredCount > 0 && $activeCount === 0 && $expiringSoonCount === 0) {
            return 'expired';
        }

        // Some expired, some still active
        if ($expiredCount > 0 && ($activeCount > 0 || $expiringSoonCount > 0)) {
            return 'partially_expired';
        }

        // No expired, but some expiring soon
        if ($expiringSoonCount > 0) {
            return 'expiring_soon';
        }

        // All keys suspended or inactive (zero active/expiring/expired keys)
        if ($activeCount === 0 && $expiringSoonCount === 0 && $expiredCount === 0) {
            return $license->keys()->where('status', 'suspended')->exists() ? 'suspended' : 'inactive';
        }

        // Check renewal due
        if ($license->renewal_due_date && Carbon::parse($license->renewal_due_date)->lte(now()->addDays(self::DEFAULT_WARNING_DAYS))) {
            // Still active keys but renewal approaching
            if ($activeCount > 0) {
                return 'active'; // renewal_due is informational
            }
        }

        // Overused / exhausted checks
        if ($license->used_seats > $license->total_seats) {
            return 'overused';
        }

        if ($license->total_seats > 0 && $license->available_seats <= 0) {
            return 'exhausted';
        }

        if (! $license->is_active) {
            return 'inactive';
        }

        return 'active';
    }

    /**
     * Status derivation when no keys exist (pure contract-level).
     */
    protected function deriveStatusFromContract(SoftwareLicense $license): string
    {
        if ($license->expiry_date) {
            $graceDays = $license->grace_period_days ?? 0;
            $expiryDate = Carbon::parse($license->expiry_date);
            $effectiveExpiry = $expiryDate->copy()->addDays($graceDays);

            if (now()->greaterThan($effectiveExpiry)) {
                return 'expired';
            }

            if (now()->greaterThan($expiryDate)) {
                return 'expiring_soon';
            }

            $daysUntil = (int) now()->diffInDays($expiryDate, false);
            if ($daysUntil <= self::DEFAULT_WARNING_DAYS && $expiryDate->isFuture()) {
                return 'expiring_soon';
            }
        }

        if ($license->used_seats > $license->total_seats) {
            return 'overused';
        }

        if ($license->total_seats > 0 && $license->available_seats <= 0) {
            return 'exhausted';
        }

        if (! $license->is_active) {
            return 'inactive';
        }

        return 'active';
    }

    /**
     * Batch recalculate all licenses.
     */
    public function recalculateAll(): int
    {
        $count = 0;
        SoftwareLicense::with('keys')->chunk(100, function ($licenses) use (&$count) {
            foreach ($licenses as $license) {
                $this->recalculateLicense($license);
                $count++;
            }
        });

        return $count;
    }

    /**
     * Get the days-until-expiry for a key.
     */
    public function daysUntilKeyExpiry(SoftwareLicenseKey $key): ?int
    {
        if (! $key->expiry_date) {
            return null;
        }

        return (int) now()->diffInDays(Carbon::parse($key->expiry_date), false);
    }

    /**
     * Check which warning window a key falls into: 90, 60, 30, 7, 0 (expired), or null (safe).
     */
    public function getExpiryWarningLevel(SoftwareLicenseKey $key): ?int
    {
        $days = $this->daysUntilKeyExpiry($key);
        if ($days === null) {
            return null;
        }
        if ($days <= 0) {
            return 0;
        }
        foreach (array_reverse(self::WARNING_WINDOWS) as $window) {
            if ($days <= $window) {
                return $window;
            }
        }

        return null;
    }
}
