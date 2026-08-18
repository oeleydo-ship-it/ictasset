<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StockTransaction extends Model
{
    protected $fillable = [
        'accessory_id',
        'type',
        'quantity',
        'employee_id',
        'department_id',
        'notes',
        'created_by',
    ];

    public function accessory()
    {
        return $this->belongsTo(Accessory::class);
    }

    public function accessoryItem()
    {
        return $this->belongsTo(AccessoryItem::class, 'accessory_id');
    }
    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }
    public function department()
    {
        return $this->belongsTo(Department::class);
    }
    public function createdByUser()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
