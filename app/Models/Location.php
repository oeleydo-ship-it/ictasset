<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Location extends Model
{
    use \App\Models\Concerns\BelongsToWorkspace, HasFactory, SoftDeletes;

    protected $fillable = [
        'workspace_id',
        'name',
        'code',
        'location_type',
        'parent_id',
        'address',
        'city',
        'state',
        'country',
        'postal_code',
        'building',
        'floor',
        'room',
        'section',
        'rack',
        'shelf',
        'bin',
        'contact_person',
        'phone',
        'email',
        'capacity',
        'status',
        'notes',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'capacity'  => 'integer',
    ];

    public function parent()
    {
        return $this->belongsTo(Location::class, 'parent_id');
    }

    public function children()
    {
        return $this->hasMany(Location::class, 'parent_id');
    }

    public function employees()
    {
        return $this->hasMany(Employee::class);
    }

    public function assets()
    {
        return $this->hasMany(Asset::class);
    }

    public function accessories()
    {
        return $this->hasMany(Accessory::class);
    }

    public function consumables()
    {
        return $this->hasMany(Consumable::class);
    }

    public function transfersIn()
    {
        return $this->hasMany(LocationTransfer::class, 'to_location_id');
    }

    public function transfersOut()
    {
        return $this->hasMany(LocationTransfer::class, 'from_location_id');
    }

    public function getFullAddressAttribute(): string
    {
        return collect([
            $this->address,
            $this->city,
            $this->state,
            $this->country,
            $this->postal_code,
        ])->filter()->implode(', ');
    }

    public function getPhysicalPathAttribute(): string
    {
        return collect([
            $this->building ? 'Bldg: ' . $this->building : null,
            $this->floor    ? 'Fl: '   . $this->floor    : null,
            $this->room     ? 'Rm: '   . $this->room     : null,
        ])->filter()->implode(' · ');
    }

    public function getHierarchyPathAttribute(): string
    {
        $segments = [];
        $current = $this;

        while ($current) {
            array_unshift($segments, $current->name);
            $current = $current->parent;
        }

        return implode(' / ', $segments);
    }

    public function getFullLocationAttribute(): string
    {
        return collect([
            $this->hierarchy_path,
            $this->building ? 'Building ' . $this->building : null,
            $this->floor ? $this->floor : null,
            $this->room ? 'Room ' . $this->room : null,
            $this->section ? 'Section ' . $this->section : null,
            $this->rack ? 'Rack ' . $this->rack : null,
            $this->shelf ? 'Shelf ' . $this->shelf : null,
            $this->bin ? 'Bin ' . $this->bin : null,
        ])->filter()->implode(' · ');
    }

    public function getSelectionLabelAttribute(): string
    {
        return $this->full_location ?: $this->name;
    }

    public function getStatusColorAttribute(): string
    {
        return match ($this->status) {
            'active'      => 'success',
            'inactive'    => 'secondary',
            'maintenance' => 'warning',
            default       => 'secondary',
        };
    }

    public function getTypeColorAttribute(): string
    {
        return match ($this->location_type) {
            'headquarters' => 'dark',
            'branch'       => 'primary',
            'warehouse'    => 'info',
            'office'       => 'secondary',
            'server_room'  => 'danger',
            'store'        => 'warning',
            'remote_site'  => 'light',
            default        => 'secondary',
        };
    }

    public function getTypeLabelAttribute(): string
    {
        return match ($this->location_type) {
            'headquarters' => 'Headquarters',
            'branch'       => 'Branch',
            'warehouse'    => 'Warehouse',
            'office'       => 'Office',
            'server_room'  => 'Server Room',
            'store'        => 'Store',
            'remote_site'  => 'Remote Site',
            default        => ucfirst($this->location_type ?? 'Office'),
        };
    }
}
