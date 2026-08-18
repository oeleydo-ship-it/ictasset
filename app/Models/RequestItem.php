<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class RequestItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'request_id', 'item_type', 'item_id', 'category_id', 'brand_id', 'model_id',
        'quantity', 'approved_quantity', 'fulfilled_quantity',
        'status', 'specification_notes', 'remarks',
    ];

    // ─── Relationships ────────────────────────────────────────────

    public function request()
    {
        return $this->belongsTo(ItemRequest::class, 'request_id');
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function brand()
    {
        return $this->belongsTo(Brand::class);
    }

    public function model()
    {
        return $this->belongsTo(AssetModel::class, 'model_id');
    }

    /**
     * Polymorphic-style accessor for the linked inventory item.
     */
    public function getItemAttribute()
    {
        if (!$this->item_id) return null;

        return match ($this->item_type) {
            'asset'      => Asset::find($this->item_id),
            'accessory'  => Accessory::find($this->item_id),
            'consumable' => Consumable::find($this->item_id),
            'component'  => Component::find($this->item_id),
            default      => null,
        };
    }

    public function getItemNameAttribute(): string
    {
        $item = $this->item;
        if ($item) return $item->name;

        $parts = [];
        if ($this->category) $parts[] = $this->category->name;
        if ($this->brand)    $parts[] = $this->brand->name;
        if ($this->model)    $parts[] = $this->model->name;

        return implode(' / ', $parts) ?: ucfirst($this->item_type);
    }

    // ─── Status helpers ───────────────────────────────────────────

    public function getStatusBadgeAttribute(): string
    {
        return match ($this->status) {
            'pending'             => 'warning',
            'approved'            => 'success',
            'rejected'            => 'danger',
            'fulfilled'           => 'success',
            'partially_fulfilled' => 'info',
            'cancelled'           => 'secondary',
            default               => 'secondary',
        };
    }

    public function getStatusLabelAttribute(): string
    {
        return ucwords(str_replace('_', ' ', $this->status));
    }

    public function getRemainingToFulfillAttribute(): int
    {
        return max(0, $this->approved_quantity - $this->fulfilled_quantity);
    }
}
