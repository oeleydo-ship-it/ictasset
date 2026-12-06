<?php

namespace App\Services;

use App\Models\SoftwareLicense;
use App\Models\SoftwareLicenseAssignment;
use App\Models\SoftwareLicenseKey;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LicenseSeatService
{
    /**
     * Recalculate used_count on every key, then sync parent seat totals.
     */
    public function recalculateSeats(SoftwareLicense $license): void
    {
        $hasKeys = $license->keys()->exists();

        if ($hasKeys) {
            $license->keys()->each(function (SoftwareLicenseKey $key) {
                $key->update([
                    'used_count' => $key->activeAssignments()->sum('seat_count'),
                ]);
            });
        }

        $totalSeats = $hasKeys ? $license->keys()->sum('seat_count') : (int) $license->total_seats;
        $usedSeats = $license->activeAssignments()->sum('seat_count');
        $revokedSeats = $license->licenseAssignments()->where('status', 'revoked')->sum('seat_count');

        $license->update([
            'total_seats' => $totalSeats,
            'used_seats' => $usedSeats,
            'revoked_seats' => $revokedSeats,
        ]);
    }

    /**
     * Compute usable available seats (excluding expired keys).
     */
    public function usableAvailableSeats(SoftwareLicense $license): int
    {
        if (! $license->keys()->exists()) {
            if (in_array($license->status, ['expired', 'suspended', 'inactive'], true)) {
                return 0;
            }

            return max(0, (int) $license->total_seats - (int) $license->used_seats);
        }

        return $license->keys()
            ->whereIn('status', ['active', 'expiring_soon'])
            ->get()
            ->sum(fn (SoftwareLicenseKey $k) => max(0, $k->seat_count - $k->used_count));
    }

    /**
     * Count seats sitting on expired keys (not usable).
     */
    public function expiredSeats(SoftwareLicense $license): int
    {
        return $license->keys()
            ->where('status', 'expired')
            ->sum('seat_count');
    }

    /**
     * Validate that a key can accept a seat assignment.
     *
     * Returns null on success, or a string error message on failure.
     */
    public function validateAssignment(SoftwareLicense $license, ?int $keyId, int $seatCount): ?string
    {
        if ($keyId) {
            $key = SoftwareLicenseKey::where('software_license_id', $license->id)->find($keyId);

            if (! $key) {
                return 'Selected key does not belong to this license.';
            }

            if ($key->status === 'expired') {
                return 'This license key is expired and cannot be assigned.';
            }

            if ($key->status === 'suspended') {
                return 'This license key is suspended and cannot be assigned.';
            }

            if ($key->status === 'inactive') {
                return 'This license key is inactive and cannot be assigned.';
            }

            if ($key->available_seats < $seatCount) {
                return "Not enough available seats on this key. Available: {$key->available_seats}";
            }

            if ($key->status === 'expiring_soon') {
                // Allow but will show warning in UI
                return null;
            }

            return null;
        }

        // No specific key — check overall usable availability
        $usable = $this->usableAvailableSeats($license);
        if ($usable < $seatCount) {
            return "Not enough usable available seats. Usable available: {$usable}";
        }

        if ($license->keys()->exists() && ! $this->autoPickKey($license, $seatCount)) {
            return "No single active license key has {$seatCount} available seats. Select a specific key or assign fewer seats.";
        }

        return null;
    }

    /**
     * Auto-pick the best key for assignment (earliest non-expired key with available seats).
     * Strategy: FIFO by earliest expiry date.
     */
    public function autoPickKey(SoftwareLicense $license, int $seatCount): ?SoftwareLicenseKey
    {
        return $license->keys()
            ->whereIn('status', ['active', 'expiring_soon'])
            ->whereRaw('(seat_count - used_count) >= ?', [$seatCount])
            ->orderByRaw('CASE WHEN expiry_date IS NULL THEN 1 ELSE 0 END, expiry_date ASC')
            ->first();
    }

    /**
     * Perform the seat assignment with key tracking.
     */
    public function assignSeat(
        SoftwareLicense $license,
        array $data,
        ?int $keyId = null
    ): SoftwareLicenseAssignment {
        return DB::transaction(function () use ($license, $data, $keyId) {
            $lockedLicense = SoftwareLicense::query()->lockForUpdate()->findOrFail($license->id);
            $seatCount = (int) ($data['seat_count'] ?? 1);

            if ($keyId) {
                $lockedKey = SoftwareLicenseKey::query()
                    ->where('software_license_id', $lockedLicense->id)
                    ->lockForUpdate()
                    ->find($keyId);
                if (! $lockedKey) {
                    throw ValidationException::withMessages(['software_license_key_id' => 'Selected key does not belong to this license.']);
                }
            }

            if ($error = $this->validateAssignment($lockedLicense, $keyId, $seatCount)) {
                throw ValidationException::withMessages(['seat_count' => $error]);
            }

            // Auto-pick if no key specified
            if (! $keyId && $lockedLicense->keys()->exists()) {
                $autoKey = $this->autoPickKey($lockedLicense, $seatCount);
                if (! $autoKey) {
                    throw ValidationException::withMessages(['seat_count' => "No single active license key has {$seatCount} available seats."]);
                }
                $keyId = $autoKey->id;
            }

            $assignment = SoftwareLicenseAssignment::create(array_merge($data, [
                'software_license_id' => $lockedLicense->id,
                'software_license_key_id' => $keyId,
                'assigned_by' => auth()->id(),
                'assigned_at' => now(),
                'status' => 'assigned',
            ]));

            // Increment key used count
            if ($keyId) {
                $key = SoftwareLicenseKey::query()->lockForUpdate()->find($keyId);
                if ($key) {
                    $key->increment('used_count', $seatCount);
                }
            }

            $this->recalculateSeats($lockedLicense);
            $lockedLicense->syncSeatState();

            return $assignment;
        });
    }

    /**
     * Revoke a seat assignment.
     */
    public function revokeSeat(SoftwareLicenseAssignment $assignment): void
    {
        DB::transaction(function () use ($assignment) {
            $lockedAssignment = SoftwareLicenseAssignment::query()->lockForUpdate()->findOrFail($assignment->id);

            if ($lockedAssignment->status !== 'assigned') {
                throw ValidationException::withMessages(['assignment' => 'Only active seat assignments can be revoked.']);
            }

            $lockedAssignment->update([
                'status' => 'revoked',
                'revoked_by' => auth()->id(),
                'revoked_at' => now(),
                'unassigned_at' => now(),
            ]);

            if ($lockedAssignment->software_license_key_id) {
                $key = SoftwareLicenseKey::query()->lockForUpdate()->find($lockedAssignment->software_license_key_id);
                if ($key) {
                    $key->update([
                        'used_count' => max(0, $key->used_count - $lockedAssignment->seat_count),
                    ]);
                }
            }

            $this->recalculateSeats($lockedAssignment->softwareLicense);
        });
    }
}
