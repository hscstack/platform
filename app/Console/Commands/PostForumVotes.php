<?php

namespace App\Console\Commands;

use App\Models\AppSetting;
use App\Models\ForumAnswer;
use App\Models\ForumPost;
use App\Models\ForumVote;
use App\Models\Resource;
use App\Models\ResourceVote;
use App\Models\User;
use Illuminate\Console\Command;

class PostForumVotes extends Command
{
    protected $signature = 'forum:post-votes {--force : Run even if vote automation is paused}';

    protected $description = 'Cast 1 random vote (mostly upvote, occasional downvote) on a forum post, forum answer, or note/resource using a seed account.';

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

        // Weighted pick: 50% forum post, 35% note/resource, 15% forum answer
        $roll = random_int(1, 100);
        $order = match (true) {
            $roll <= 50 => ['post', 'resource', 'answer'],
            $roll <= 85 => ['resource', 'post', 'answer'],
            default => ['answer', 'post', 'resource'],
        };

        foreach ($order as $targetType) {
            $result = match ($targetType) {
                'post' => $this->voteOnForumPost($seedAccountIds),
                'answer' => $this->voteOnForumAnswer($seedAccountIds),
                'resource' => $this->voteOnResource($seedAccountIds),
            };

            if ($result !== null) {
                $this->info($result);

                return self::SUCCESS;
            }
        }

        $this->info('No eligible forum post, answer, or resource found to vote on.');

        return self::SUCCESS;
    }

    private function voteOnForumPost(array $seedAccountIds): ?string
    {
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
            return null;
        }

        $existingVoterIds = ForumVote::query()
            ->where('voteable_type', ForumPost::class)
            ->where('voteable_id', $post->id)
            ->pluck('user_id')
            ->all();

        $voterId = $this->pickVoter($seedAccountIds, $post->user_id, $existingVoterIds);
        if (! $voterId) {
            return null;
        }

        $value = $this->pickVoteValue();

        ForumVote::create([
            'user_id' => $voterId,
            'voteable_type' => ForumPost::class,
            'voteable_id' => $post->id,
            'value' => $value,
        ]);

        $this->applyCounters($post, $value);
        User::where('id', $voterId)->update(['last_active_at' => now()]);

        return 'Cast 1 '.($value === 1 ? 'upvote' : 'downvote')." on forum post #{$post->id}.";
    }

    private function voteOnForumAnswer(array $seedAccountIds): ?string
    {
        $answer = ForumAnswer::query()
            ->whereHas('post', fn ($q) => $q->where('moderation_status', 'approved'))
            ->where('created_at', '>=', now()->subDays(14))
            ->inRandomOrder()
            ->first()
            ?? ForumAnswer::query()
                ->whereHas('post', fn ($q) => $q->where('moderation_status', 'approved'))
                ->inRandomOrder()
                ->first();

        if (! $answer) {
            return null;
        }

        $existingVoterIds = ForumVote::query()
            ->where('voteable_type', ForumAnswer::class)
            ->where('voteable_id', $answer->id)
            ->pluck('user_id')
            ->all();

        $voterId = $this->pickVoter($seedAccountIds, $answer->user_id, $existingVoterIds);
        if (! $voterId) {
            return null;
        }

        $value = $this->pickVoteValue();

        ForumVote::create([
            'user_id' => $voterId,
            'voteable_type' => ForumAnswer::class,
            'voteable_id' => $answer->id,
            'value' => $value,
        ]);

        $this->applyCounters($answer, $value);
        User::where('id', $voterId)->update(['last_active_at' => now()]);

        return 'Cast 1 '.($value === 1 ? 'upvote' : 'downvote')." on forum answer #{$answer->id}.";
    }

    private function voteOnResource(array $seedAccountIds): ?string
    {
        $resource = Resource::query()
            ->where('status', 'approved')
            ->where('created_at', '>=', now()->subDays(30))
            ->inRandomOrder()
            ->first()
            ?? Resource::query()
                ->where('status', 'approved')
                ->inRandomOrder()
                ->first();

        if (! $resource) {
            return null;
        }

        $existingVoterIds = ResourceVote::query()
            ->where('resource_id', $resource->id)
            ->pluck('user_id')
            ->all();

        $voterId = $this->pickVoter($seedAccountIds, $resource->user_id, $existingVoterIds);
        if (! $voterId) {
            return null;
        }

        $value = $this->pickVoteValue();

        ResourceVote::create([
            'resource_id' => $resource->id,
            'user_id' => $voterId,
            'value' => $value,
        ]);

        $this->applyCounters($resource, $value);
        User::where('id', $voterId)->update(['last_active_at' => now()]);

        return 'Cast 1 '.($value === 1 ? 'upvote' : 'downvote')." on resource #{$resource->id}.";
    }

    private function pickVoter(array $seedAccountIds, ?int $authorId, array $existingVoterIds): ?int
    {
        $exclude = array_filter(array_unique(array_merge([$authorId], $existingVoterIds)));
        $available = array_values(array_diff($seedAccountIds, $exclude));

        return empty($available) ? null : $available[array_rand($available)];
    }

    private function pickVoteValue(): int
    {
        // 85% chance upvote, 15% chance downvote
        return random_int(1, 100) <= 85 ? 1 : -1;
    }

    private function applyCounters(ForumPost|ForumAnswer|Resource $model, int $value): void
    {
        if ($value === 1) {
            $model->increment('upvotes_count');
            $model->increment('vote_score');
        } else {
            $model->increment('downvotes_count');
            $model->decrement('vote_score');
        }
    }
}
