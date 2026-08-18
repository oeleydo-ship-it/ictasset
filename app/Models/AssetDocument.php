<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AssetDocument extends Model
{
    protected $fillable = ['asset_id', 'file_name', 'file_path', 'type', 'description', 'file_size', 'uploaded_by'];

    public function asset()
    {
        return $this->belongsTo(Asset::class);
    }

    public function uploadedByUser()
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
