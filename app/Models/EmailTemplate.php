<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EmailTemplate extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'subject',
        'body',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function render(array $replacements): array
    {
        $search = array_map(fn (string $key) => '{'.$key.'}', array_keys($replacements));
        $replace = array_values($replacements);

        return [
            'subject' => str_replace($search, $replace, $this->subject),
            'body' => str_replace($search, $replace, $this->body),
        ];
    }
}
