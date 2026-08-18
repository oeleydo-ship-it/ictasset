<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SoftwareLicenseAudit extends Model
{
    protected $fillable = [
        'software_license_id',
        'audit_date',
        'audited_by',
        'detected_usage',
        'licensed_seats',
        'compliance_status',
        'notes',
    ];

    protected $casts = [
        'audit_date'     => 'date',
        'detected_usage' => 'integer',
        'licensed_seats'  => 'integer',
    ];

    public function softwareLicense()
    {
        return $this->belongsTo(SoftwareLicense::class);
    }

    public function auditedBy()
    {
        return $this->belongsTo(User::class, 'audited_by');
    }
}
