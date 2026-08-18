<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CustomField extends Model
{
    use HasFactory, \App\Models\Concerns\BelongsToWorkspace;

    protected $fillable = [
        'workspace_id',
        'name',
        'field_type',
        'applies_to',
        'options',
        'is_required',
        'sort_order',
        'is_active',
    ];

    protected $casts = [
        'is_required' => 'boolean',
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function getOptionsArrayAttribute(): array
    {
        if (empty($this->options)) {
            return [];
        }
        $decoded = json_decode($this->options, true);
        return is_array($decoded) ? $decoded : array_map('trim', explode("\n", $this->options));
    }

    public function values()
    {
        return $this->hasMany(CustomFieldValue::class);
    }
}
