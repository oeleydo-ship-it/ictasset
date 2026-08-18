<?php

namespace App\Services;

use App\Models\SoftwareLicense;
use App\Models\SoftwareLicenseKey;
use App\Models\SoftwareLicenseRenewal;
use App\Models\AuditLog;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class LicenseRenewalService
{
    /**
     * Renew the parent license (contract-level).
     *
     * @param string $keyUpdateStrategy  all_keys | matching_keys | no_keys
     */
    public function renewParentLicense(
        SoftwareLicense $license,
        array $data,
        string $keyUpdateStrategy = 'no_keys'
    ): SoftwareLicenseRenewal {
        return DB::transaction(function () use ($license, $data, $keyUpdateStrategy) {
            $renewal = SoftwareLicenseRenewal::create([
                'software_license_id'       => $license->id,
                'software_license_key_id'   => null,
                'renewal_type'              => 'parent_license',
                'key_update_strategy'       => $keyUpdateStrategy,
                'renewal_date'              => $data['renewal_date'],
                'previous_expiry_date'      => $license->expiry_date,
                'new_expiry_date'           => $data['new_expiry_date'],
                'previous_renewal_due_date' => $license->renewal_due_date,
                'new_renewal_due_date'      => $data['new_renewal_due_date'] ?? null,
                'renewal_cost'              => $data['renewal_cost'] ?? null,
                'supplier_id'               => $data['supplier_id'] ?? null,
                'invoice_number'            => $data['invoice_number'] ?? null,
                'purchase_order_number'     => $data['purchase_order_number'] ?? null,
                'processed_by'              => auth()->id(),
                'notes'                     => $data['notes'] ?? null,
            ]);

            // Update parent license dates
            $license->update([
                'expiry_date'      => $data['new_expiry_date'],
                'renewal_due_date' => $data['new_renewal_due_date']
                    ?? Carbon::parse($data['new_expiry_date'])->subDays(30)->toDateString(),
            ]);

            // Apply key update strategy
            if ($keyUpdateStrategy === 'all_keys') {
                $license->keys()->each(function (SoftwareLicenseKey $key) use ($data) {
                    $key->update([
                        'expiry_date'          => $data['new_expiry_date'],
                        'renewal_due_date'     => $data['new_renewal_due_date'] ?? null,
                        'is_overridden_expiry' => false,
                    ]);
                });
            } elseif ($keyUpdateStrategy === 'matching_keys') {
                // Only update keys whose expiry matched the old parent expiry
                $oldExpiry = $renewal->previous_expiry_date;
                $license->keys()
                    ->where(function ($q) use ($oldExpiry) {
                        $q->whereNull('expiry_date')
                          ->orWhereDate('expiry_date', $oldExpiry);
                    })
                    ->where('is_overridden_expiry', false)
                    ->each(function (SoftwareLicenseKey $key) use ($data) {
                        $key->update([
                            'expiry_date'      => $data['new_expiry_date'],
                            'renewal_due_date' => $data['new_renewal_due_date'] ?? null,
                        ]);
                    });
            }
            // 'no_keys' — do nothing to keys

            AuditLog::log('renewed', $license, "License '{$license->name}' contract renewed until {$data['new_expiry_date']}");

            // Recalculate statuses
            app(LicenseStatusService::class)->recalculateLicense($license);

            return $renewal;
        });
    }

    /**
     * Renew an individual key.
     */
    public function renewKey(
        SoftwareLicense $license,
        SoftwareLicenseKey $key,
        array $data
    ): SoftwareLicenseRenewal {
        return DB::transaction(function () use ($license, $key, $data) {
            $renewal = SoftwareLicenseRenewal::create([
                'software_license_id'       => $license->id,
                'software_license_key_id'   => $key->id,
                'renewal_type'              => 'individual_key',
                'renewal_date'              => $data['renewal_date'],
                'previous_expiry_date'      => $key->expiry_date,
                'new_expiry_date'           => $data['new_expiry_date'],
                'previous_renewal_due_date' => $key->renewal_due_date,
                'new_renewal_due_date'      => $data['new_renewal_due_date'] ?? null,
                'renewal_cost'              => $data['renewal_cost'] ?? null,
                'supplier_id'               => $data['supplier_id'] ?? null,
                'invoice_number'            => $data['invoice_number'] ?? null,
                'purchase_order_number'     => $data['purchase_order_number'] ?? null,
                'processed_by'              => auth()->id(),
                'notes'                     => $data['notes'] ?? null,
            ]);

            $key->update([
                'expiry_date'          => $data['new_expiry_date'],
                'renewal_due_date'     => $data['new_renewal_due_date'] ?? null,
                'is_overridden_expiry' => true,
            ]);

            AuditLog::log('key_renewed', $license, "Key '{$key->key_label}' renewed until {$data['new_expiry_date']}");

            app(LicenseStatusService::class)->recalculateLicense($license);

            return $renewal;
        });
    }

    /**
     * Bulk-renew selected keys.
     */
    public function renewSelectedKeys(
        SoftwareLicense $license,
        array $keyIds,
        array $data
    ): array {
        $renewals = [];

        DB::transaction(function () use ($license, $keyIds, $data, &$renewals) {
            foreach ($keyIds as $keyId) {
                $key = SoftwareLicenseKey::where('software_license_id', $license->id)->find($keyId);
                if (!$key) continue;

                $renewals[] = SoftwareLicenseRenewal::create([
                    'software_license_id'       => $license->id,
                    'software_license_key_id'   => $key->id,
                    'renewal_type'              => 'partial_keys',
                    'renewal_date'              => $data['renewal_date'],
                    'previous_expiry_date'      => $key->expiry_date,
                    'new_expiry_date'           => $data['new_expiry_date'],
                    'previous_renewal_due_date' => $key->renewal_due_date,
                    'new_renewal_due_date'      => $data['new_renewal_due_date'] ?? null,
                    'renewal_cost'              => $data['renewal_cost'] ?? null,
                    'processed_by'              => auth()->id(),
                    'notes'                     => $data['notes'] ?? null,
                ]);

                $key->update([
                    'expiry_date'          => $data['new_expiry_date'],
                    'renewal_due_date'     => $data['new_renewal_due_date'] ?? null,
                    'is_overridden_expiry' => true,
                ]);
            }

            AuditLog::log('keys_renewed', $license, count($keyIds) . " keys renewed until {$data['new_expiry_date']}");

            app(LicenseStatusService::class)->recalculateLicense($license);
        });

        return $renewals;
    }
}
