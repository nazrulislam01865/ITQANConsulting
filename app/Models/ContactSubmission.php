<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class ContactSubmission extends Model
{
    public const EMAIL_SENT = 'sent';
    public const EMAIL_FAILED = 'failed';
    public const EMAIL_NOT_SENT = 'not_sent';

    protected $fillable = [
        'name',
        'company_name',
        'email',
        'phone',
        'need',
        'areas',
        'support_types',
        'budget_range',
        'preferred_contact_method',
        'message',
        'status',
        'spam_reason',
        'ip_address',
        'user_agent',
    ];

    protected $casts = [
        'areas' => 'array',
        'support_types' => 'array',
        'email_sent_at' => 'datetime',
        'email_last_tried_at' => 'datetime',
    ];

    public function scopeLatestFirst(Builder $query): Builder
    {
        return $query->latest('created_at')->latest('id');
    }

    /** Real messages only: spam is kept apart. */
    public function scopeNotSpam(Builder $query): Builder
    {
        return $query->where('status', '!=', 'spam');
    }

    public function isSpam(): bool
    {
        return $this->status === 'spam';
    }

    public function isUnread(): bool
    {
        return $this->status === 'unread';
    }
}
