<?php

namespace App\Models;

use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Brand extends Model
{
    use BelongsToWorkspace, HasFactory, SoftDeletes;

    public const STATUSES = ['active', 'inactive', 'archived'];

    protected $fillable = [
        'workspace_id',
        'name', 'code', 'logo', 'website', 'support_website', 'support_email',
        'support_phone', 'country', 'default_warranty_months', 'description',
        'status', 'notes', 'is_active', 'created_by', 'updated_by',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'default_warranty_months' => 'integer',
    ];

    protected static function booted(): void
    {
        static::saving(function (Brand $brand) {
            // Keep is_active in sync with status for backward compatibility
            $brand->status ??= 'active';
            $brand->is_active = $brand->status === 'active';
        });
    }

    // ── Relationships ──

    public function assetModels()
    {
        return $this->hasMany(AssetModel::class);
    }

    public function assets()
    {
        return $this->hasMany(Asset::class);
    }

    public function accessories()
    {
        return $this->hasMany(Accessory::class);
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
}
