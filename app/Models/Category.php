<?php

namespace App\Models;

use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Category extends Model
{
    use BelongsToWorkspace, HasFactory, SoftDeletes;

    protected $fillable = [
        'workspace_id',
        'name',
        'code',
        'type',
        'parent_id',
        'description',
        'icon',
        'color',
        'default_warranty_months',
        'default_useful_life_years',
        'default_depreciation_rate',
        'default_maintenance_interval_days',
        'requires_serial',
        'requires_asset_code',
        'requires_purchase_date',
        'requires_warranty',
        'allow_assignment',
        'allow_depreciation',
        'status',
        'sort_order',
        'notes',
        'is_active',
    ];

    protected $casts = [
        'default_warranty_months' => 'integer',
        'default_useful_life_years' => 'integer',
        'default_depreciation_rate' => 'decimal:2',
        'default_maintenance_interval_days' => 'integer',
        'requires_serial' => 'boolean',
        'requires_asset_code' => 'boolean',
        'requires_purchase_date' => 'boolean',
        'requires_warranty' => 'boolean',
        'allow_assignment' => 'boolean',
        'allow_depreciation' => 'boolean',
        'sort_order' => 'integer',
        'is_active' => 'boolean',
    ];

    public const TYPES = ['asset', 'accessory', 'consumable', 'component', 'software'];

    public const STATUSES = ['active', 'inactive', 'archived'];

    protected static function booted(): void
    {
        static::saving(function (Category $category) {
            $category->status ??= 'active';
            $category->is_active = $category->status === 'active';
        });
    }

    public function parent()
    {
        return $this->belongsTo(Category::class, 'parent_id');
    }

    public function children()
    {
        return $this->hasMany(Category::class, 'parent_id')->orderBy('sort_order')->orderBy('name');
    }

    public function assets()
    {
        return $this->hasMany(Asset::class);
    }

    public function assetModels()
    {
        return $this->hasMany(AssetModel::class);
    }

    public function softwareLicenses()
    {
        return $this->hasMany(SoftwareLicense::class);
    }

    public function accessories()
    {
        return $this->hasMany(Accessory::class);
    }

    public function consumables()
    {
        return $this->hasMany(Consumable::class);
    }

    public function components()
    {
        return $this->hasMany(Component::class);
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    public function scopeForType($query, string $type)
    {
        return $query->where('type', $type);
    }

    public function getIsActiveAttribute(): bool
    {
        return $this->status === 'active';
    }

    public function getStatusBadgeAttribute(): string
    {
        return match ($this->status) {
            'active' => 'success',
            'inactive' => 'warning',
            'archived' => 'secondary',
            default => 'secondary',
        };
    }

    public function getFullNameAttribute(): string
    {
        if (! $this->parent) {
            return $this->name;
        }

        return $this->parent->name.' / '.$this->name;
    }

    public function inheritedDefaults(array $visited = []): array
    {
        if ($this->id && in_array($this->id, $visited, true)) {
            return [];
        }

        $defaults = [];

        if ($this->parent) {
            $nextVisited = $this->id ? [...$visited, $this->id] : $visited;
            $defaults = $this->parent->inheritedDefaults($nextVisited);
        }

        foreach ([
            'default_warranty_months',
            'default_useful_life_years',
            'default_depreciation_rate',
            'default_maintenance_interval_days',
            'requires_serial',
            'requires_asset_code',
            'requires_purchase_date',
            'requires_warranty',
            'allow_assignment',
            'allow_depreciation',
        ] as $field) {
            if ($this->{$field} !== null) {
                $defaults[$field] = $this->{$field};
            }
        }

        return $defaults;
    }
}
