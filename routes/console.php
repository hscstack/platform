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

// 4. Post queued forum questions every 2 hours (9 AM – 11 PM GMT+6)
Schedule::command('forum:post-questions')
    ->timezone('Asia/Dhaka')
    ->everyTwoHours()
    ->between('09:00', '23:00')
    ->withoutOverlapping();

// 5. Post 1 random queued forum answer every hour (9 AM – 11 PM GMT+6)
Schedule::command('forum:post-answers')
    ->timezone('Asia/Dhaka')
    ->hourly()
    ->between('09:00', '23:00')
    ->withoutOverlapping();

// 6. Cast 1 random vote (mostly upvote) on an approved forum post every 45 minutes (9 AM – 11 PM GMT+6)
Schedule::command('forum:post-votes')
    ->timezone('Asia/Dhaka')
    ->cron('*/45 * * * *')
    ->between('09:00', '23:00')
    ->withoutOverlapping();

// 7. Process queued global chat drip messages every 5 minutes (9 AM – 11 PM GMT+6)
Schedule::command('chat:process-drip')
    ->timezone('Asia/Dhaka')
    ->everyFiveMinutes()
    ->between('09:00', '23:00')
    ->withoutOverlapping();
