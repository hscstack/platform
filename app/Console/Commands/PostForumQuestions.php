<?php

namespace App\Console\Commands;

use App\Models\AppSetting;
use App\Models\ForumAnswerDripItem;
use App\Models\ForumDripItem;
use App\Models\ForumPost;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class PostForumQuestions extends Command
{
    protected $signature = 'forum:post-questions {--force : Run even if forum automation is paused}';

    protected $description = 'Post queued forum questions using seed accounts and schedule their answers.';

    public function handle(): int
    {
        $enabled = filter_var(AppSetting::get('forum_drip_enabled', '1'), FILTER_VALIDATE_BOOLEAN);

        if (! $enabled && ! $this->option('force')) {
            $this->info('Forum question automation is paused.');

            return self::SUCCESS;
        }

        $seedAccountIds = User::query()
            ->where('is_seed_account', true)
            ->pluck('id')
            ->all();

        if (empty($seedAccountIds)) {
            $this->warn('No seed accounts found. Create seed accounts first.');

            return self::SUCCESS;
        }

        $item = ForumDripItem::query()->orderBy('id')->first();

        if (! $item) {
            $this->info('No queued forum questions.');

            return self::SUCCESS;
        }

        $authorId = $seedAccountIds[array_rand($seedAccountIds)];
        $baseSlug = Str::slug(Str::words($item->body, 8, '')) ?: 'post';
        $slug = "{$baseSlug}-".Str::lower(Str::random(5));

        $post = ForumPost::create([
            'user_id' => $authorId,
            'subject_id' => $item->subject_id,
            'chapter_id' => $item->chapter_id,
            'node_id' => $item->node_id,
            'curriculum' => $item->curriculum,
            'slug' => $slug,
            'body' => $item->body,
            'is_locked' => false,
            'moderation_status' => 'approved',
            'vote_score' => 0,
            'answers_count' => 0,
        ]);

        // Transfer pre-defined answers into the answer queue using the real forum_post_id
        foreach ($item->answers ?? [] as $answer) {
            $answerBody = is_string($answer)
                ? trim($answer)
                : (is_array($answer) && ! empty($answer['body']) ? trim($answer['body']) : '');

            if ($answerBody === '') {
                continue;
            }

            ForumAnswerDripItem::create([
                'forum_post_id' => $post->id,
                'body' => $answerBody,
                'publish_at' => now(),
            ]);
        }

        $item->delete();

        $this->info('Posted 1 forum question.');

        return self::SUCCESS;
    }
}
