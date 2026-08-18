<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class AccessoryItem extends Model
{
    use \App\Models\Concerns\BelongsToWorkspace, SoftDeletes;

    protected $table = 'accessories';

    protected $fillable = [
        'workspace_id',
        'name',
        'category_id',
        'total_quantity',
        'available_quantity',
        'min_stock_level',
        'unit_price',
        'location_id',
        'notes',
    ];

    protected $casts = ['unit_price' => 'decimal:2'];

    public function category()
    {
        return $this->belongsTo(Category::class);
    }
    public function location()
    {
        return $this->belongsTo(Location::class);
    }
    public function transactions()
    {
        return $this->hasMany(StockTransaction::class);
    }

    public function getIsLowStockAttribute(): bool
    {
        return $this->available_quantity <= $this->min_stock_level;
    }
}
