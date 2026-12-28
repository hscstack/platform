<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// 1. Clean up stale/unused resources and models first at 00:00 (12:00 AM)
Schedule::command('resources:clean-unused-images')
    ->dailyAt('00:00')
    ->withoutOverlapping();

Schedule::command('model:prune')
    ->dailyAt('00:00')
    ->withoutOverlapping();

// 2. Run backup 30 minutes later at 00:30 after deletions are complete
Schedule::command('backup:drive')
    ->dailyAt('00:30')
    ->withoutOverlapping();

// 3. Refresh sitemap at 01:00
Schedule::command('seo:sitemap')
    ->dailyAt('01:00')
    ->withoutOverlapping();

// 4. Forum questions (~2.5h avg: 09:13, 12:13, 14:13, 17:13, 19:13, 22:13 GMT+6)
Schedule::command('forum:post-questions')
    ->timezone('Asia/Dhaka')
    ->cron('13 9,12,14,17,19,22 * * *')
    ->withoutOverlapping();

// 5. Forum answers (45 min gaps, 9 AM – 11 PM GMT+6: 09:00, 09:45, 10:30, 11:15, 12:00, ...)
Schedule::command('forum:post-answers')
    ->timezone('Asia/Dhaka')
    ->cron('0,45 9,12,15,18,21 * * *')
    ->withoutOverlapping();

Schedule::command('forum:post-answers')
    ->timezone('Asia/Dhaka')
    ->cron('30 10,13,16,19,22 * * *')
    ->withoutOverlapping();

Schedule::command('forum:post-answers')
    ->timezone('Asia/Dhaka')
    ->cron('15 11,14,17,20 * * *')
    ->withoutOverlapping();

// 6. Random votes (every 20 min at :07, :27, :47, 9 AM – 11 PM GMT+6)
Schedule::command('forum:post-votes')
    ->timezone('Asia/Dhaka')
    ->cron('7,27,47 * * * *')
    ->between('09:00', '23:00')
    ->withoutOverlapping();

// 7. Global chat (every 5 min, 9 AM – 11 PM GMT+6)
Schedule::command('chat:process-drip')
    ->timezone('Asia/Dhaka')
    ->everyFiveMinutes()
    ->between('09:00', '23:00')
    ->withoutOverlapping();
