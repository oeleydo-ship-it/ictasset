<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class AccessoryUnit extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'accessory_id',
        'serial_number',
        'asset_tag',
        'barcode',
        'qr_code',
        'status',
        'condition',
        'location_id',
        'assigned_to_employee_id',
        'assigned_to_department_id',
        'purchase_date',
        'warranty_expiry',
        'notes',
    ];

    protected $casts = [
        'purchase_date'    => 'date',
        'warranty_expiry'  => 'date',
    ];

    public function accessory()
    {
        return $this->belongsTo(Accessory::class);
    }

    public function location()
    {
        return $this->belongsTo(Location::class);
    }

    public function assignedEmployee()
    {
        return $this->belongsTo(Employee::class, 'assigned_to_employee_id');
    }

    public function assignedDepartment()
    {
        return $this->belongsTo(Department::class, 'assigned_to_department_id');
    }

    public function getStatusColorAttribute(): string
    {
        return match ($this->status) {
            'available' => 'success',
            'assigned'  => 'primary',
            'returned'  => 'info',
            'damaged'   => 'warning',
            'lost'      => 'danger',
            'disposed'  => 'dark',
            default     => 'secondary',
        };
    }

    public function getConditionColorAttribute(): string
    {
        return match ($this->condition) {
            'new'     => 'success',
            'good'    => 'primary',
            'fair'    => 'warning',
            'damaged' => 'danger',
            default   => 'secondary',
        };
    }
}
