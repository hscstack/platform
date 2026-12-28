<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChatDripItem extends Model
{
    protected $fillable = [
        'content',
        'status',
        'chat_message_id',
        'assigned_user_id',
        'publish_at',
        'posted_at',
    ];

    protected function casts(): array
    {
        return [
            'publish_at' => 'datetime',
            'posted_at' => 'datetime',
        ];
    }

    public function chatMessage(): BelongsTo
    {
        return $this->belongsTo(ChatMessage::class);
    }
}
