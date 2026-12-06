<?php

namespace App\Models;

use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Accessory extends Model
{
    use BelongsToWorkspace, HasFactory, SoftDeletes;

    protected $table = 'accessories';

    protected $fillable = [
        'workspace_id',
        'name',
        'sku',
        'barcode',
        'description',
        'category_id',
        'brand_id',
        'model_id',
        'supplier_id',
        'location_id',
        'tracking_type',
        'issue_type',
        'unit_of_measure',
        'unit_price',
        'min_stock_level',
        'reorder_point',
        'max_stock_level',
        'total_quantity',
        'available_quantity',
        'issued_quantity',
        'damaged_quantity',
        'lost_quantity',
        'status',
        'notes',
    ];

    protected $casts = [
        'unit_price' => 'decimal:2',
    ];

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
        return $this->hasMany(AccessoryUnit::class);
    }

    public function availableUnits()
    {
        return $this->hasMany(AccessoryUnit::class)->whereIn('status', ['available', 'returned']);
    }

    public function issues()
    {
        return $this->hasMany(AccessoryIssue::class)->latest();
    }

    public function activeIssues()
    {
        return $this->hasMany(AccessoryIssue::class)->whereIn('status', ['issued', 'partially_returned']);
    }

    public function stockMovements()
    {
        return $this->hasMany(AccessoryStockMovement::class)->latest();
    }

    public function legacyTransactions()
    {
        return $this->hasMany(StockTransaction::class, 'accessory_id')->latest();
    }

    public function getIsSerializedAttribute(): bool
    {
        return $this->tracking_type === 'serialized';
    }

    public function getIsReturnableAttribute(): bool
    {
        return $this->issue_type === 'returnable';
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
