<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class UpdateRelease extends Model
{
    protected $fillable = [
        'product',
        'version',
        'channel',
        'type',
        'description',
        'changelog',
        'min_php_version',
        'file_disk',
        'file_path',
        'file_name',
        'file_size',
        'checksum',
        'signature',
        'is_published',
        'published_at',
        'created_by',
    ];

    protected $casts = [
        'is_published' => 'boolean',
        'published_at' => 'datetime',
    ];

    public function createdByUser()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function getStatusBadgeAttribute(): string
    {
        return $this->is_published ? 'success' : 'secondary';
    }

    public function getStatusLabelAttribute(): string
    {
        return $this->is_published ? 'Published' : 'Draft';
    }

    public function getDownloadUrlAttribute(): ?string
    {
        if (!Storage::disk($this->file_disk)->exists($this->file_path)) {
            return null;
        }

        return Storage::disk($this->file_disk)->url($this->file_path);
    }
}
