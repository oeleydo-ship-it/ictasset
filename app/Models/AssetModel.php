<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class AssetModel extends Model
{
    use \App\Models\Concerns\BelongsToWorkspace, HasFactory, SoftDeletes;

    protected $table = 'asset_models';

    public const STATUSES = ['active', 'inactive', 'archived'];

    protected $fillable = [
        'workspace_id',
        'name', 'brand_id', 'category_id', 'model_number', 'series', 'sku',
        'part_number', 'description', 'release_year', 'end_of_life_date',
        'default_warranty_months', 'useful_life_years', 'default_depreciation_rate',
        'specification_summary', 'image', 'datasheet', 'status', 'notes',
        'is_active', 'created_by', 'updated_by',
    ];

    protected $casts = [
        'is_active'                => 'boolean',
        'end_of_life_date'         => 'date',
        'default_warranty_months'  => 'integer',
        'useful_life_years'        => 'integer',
        'default_depreciation_rate' => 'decimal:2',
        'release_year'             => 'integer',
    ];

    protected static function booted(): void
    {
        static::saving(function (AssetModel $model) {
            $model->is_active = $model->status === 'active';
        });
    }

    // ── Relationships ──

    public function brand()
    {
        return $this->belongsTo(Brand::class);
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function assets()
    {
        return $this->hasMany(Asset::class);
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updatedBy()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    // ── Scopes ──

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    public function scopeEndOfLifeSoon($query, int $days = 90)
    {
        return $query->whereNotNull('end_of_life_date')
            ->whereBetween('end_of_life_date', [now(), now()->addDays($days)]);
    }

    // ── Accessors ──

    public function getStatusBadgeAttribute(): string
    {
        return match ($this->status) {
            'active' => 'success',
            'inactive' => 'secondary',
            'archived' => 'warning',
            default => 'light',
        };
    }

    /**
     * Return defaults that can be applied when creating an asset from this model.
     */
    public function getAssetDefaults(): array
    {
        return array_filter([
            'brand_id'              => $this->brand_id,
            'category_id'           => $this->category_id,
            'default_warranty_months' => $this->default_warranty_months,
            'useful_life_years'     => $this->useful_life_years,
            'depreciation_rate'     => $this->default_depreciation_rate,
            'specification_summary' => $this->specification_summary,
        ], fn ($v) => $v !== null && $v !== '');
    }
}
