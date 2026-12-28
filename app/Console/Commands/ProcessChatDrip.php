<?php

namespace App\Console\Commands;

use App\Models\AppSetting;
use App\Models\ChatDripItem;
use App\Models\ChatMessage;
use App\Models\User;
use Illuminate\Console\Command;

class ProcessChatDrip extends Command
{
    protected $signature = 'chat:process-drip {--force : Run even if chat automation is paused or not yet due}';

    protected $description = 'Post queued global chat messages using fake users on a natural random cadence.';

    public function handle(): int
    {
        $enabled = filter_var(AppSetting::get('chat_drip_enabled', '1'), FILTER_VALIDATE_BOOLEAN);
        $force = (bool) $this->option('force');

        if (! $enabled && ! $force) {
            $this->info('Global chat drip automation is paused.');

            return self::SUCCESS;
        }

        $fakeUserIds = User::query()
            ->where('is_fake_user', true)
            ->pluck('id')
            ->all();

        if (empty($fakeUserIds)) {
            $this->warn('No fake users found. Create fake users first.');

            return self::SUCCESS;
        }

        $item = ChatDripItem::query()->orderBy('id')->first();

        if (! $item) {
            $this->info('No queued chat messages.');

            return self::SUCCESS;
        }

        if ($item->assigned_user_id && in_array($item->assigned_user_id, $fakeUserIds, true)) {
            $authorId = $item->assigned_user_id;
        } else {
            // Avoid repeating the same author as the last fake chat message when possible
            $lastUserId = ChatDripItem::query()
                ->where('status', 'posted')
                ->whereNotNull('chat_message_id')
                ->latest('posted_at')
                ->first()
                ?->chatMessage
                ?->user_id;

            $available = $lastUserId ? array_values(array_diff($fakeUserIds, [$lastUserId])) : $fakeUserIds;
            $pool = ! empty($available) ? $available : $fakeUserIds;
            $authorId = $pool[array_rand($pool)];
        }

        $message = ChatMessage::create([
            'user_id' => $authorId,
            'content' => $item->content,
        ]);

        $item->delete();

        $this->info('Posted 1 global chat message.');

        return self::SUCCESS;
    }
}
