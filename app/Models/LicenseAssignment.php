<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LicenseAssignment extends Model
{
    protected $fillable = ['software_license_id', 'employee_id', 'assigned_date', 'revoked_date'];

    protected $casts = ['assigned_date' => 'date', 'revoked_date' => 'date'];

    public function softwareLicense()
    {
        return $this->belongsTo(SoftwareLicense::class);
    }
    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }
}
