<?php

namespace App\Models;

use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Asset extends Model
{
    use BelongsToWorkspace, HasFactory, SoftDeletes;

    public const STATUSES = [
        'draft', 'in_stock', 'available', 'assigned', 'deployed', 'reserved',
        'maintenance', 'in_repair', 'retired', 'disposed', 'lost', 'stolen',
    ];

    protected $fillable = [
        'workspace_id',
        'asset_code', 'name', 'description',
        'category_id', 'brand_id', 'asset_model_id',
        'serial_number', 'service_tag', 'barcode', 'qr_code', 'image',
        'asset_type', 'ownership_type', 'criticality_level',
        'status', 'condition',
        'employee_id', 'department_id', 'location_id',
        'assigned_at', 'expected_return_date', 'last_returned_at',
        'supplier_id', 'purchase_date', 'delivery_date', 'purchase_cost',
        'invoice_number', 'po_number',
        'warranty_start', 'warranty_end', 'warranty_type',
        'depreciation_rate', 'depreciation_method', 'depreciation_start_date',
        'useful_life_years', 'salvage_value', 'current_book_value', 'cost_center',
        'operating_system', 'os_version', 'processor', 'ram',
        'storage_capacity', 'graphics', 'hostname', 'ip_address',
        'mac_address', 'bios_version',
        'encrypted', 'antivirus_installed', 'domain_joined', 'mdm_enrolled',
        'compliance_status',
        'maintenance_schedule', 'last_maintenance_date', 'next_maintenance_date',
        'maintenance_vendor_id',
        'last_audit_date', 'audit_status', 'verified_by', 'audit_notes',
        'notes',
        'retired_at', 'disposed_at', 'disposal_reason',
        'created_by', 'updated_by',
    ];

    protected $casts = [
        'purchase_date' => 'date',
        'delivery_date' => 'date',
        'warranty_start' => 'date',
        'warranty_end' => 'date',
        'depreciation_start_date' => 'date',
        'last_maintenance_date' => 'date',
        'next_maintenance_date' => 'date',
        'last_audit_date' => 'date',
        'expected_return_date' => 'date',
        'assigned_at' => 'datetime',
        'last_returned_at' => 'datetime',
        'retired_at' => 'datetime',
        'disposed_at' => 'datetime',
        'purchase_cost' => 'decimal:2',
        'depreciation_rate' => 'decimal:2',
        'salvage_value' => 'decimal:2',
        'current_book_value' => 'decimal:2',
        'encrypted' => 'boolean',
        'antivirus_installed' => 'boolean',
        'domain_joined' => 'boolean',
        'mdm_enrolled' => 'boolean',
    ];

    // ── Relationships ──────────────────────────────────────────────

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
        return $this->belongsTo(AssetModel::class);
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    public function location()
    {
        return $this->belongsTo(Location::class);
    }

    public function department()
    {
        return $this->belongsTo(Department::class);
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public function maintenanceVendor()
    {
        return $this->belongsTo(Supplier::class, 'maintenance_vendor_id');
    }

    public function verifiedByUser()
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function createdByUser()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updatedByUser()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function documents()
    {
        return $this->hasMany(AssetDocument::class);
    }

    public function assignments()
    {
        return $this->hasMany(Assignment::class)->latest('assigned_date');
    }

    public function activeAssignment()
    {
        return $this->hasOne(Assignment::class)->whereIn('status', ['assigned', 'deployed']);
    }

    public function maintenanceRecords()
    {
        return $this->hasMany(MaintenanceRecord::class)->latest('start_date');
    }

    public function audits()
    {
        return $this->hasMany(AssetAudit::class)->latest('audit_date');
    }

    public function transfers()
    {
        return $this->hasMany(AssetTransfer::class)->latest('transfer_date');
    }

    public function accessories()
    {
        return $this->belongsToMany(Accessory::class, 'asset_accessories')
            ->withPivot('quantity', 'linked_at', 'notes')
            ->withTimestamps();
    }

    public function componentInstallations()
    {
        return $this->hasMany(ComponentInstallation::class)->latest('performed_at');
    }

    public function installedComponents()
    {
        return $this->hasManyThrough(
            Component::class,
            ComponentInstallation::class,
            'asset_id',
            'id',
            'id',
            'component_id'
        );
    }

    // ── Scopes ─────────────────────────────────────────────────────

    public function scopeAvailable($query)
    {
        return $query->where('status', 'available');
    }

    public function scopeAssigned($query)
    {
        return $query->where('status', 'assigned');
    }

    public function scopeMaintenance($query)
    {
        return $query->where('status', 'maintenance');
    }

    public function scopeDisposed($query)
    {
        return $query->where('status', 'disposed');
    }

    public function scopeDeployed($query)
    {
        return $query->where('status', 'deployed');
    }

    public function scopeRetired($query)
    {
        return $query->where('status', 'retired');
    }

    // ── Accessors ──────────────────────────────────────────────────

    public function getStatusBadgeAttribute(): string
    {
        return match ($this->status) {
            'draft' => 'secondary',
            'in_stock' => 'info',
            'available' => 'success',
            'assigned' => 'primary',
            'deployed' => 'info',
            'reserved' => 'dark',
            'maintenance' => 'warning',
            'in_repair' => 'warning',
            'retired' => 'dark',
            'disposed' => 'secondary',
            'lost' => 'danger',
            'stolen' => 'danger',
            default => 'info',
        };
    }

    public function getStatusLabelAttribute(): string
    {
        return static::statusLabel($this->status);
    }

    public static function statusLabel(string $status): string
    {
        return static::statusLabels()[$status] ?? ucwords(str_replace('_', ' ', $status));
    }

    public static function statusLabels(): array
    {
        $stored = Setting::get('asset_status_labels');
        $decoded = is_string($stored) ? json_decode($stored, true) : [];
        $decoded = is_array($decoded) ? $decoded : [];

        $labels = [];

        foreach (static::STATUSES as $status) {
            $labels[$status] = isset($decoded[$status]) && trim((string) $decoded[$status]) !== ''
                ? trim((string) $decoded[$status])
                : ucwords(str_replace('_', ' ', $status));
        }

        return $labels;
    }

    public function getConditionBadgeAttribute(): string
    {
        return match ($this->condition) {
            'new' => 'success',
            'excellent' => 'success',
            'good' => 'info',
            'fair' => 'warning',
            'poor' => 'warning',
            'damaged' => 'danger',
            default => 'secondary',
        };
    }

    public function getOwnershipBadgeAttribute(): string
    {
        return match ($this->ownership_type) {
            'owned' => 'primary',
            'leased' => 'info',
            'rented' => 'warning',
            default => 'secondary',
        };
    }

    public function getCriticalityBadgeAttribute(): string
    {
        return match ($this->criticality_level) {
            'high' => 'danger',
            'medium' => 'warning',
            'low' => 'success',
            default => 'secondary',
        };
    }

    public function getIsWarrantyExpiringSoonAttribute(): bool
    {
        if (! $this->warranty_end) {
            return false;
        }

        return $this->warranty_end->isBetween(now(), now()->addDays(30));
    }

    public function getIsWarrantyExpiredAttribute(): bool
    {
        if (! $this->warranty_end) {
            return false;
        }

        return $this->warranty_end->isPast();
    }

    public function getWarrantyStatusAttribute(): string
    {
        if (! $this->warranty_end) {
            return 'none';
        }
        if ($this->warranty_end->isPast()) {
            return 'expired';
        }
        if ($this->warranty_end->isBetween(now(), now()->addDays(30))) {
            return 'expiring_soon';
        }

        return 'active';
    }

    public function getWarrantyStatusColorAttribute(): string
    {
        return match ($this->warranty_status) {
            'active' => 'success',
            'expiring_soon' => 'warning',
            'expired' => 'danger',
            default => 'secondary',
        };
    }

    public function getWarrantyStatusLabelAttribute(): string
    {
        return match ($this->warranty_status) {
            'active' => 'Active',
            'expiring_soon' => 'Expiring Soon',
            'expired' => 'Expired',
            default => 'No Warranty',
        };
    }

    public function getBookValueAttribute(): float
    {
        if ($this->current_book_value !== null) {
            return (float) $this->current_book_value;
        }
        if (! $this->purchase_cost || (! $this->depreciation_rate && ! ($this->depreciation_method === 'straight_line' && $this->useful_life_years))) {
            return (float) $this->purchase_cost;
        }
        $startDate = $this->depreciation_start_date ?? $this->purchase_date;
        if (! $startDate) {
            return (float) $this->purchase_cost;
        }

        $years = max(0, $startDate->diffInYears(now(), false));
        if ($this->depreciation_method === 'straight_line' && $this->useful_life_years) {
            $annualDep = ($this->purchase_cost - ($this->salvage_value ?? 0)) / $this->useful_life_years;

            return max((float) ($this->salvage_value ?? 0), round($this->purchase_cost - ($annualDep * $years), 2));
        }
        $depreciatedValue = $this->purchase_cost * pow(1 - ($this->depreciation_rate / 100), $years);

        return max((float) ($this->salvage_value ?? 0), round($depreciatedValue, 2));
    }

    public function getAgeInMonthsAttribute(): ?int
    {
        if (! $this->purchase_date) {
            return null;
        }

        return (int) $this->purchase_date->diffInMonths(now());
    }

    public function getTotalMaintenanceCostAttribute(): float
    {
        return (float) $this->maintenanceRecords()->sum('cost');
    }

    public function getAssignedEmployeeAttribute()
    {
        if ($this->relationLoaded('employee') && $this->employee) {
            return $this->employee;
        }

        if ($this->employee) {
            return $this->employee;
        }

        if ($this->relationLoaded('activeAssignment') && $this->activeAssignment?->employee) {
            return $this->activeAssignment->employee;
        }

        return $this->activeAssignment()->with('employee')->first()?->employee;
    }

    // ── Helpers ────────────────────────────────────────────────────

    public static function generateAssetCode(): string
    {
        $maxNumber = self::withTrashed()
            ->where('asset_code', 'like', 'AST-%')
            ->pluck('asset_code')
            ->reduce(function (int $max, string $code): int {
                if (preg_match('/^AST-(\d+)$/', $code, $matches)) {
                    return max($max, (int) $matches[1]);
                }

                return $max;
            }, 0);

        return 'AST-'.str_pad((string) ($maxNumber + 1), 6, '0', STR_PAD_LEFT);
    }
}
