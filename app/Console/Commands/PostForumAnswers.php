<?php

namespace App\Console\Commands;

use App\Models\AppSetting;
use App\Models\ForumAnswer;
use App\Models\ForumAnswerDripItem;
use App\Models\ForumPost;
use App\Models\User;
use Illuminate\Console\Command;

class PostForumAnswers extends Command
{
    protected $signature = 'forum:post-answers {--force : Run even if answer automation is paused}';

    protected $description = 'Post 1 random queued forum answer using a seed account and delete it from the queue.';

    public function handle(): int
    {
        $enabled = filter_var(AppSetting::get('forum_answers_enabled', '1'), FILTER_VALIDATE_BOOLEAN);

        if (! $enabled && ! $this->option('force')) {
            $this->info('Forum answer automation is paused.');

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

        $item = ForumAnswerDripItem::query()->inRandomOrder()->first();

        if (! $item) {
            $this->info('No queued forum answers.');

            return self::SUCCESS;
        }

        $post = ForumPost::find($item->forum_post_id);
        if (! $post) {
            $item->delete();
            $this->warn('Removed orphaned queued answer (post deleted).');

            return self::SUCCESS;
        }

        $existingAuthorIds = ForumAnswer::where('forum_post_id', $post->id)->pluck('user_id')->all();
        $excludeIds = array_unique(array_merge([$post->user_id], $existingAuthorIds));
        $available = array_values(array_diff($seedAccountIds, $excludeIds));
        $pool = ! empty($available) ? $available : $seedAccountIds;
        $authorId = $pool[array_rand($pool)];

        ForumAnswer::create([
            'forum_post_id' => $post->id,
            'user_id' => $authorId,
            'body' => $item->body,
            'vote_score' => 0,
            'upvotes_count' => 0,
            'downvotes_count' => 0,
        ]);

        $post->increment('answers_count');
        $item->delete();
        User::where('id', $authorId)->update(['last_active_at' => now()]);

        $this->info('Posted 1 forum answer.');

        return self::SUCCESS;
    }
}
