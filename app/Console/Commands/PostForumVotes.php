<?php

namespace App\Console\Commands;

use App\Models\AppSetting;
use App\Models\ForumPost;
use App\Models\ForumVote;
use App\Models\User;
use Illuminate\Console\Command;

class PostForumVotes extends Command
{
    protected $signature = 'forum:post-votes {--force : Run even if vote automation is paused}';

    protected $description = 'Cast 1 random vote (mostly upvote, occasional downvote) on a recent approved forum post using a seed account.';

    public function handle(): int
    {
        $enabled = filter_var(AppSetting::get('forum_votes_enabled', '1'), FILTER_VALIDATE_BOOLEAN);

        if (! $enabled && ! $this->option('force')) {
            $this->info('Forum vote automation is paused.');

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

        $post = ForumPost::query()
            ->where('moderation_status', 'approved')
            ->where('created_at', '>=', now()->subDays(14))
            ->inRandomOrder()
            ->first()
            ?? ForumPost::query()
                ->where('moderation_status', 'approved')
                ->inRandomOrder()
                ->first();

        if (! $post) {
            $this->info('No approved forum posts found.');

            return self::SUCCESS;
        }

        $existingVoterIds = ForumVote::query()
            ->where('voteable_type', ForumPost::class)
            ->where('voteable_id', $post->id)
            ->pluck('user_id')
            ->all();

        $excludeIds = array_unique(array_merge([$post->user_id], $existingVoterIds));
        $available = array_values(array_diff($seedAccountIds, $excludeIds));

        if (empty($available)) {
            $this->info('All seed accounts have already voted on the selected post.');

            return self::SUCCESS;
        }

        $voterId = $available[array_rand($available)];
        // 85% chance upvote, 15% chance downvote
        $value = random_int(1, 100) <= 85 ? 1 : -1;

        ForumVote::create([
            'user_id' => $voterId,
            'voteable_type' => ForumPost::class,
            'voteable_id' => $post->id,
            'value' => $value,
        ]);

        if ($value === 1) {
            $post->increment('upvotes_count');
            $post->increment('vote_score');
        } else {
            $post->increment('downvotes_count');
            $post->decrement('vote_score');
        }

        $label = $value === 1 ? 'upvote' : 'downvote';
        User::where('id', $voterId)->update(['last_active_at' => now()]);
        $this->info("Cast 1 {$label} on post #{$post->id}.");

        return self::SUCCESS;
    }
}
