<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ContactMessage extends Model
{
    use HasFactory;

    public const TOPICS = [
        'support' => 'Technical Support',
        'sales' => 'Sales & Plans',
        'billing' => 'Billing & Invoices',
        'security' => 'Security & Privacy',
        'general' => 'General Inquiry',
    ];

    public const STATUSES = [
        'new' => 'New',
        'in_progress' => 'In Progress',
        'resolved' => 'Resolved',
        'archived' => 'Archived',
    ];

    protected $fillable = [
        'name',
        'email',
        'company',
        'topic',
        'subject',
        'message',
        'status',
        'admin_notes',
        'ip_address',
        'resolved_at',
    ];

    protected function casts(): array
    {
        return [
            'resolved_at' => 'datetime',
        ];
    }

    public function getStatusBadgeAttribute(): string
    {
        return match ($this->status) {
            'new' => 'primary',
            'in_progress' => 'warning',
            'resolved' => 'success',
            default => 'secondary',
        };
    }

    public function getTopicLabelAttribute(): string
    {
        return self::TOPICS[$this->topic] ?? ucfirst((string) $this->topic);
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst((string) $this->status);
    }
}
