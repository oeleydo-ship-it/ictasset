<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Consumable extends Model
{
    use \App\Models\Concerns\BelongsToWorkspace, HasFactory;

    protected $fillable = [
        'workspace_id',
        'name',
        'sku',
        'barcode',
        'compatible_device',
        'category_id',
        'brand_id',
        'supplier_id',
        'location_id',
        'storage_bin',
        'unit_price',
        'last_purchase_cost',
        'purchase_date',
        'invoice_number',
        'total_quantity',
        'opening_stock',
        'available_quantity',
        'unit_of_measure',
        'min_stock_level',
        'reorder_point',
        'max_stock_level',
        'status',
        'track_quantity',
        'low_stock_alert',
        'expiry_date',
        'image',
        'attachment',
        'notes',
    ];

    protected $casts = [
        'unit_price'        => 'decimal:2',
        'last_purchase_cost'=> 'decimal:2',
        'purchase_date'     => 'date',
        'expiry_date'       => 'date',
        'track_quantity'    => 'boolean',
        'low_stock_alert'   => 'boolean',
    ];

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function brand()
    {
        return $this->belongsTo(Brand::class);
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    public function location()
    {
        return $this->belongsTo(Location::class);
    }

    public function transactions()
    {
        return $this->hasMany(ConsumableTransaction::class)->orderBy('created_at', 'desc');
    }

    public function getStockStatusAttribute(): string
    {
        if ((int) $this->available_quantity <= 0) {
            return 'out_of_stock';
        }
        if ((int) $this->available_quantity <= (int) $this->min_stock_level) {
            return 'low_stock';
        }
        return 'in_stock';
    }

    public function getStockStatusLabelAttribute(): string
    {
        return match ($this->stock_status) {
            'out_of_stock' => 'Out of Stock',
            'low_stock'    => 'Low Stock',
            default        => 'In Stock',
        };
    }

    public function getStockStatusColorAttribute(): string
    {
        return match ($this->stock_status) {
            'out_of_stock' => 'danger',
            'low_stock'    => 'warning',
            default        => 'success',
        };
    }

    public function getIsLowStockAttribute(): bool
    {
        return $this->stock_status !== 'in_stock';
    }
}
