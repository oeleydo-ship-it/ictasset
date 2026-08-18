<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SoftwareLicenseRenewal extends Model
{
    protected $fillable = [
        'software_license_id',
        'software_license_key_id',
        'renewal_type',
        'key_update_strategy',
        'renewal_date',
        'previous_expiry_date',
        'new_expiry_date',
        'previous_renewal_due_date',
        'new_renewal_due_date',
        'renewal_cost',
        'supplier_id',
        'invoice_number',
        'purchase_order_number',
        'processed_by',
        'notes',
    ];

    protected $casts = [
        'renewal_date'              => 'date',
        'previous_expiry_date'      => 'date',
        'new_expiry_date'           => 'date',
        'previous_renewal_due_date' => 'date',
        'new_renewal_due_date'      => 'date',
        'renewal_cost'              => 'decimal:2',
    ];

    public function softwareLicense()
    {
        return $this->belongsTo(SoftwareLicense::class);
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    public function processedBy()
    {
        return $this->belongsTo(User::class, 'processed_by');
    }

    public function licenseKey()
    {
        return $this->belongsTo(SoftwareLicenseKey::class, 'software_license_key_id');
    }

    public function getRenewalTypeLabelAttribute(): string
    {
        return match ($this->renewal_type) {
            'parent_license' => 'Contract Renewal',
            'individual_key' => 'Key Renewal',
            'partial_keys'   => 'Partial Key Renewal',
            default          => ucfirst(str_replace('_', ' ', $this->renewal_type ?? '')),
        };
    }

    public function getRenewalTypeBadgeAttribute(): string
    {
        return match ($this->renewal_type) {
            'parent_license' => 'primary',
            'individual_key' => 'info',
            'partial_keys'   => 'warning',
            default          => 'secondary',
        };
    }
}
