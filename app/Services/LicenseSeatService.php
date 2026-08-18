<?php

namespace App\Services;

use App\Models\SoftwareLicense;
use App\Models\SoftwareLicenseKey;
use App\Models\SoftwareLicenseAssignment;
use Illuminate\Support\Facades\DB;

class LicenseSeatService
{
    /**
     * Recalculate used_count on every key, then sync parent seat totals.
     */
    public function recalculateSeats(SoftwareLicense $license): void
    {
        $license->keys()->each(function (SoftwareLicenseKey $key) {
            $key->update([
                'used_count' => $key->activeAssignments()->sum('seat_count'),
            ]);
        });

        $totalSeats   = $license->keys()->sum('seat_count');
        $usedSeats    = $license->activeAssignments()->sum('seat_count');
        $revokedSeats = $license->licenseAssignments()->where('status', 'revoked')->sum('seat_count');

        $license->update([
            'total_seats'    => $totalSeats,
            'used_seats'     => $usedSeats,
            'revoked_seats'  => $revokedSeats,
        ]);
    }

    /**
     * Compute usable available seats (excluding expired keys).
     */
    public function usableAvailableSeats(SoftwareLicense $license): int
    {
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

            if (!$key) {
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
            // Auto-pick if no key specified
            if (!$keyId) {
                $autoKey = $this->autoPickKey($license, $data['seat_count'] ?? 1);
                $keyId = $autoKey?->id;
            }

            $assignment = SoftwareLicenseAssignment::create(array_merge($data, [
                'software_license_id'     => $license->id,
                'software_license_key_id' => $keyId,
                'assigned_by'             => auth()->id(),
                'assigned_at'             => now(),
                'status'                  => 'assigned',
            ]));

            // Increment key used count
            if ($keyId) {
                $key = SoftwareLicenseKey::find($keyId);
                if ($key) {
                    $key->increment('used_count', $data['seat_count'] ?? 1);
                }
            }

            $this->recalculateSeats($license);

            return $assignment;
        });
    }

    /**
     * Revoke a seat assignment.
     */
    public function revokeSeat(SoftwareLicenseAssignment $assignment): void
    {
        DB::transaction(function () use ($assignment) {
            $assignment->update([
                'status'     => 'revoked',
                'revoked_by' => auth()->id(),
                'revoked_at' => now(),
            ]);

            if ($assignment->software_license_key_id) {
                $key = SoftwareLicenseKey::find($assignment->software_license_key_id);
                if ($key) {
                    $key->update([
                        'used_count' => max(0, $key->used_count - $assignment->seat_count),
                    ]);
                }
            }

            $this->recalculateSeats($assignment->softwareLicense);
        });
    }
}
