<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ForumDripItem extends Model
{
    protected $fillable = [
        'curriculum',
        'subject_id',
        'chapter_id',
        'node_id',
        'body',
        'answers',
        'status',
        'forum_post_id',
        'posted_at',
    ];

    protected function casts(): array
    {
        return [
            'answers' => 'array',
            'posted_at' => 'datetime',
        ];
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function chapter(): BelongsTo
    {
        return $this->belongsTo(Chapter::class);
    }

    public function forumPost(): BelongsTo
    {
        return $this->belongsTo(ForumPost::class);
    }
}
