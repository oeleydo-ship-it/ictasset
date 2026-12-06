<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Plan extends Model
{
    use HasFactory;

    /**
     * Catalog of gatable workspace features controlled by plans or workspace overrides.
     *
     * @var array<string, array{label: string, category: string, description: string}>
     */
    public const FEATURE_CATALOG = [
        'item_requests' => [
            'label' => 'Item Requests',
            'category' => 'Core Operations',
            'description' => 'Self-service asset and supply request workflows and approvals.',
        ],
        'maintenance' => [
            'label' => 'Maintenance Tracking',
            'category' => 'Core Operations',
            'description' => 'Preventive and corrective maintenance scheduling and repair logs.',
        ],
        'qr_scan' => [
            'label' => 'QR Scan & Labels',
            'category' => 'Core Operations',
            'description' => 'QR code generation, printable asset labels, and quick scan lookup.',
        ],
        'accessories' => [
            'label' => 'Accessories Inventory',
            'category' => 'Inventory Modules',
            'description' => 'Serialized and bulk accessory tracking, issues, and returns.',
        ],
        'consumables' => [
            'label' => 'Consumables Inventory',
            'category' => 'Inventory Modules',
            'description' => 'Consumable stock tracking, stock-in/out, adjustments, and history.',
        ],
        'components' => [
            'label' => 'Components Inventory',
            'category' => 'Inventory Modules',
            'description' => 'Hardware component inventory and asset installations/replacements.',
        ],
        'software_licenses' => [
            'label' => 'Software Licenses',
            'category' => 'Inventory Modules',
            'description' => 'License keys, seat allocations, renewals, and compliance audits.',
        ],
        'reports' => [
            'label' => 'Advanced Reports',
            'category' => 'Analytics & Compliance',
            'description' => 'Asset, assignment, warranty, depreciation, consumable, and license reports.',
        ],
        'exports' => [
            'label' => 'CSV / Excel / PDF Exports',
            'category' => 'Analytics & Compliance',
            'description' => 'Download CSV, Excel, and PDF exports across modules and reports.',
        ],
        'handover_pdf' => [
            'label' => 'Handover PDF Receipts',
            'category' => 'Analytics & Compliance',
            'description' => 'Printable signed PDF custody handover receipts for assignments.',
        ],
        'audit_logs' => [
            'label' => 'Audit Logs & Compliance Trail',
            'category' => 'Analytics & Compliance',
            'description' => 'Full immutable activity log inspection and audit log exports.',
        ],
        'bulk_import' => [
            'label' => 'Bulk CSV Import',
            'category' => 'Administration & Scale',
            'description' => 'Import templates and bulk CSV/spreadsheet ingestion.',
        ],
        'custom_fields' => [
            'label' => 'Custom Fields',
            'category' => 'Administration & Scale',
            'description' => 'Workspace-defined custom attributes on inventory records.',
        ],
        'custom_smtp' => [
            'label' => 'Custom Workspace SMTP',
            'category' => 'Administration & Scale',
            'description' => 'Configure custom outbound SMTP mail settings for the workspace.',
        ],
        'member_invitations' => [
            'label' => 'Member Email Invitations',
            'category' => 'Administration & Scale',
            'description' => 'Invite workspace members via expiring email invitation tokens.',
        ],
    ];

    protected $fillable = [
        'name',
        'slug',
        'description',
        'price_monthly',
        'price_yearly',
        'currency',
        'max_users',
        'max_assets',
        'max_employees',
        'max_locations',
        'max_licenses',
        'max_accessories',
        'max_consumables',
        'max_components',
        'max_storage_mb',
        'trial_days',
        'grace_period_days',
        'features',
        'feature_flags',
        'is_free',
        'is_active',
        'is_featured',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'price_monthly' => 'decimal:2',
            'price_yearly' => 'decimal:2',
            'features' => 'array',
            'feature_flags' => 'array',
            'grace_period_days' => 'integer',
            'is_free' => 'boolean',
            'is_active' => 'boolean',
            'is_featured' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Plan $plan) {
            if (! $plan->slug) {
                $plan->slug = Str::slug($plan->name);
            }
        });
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    public function priceFor(string $cycle): float
    {
        return (float) ($cycle === 'yearly' ? $this->price_yearly : $this->price_monthly);
    }

    public function hasFeature(string $feature): bool
    {
        if ($this->feature_flags === null) {
            return true;
        }

        return (bool) ($this->feature_flags[$feature] ?? false);
    }

    /**
     * @return array<int, string>
     */
    public function enabledFeatureKeys(): array
    {
        return collect(array_keys(self::FEATURE_CATALOG))
            ->filter(fn (string $key): bool => $this->hasFeature($key))
            ->values()
            ->all();
    }
}
