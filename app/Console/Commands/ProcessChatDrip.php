<?php

namespace App\Console\Commands;

use App\Events\ChatMessageSent;
use App\Models\AppSetting;
use App\Models\ChatDripItem;
use App\Models\ChatMessage;
use App\Models\User;
use Illuminate\Console\Command;

class ProcessChatDrip extends Command
{
    protected $signature = 'chat:process-drip {--force : Run even if chat automation is paused or not yet due}';

    protected $description = 'Post queued global chat messages using seed accounts on a natural random cadence.';

    public function handle(): int
    {
        $enabled = filter_var(AppSetting::get('chat_drip_enabled', '1'), FILTER_VALIDATE_BOOLEAN);
        $force = (bool) $this->option('force');

        if (! $enabled && ! $force) {
            $this->info('Global chat drip automation is paused.');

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

        $item = ChatDripItem::query()->orderBy('id')->first();

        if (! $item) {
            $this->info('No queued chat messages.');

            return self::SUCCESS;
        }

        if ($item->assigned_user_id && in_array($item->assigned_user_id, $seedAccountIds, true)) {
            $authorId = $item->assigned_user_id;
        } else {
            // Avoid repeating the same author as the last chat message when possible
            $lastUserId = ChatMessage::latest('id')->value('user_id');

            $available = $lastUserId ? array_values(array_diff($seedAccountIds, [$lastUserId])) : $seedAccountIds;
            $pool = ! empty($available) ? $available : $seedAccountIds;
            $authorId = $pool[array_rand($pool)];
        }

        $message = ChatMessage::create([
            'user_id' => $authorId,
            'content' => $item->content,
        ]);

        User::where('id', $authorId)->update(['last_active_at' => now()]);

        $maxMessages = (int) AppSetting::get('global_chat_max_messages', 200);
        ChatMessage::pruneOldMessages($maxMessages);

        try {
            broadcast(new ChatMessageSent($message));
        } catch (\Throwable $e) {
            // Ignore broadcast failures in testing or if pusher is offline
        }

        $item->delete();

        $this->info('Posted 1 global chat message.');

        return self::SUCCESS;
    }
}
