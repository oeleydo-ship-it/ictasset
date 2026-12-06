<?php

namespace App\Models;

use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Component extends Model
{
    use BelongsToWorkspace, HasFactory, SoftDeletes;

    protected $fillable = [
        'workspace_id',
        'name', 'sku', 'barcode', 'serial_number', 'part_number',
        'category_id', 'brand_id', 'model_id', 'supplier_id', 'location_id',
        'compatible_with', 'specification', 'description',
        'tracking_type', 'issue_type', 'unit_price',
        'total_quantity', 'available_quantity', 'installed_quantity',
        'damaged_quantity', 'lost_quantity',
        'min_stock_level', 'reorder_point', 'max_stock_level',
        'purchase_date', 'warranty_expiry', 'status',
        'notes', 'image', 'attachment',
    ];

    protected $casts = [
        'unit_price' => 'decimal:2',
        'purchase_date' => 'date',
        'warranty_expiry' => 'date',
    ];

    // â”€â”€â”€ Relationships â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function brand()
    {
        return $this->belongsTo(Brand::class);
    }

    public function assetModel()
    {
        return $this->belongsTo(AssetModel::class, 'model_id');
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    public function location()
    {
        return $this->belongsTo(Location::class);
    }

    public function units()
    {
        return $this->hasMany(ComponentUnit::class);
    }

    public function availableUnits()
    {
        return $this->hasMany(ComponentUnit::class)->where('status', 'available');
    }

    public function installations()
    {
        return $this->hasMany(ComponentInstallation::class)->latest('performed_at');
    }

    public function stockMovements()
    {
        return $this->hasMany(ComponentStockMovement::class)->latest();
    }

    // â”€â”€â”€ Accessors â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€

    public function getIsSerializedAttribute(): bool
    {
        return $this->tracking_type === 'serialized';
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
            'low_stock' => 'Low Stock',
            default => 'In Stock',
        };
    }

    public function getStockStatusColorAttribute(): string
    {
        return match ($this->stock_status) {
            'out_of_stock' => 'danger',
            'low_stock' => 'warning',
            default => 'success',
        };
    }
}
