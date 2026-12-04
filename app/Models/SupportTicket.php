<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SupportTicket extends Model
{
    public const TOPICS = [
        'account' => 'I can’t sign in / account help',
        'billing' => 'Payments and Pro',
        'bug' => 'Something isn’t working',
        'idea' => 'An idea or feedback',
        'appeal' => 'Appeal a suspension or removed content',
        'other' => 'Something else',
    ];

    protected $fillable = ['user_id', 'email', 'topic', 'body', 'status', 'reply', 'replied_by', 'replied_at'];

    protected function casts(): array
    {
        return ['replied_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
