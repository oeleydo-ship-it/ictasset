<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Supplier extends Model
{
    use \App\Models\Concerns\BelongsToWorkspace, HasFactory;

    protected $fillable = ['workspace_id', 'name', 'contact_person', 'email', 'phone', 'address', 'website', 'notes', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];

    public function assets()
    {
        return $this->hasMany(Asset::class);
    }
    public function softwareLicenses()
    {
        return $this->hasMany(SoftwareLicense::class);
    }
}
