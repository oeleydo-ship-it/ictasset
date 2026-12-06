<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Coupon extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'name',
        'type',
        'value',
        'max_uses',
        'max_uses_per_workspace',
        'min_amount',
        'applicable_plan_ids',
        'used_count',
        'starts_at',
        'expires_at',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'value' => 'decimal:2',
            'min_amount' => 'decimal:2',
            'applicable_plan_ids' => 'array',
            'is_active' => 'boolean',
            'starts_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    public function redemptions(): HasMany
    {
        return $this->hasMany(CouponRedemption::class);
    }

    public function isValid(): bool
    {
        if (! $this->is_active) {
            return false;
        }

        if ($this->max_uses !== null && $this->used_count >= $this->max_uses) {
            return false;
        }

        if ($this->starts_at && $this->starts_at->isFuture()) {
            return false;
        }

        if ($this->expires_at && $this->expires_at->isPast()) {
            return false;
        }

        return true;
    }

    public function isValidFor(?Workspace $workspace = null, ?Plan $plan = null, ?float $subtotal = null): bool
    {
        return $this->validationErrorFor($workspace, $plan, $subtotal) === null;
    }

    public function validationErrorFor(?Workspace $workspace = null, ?Plan $plan = null, ?float $subtotal = null): ?string
    {
        if (! $this->isValid()) {
            return 'The coupon code is invalid or expired.';
        }

        if (! empty($this->applicable_plan_ids) && $plan !== null) {
            $allowedPlanIds = array_map('intval', $this->applicable_plan_ids);
            if (! in_array((int) $plan->id, $allowedPlanIds, true)) {
                return 'This coupon is not valid for the selected plan.';
            }
        }

        if ($this->min_amount !== null && $subtotal !== null && $subtotal < (float) $this->min_amount) {
            return 'Minimum order amount for this coupon is '.number_format((float) $this->min_amount, 2).'.';
        }

        if ($workspace !== null && $this->max_uses_per_workspace !== null) {
            $workspaceUses = $this->redemptions()->where('workspace_id', $workspace->id)->count();
            if ($workspaceUses >= (int) $this->max_uses_per_workspace) {
                return 'This workspace has reached the usage limit for this coupon.';
            }
        }

        return null;
    }

    public function discountAmount(float $subtotal): float
    {
        if ($this->type === 'percent') {
            $percent = max(0.0, min(100.0, (float) $this->value));

            return min($subtotal, round($subtotal * ($percent / 100), 2));
        }

        return min(max(0.0, (float) $this->value), $subtotal);
    }
}
