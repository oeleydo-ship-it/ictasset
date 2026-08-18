<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class RequestComment extends Model
{
    use HasFactory;

    protected $fillable = [
        'request_id', 'user_id', 'comment', 'is_internal',
    ];

    protected $casts = [
        'is_internal' => 'boolean',
    ];

    public function request()
    {
        return $this->belongsTo(ItemRequest::class, 'request_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
