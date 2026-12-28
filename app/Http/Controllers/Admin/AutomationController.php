<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AppSetting;
use App\Models\Chapter;
use App\Models\ChapterCompletion;
use App\Models\ChatDripItem;
use App\Models\DailyStudyLog;
use App\Models\ForumAnswerDripItem;
use App\Models\ForumDripItem;
use App\Models\Subject;
use App\Models\User;
use App\Models\UserAppreciation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class AutomationController extends Controller
{
    public function index(string $tab = 'queue'): Response
    {
        $seedAccounts = User::query()
            ->where('is_seed_account', true)
            ->latest()
            ->get(['id', 'name', 'username', 'email', 'curriculum', 'institution', 'image_path', 'created_at']);

        $dripItems = ForumDripItem::query()
            ->with(['subject:id,name'])
            ->latest()
            ->get();

        $chatItems = ChatDripItem::query()
            ->latest()
            ->get();

        $answerItems = ForumAnswerDripItem::query()
            ->with(['forumPost:id,slug,body'])
            ->orderBy('id')
            ->get();

        $subjects = Cache::remember('automation:subjects_with_chapters', now()->addHours(6), function () {
            return Subject::query()
                ->select(['id', 'name', 'course'])
                ->with(['chapters:id,subject_id,name'])
                ->orderBy('name')
                ->get()
                ->map(fn (Subject $s) => [
                    'id' => $s->id,
                    'name' => $s->name,
                    'course' => $s->course,
                    'chapters' => $s->chapters->map(fn ($c) => [
                        'id' => $c->id,
                        'name' => $c->name,
                    ])->values()->all(),
                ])
                ->values()
                ->all();
        });

        return Inertia::render('admin/Automation', [
            'activeTab' => $tab,
            'seedAccounts' => $seedAccounts,
            'dripItems' => $dripItems,
            'answerItems' => $answerItems,
            'chatItems' => $chatItems,
            'subjects' => $subjects,
            'settings' => [
                'enabled' => filter_var(AppSetting::get('forum_drip_enabled', '1'), FILTER_VALIDATE_BOOLEAN),
                'answers_enabled' => filter_var(AppSetting::get('forum_answers_enabled', '1'), FILTER_VALIDATE_BOOLEAN),
                'votes_enabled' => filter_var(AppSetting::get('forum_votes_enabled', '1'), FILTER_VALIDATE_BOOLEAN),
                'chat_enabled' => filter_var(AppSetting::get('chat_drip_enabled', '1'), FILTER_VALIDATE_BOOLEAN),
            ],
            'stats' => [
                'seed_accounts_count' => $seedAccounts->count(),
                'pending_count' => $dripItems->count(),
                'answers_queue_count' => $answerItems->count(),
                'chat_pending_count' => $chatItems->count(),
            ],
        ]);
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'enabled' => ['required', 'boolean'],
            'answers_enabled' => ['required', 'boolean'],
            'votes_enabled' => ['required', 'boolean'],
            'chat_enabled' => ['required', 'boolean'],
        ]);

        AppSetting::set('forum_drip_enabled', $validated['enabled'] ? '1' : '0');
        AppSetting::set('forum_answers_enabled', $validated['answers_enabled'] ? '1' : '0');
        AppSetting::set('forum_votes_enabled', $validated['votes_enabled'] ? '1' : '0');
        AppSetting::set('chat_drip_enabled', $validated['chat_enabled'] ? '1' : '0');

        return back()->with('success', 'Automation settings updated.');
    }

    public function storeSeedAccounts(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'users_json' => ['required', 'string'],
            'avatars' => ['nullable', 'array'],
            'avatars.*' => ['image', 'max:2048'],
        ]);

        $decoded = json_decode($validated['users_json'], true);
        if (! is_array($decoded) || empty($decoded)) {
            return back()->withErrors(['users_json' => 'Please provide a valid non-empty JSON array of users.']);
        }

        // Prepare uploaded avatar files (shuffled, assigned round-robin with no repeats while available)
        $avatarFiles = $request->hasFile('avatars') ? $request->file('avatars') : [];
        if (! empty($avatarFiles)) {
            shuffle($avatarFiles);
        }
        $avatarIndex = 0;

        $chapterPoolCache = [];
        $createdUserIds = [];
        $now = now();
        $created = 0;

        foreach ($decoded as $entry) {
            if (! is_array($entry) || empty($entry['name']) || empty($entry['username'])) {
                continue;
            }

            $name = trim($entry['name']);
            $username = trim($entry['username']);
            $email = ! empty($entry['email'])
                ? trim($entry['email'])
                : Str::slug($username, '.').'@seed.local';

            if (User::where('email', $email)->orWhere('username', $username)->exists()) {
                continue;
            }

            $imagePath = ! empty($avatarFiles)
                ? $avatarFiles[$avatarIndex++ % count($avatarFiles)]->store('users/profile-images')
                : null;

            $curriculum = $entry['curriculum'] ?? 'hsc';
            $group = $entry['group'] ?? 'science';

            $privacyRoll = random_int(1, 100);
            $activityPrivacy = $entry['activity_privacy'] ?? match (true) {
                $privacyRoll <= 15 => 'private',
                $privacyRoll <= 35 => 'appreciators_only',
                default => 'public',
            };

            $user = User::create([
                'name' => $name,
                'username' => $username,
                'email' => $email,
                'password' => Hash::make(Str::random(32)),
                'email_verified_at' => $now,
                'is_seed_account' => true,
                'curriculum' => $curriculum,
                'group' => $group,
                'batch' => $entry['batch'] ?? null,
                'institution' => $entry['institution'] ?? null,
                'activity_privacy' => $activityPrivacy,
                'image_path' => $imagePath,
                'last_active_at' => $now->copy()->subMinutes(random_int(5, 1440)),
            ]);

            // Seed realistic syllabus progress (15%–50% of matching chapters)
            $poolKey = "{$curriculum}:{$group}";
            if (! isset($chapterPoolCache[$poolKey])) {
                $chapterPoolCache[$poolKey] = Chapter::query()
                    ->whereHas('subject', function ($q) use ($curriculum, $group) {
                        $q->where('course', $curriculum)
                            ->where(function ($sub) use ($group) {
                                $sub->where('group', $group)
                                    ->orWhere('group', 'common')
                                    ->orWhereNull('group');
                            });
                    })
                    ->pluck('id')
                    ->all();
            }

            $chapterIds = $chapterPoolCache[$poolKey];
            if (! empty($chapterIds)) {
                $minCount = max(1, (int) floor(count($chapterIds) * 0.15));
                $maxCount = max($minCount, (int) floor(count($chapterIds) * 0.50));
                $pickCount = min(count($chapterIds), random_int($minCount, $maxCount));

                $shuffled = $chapterIds;
                shuffle($shuffled);
                $completionRows = [];
                foreach (array_slice($shuffled, 0, $pickCount) as $chapterId) {
                    $completionRows[] = [
                        'user_id' => $user->id,
                        'chapter_id' => $chapterId,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
                ChapterCompletion::insert($completionRows);
            }

            // Seed moderate daily study logs over the past 21 days (30–180 min on ~50% of days)
            $studyRows = [];
            for ($daysAgo = 0; $daysAgo < 21; $daysAgo++) {
                if (random_int(1, 100) > 50) {
                    continue;
                }
                $studyRows[] = [
                    'user_id' => $user->id,
                    'study_date' => $now->copy()->subDays($daysAgo)->toDateString(),
                    'total_seconds' => random_int(1800, 10800),
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
            if (! empty($studyRows)) {
                DailyStudyLog::insert($studyRows);
            }

            $createdUserIds[] = $user->id;
            $created++;
        }

        // Randomly appreciate a few other users (seed + real) so profiles look naturally connected
        if (! empty($createdUserIds)) {
            $targetPool = User::query()->pluck('id')->all();
            $appreciationRows = [];
            foreach ($createdUserIds as $seedId) {
                $candidates = array_values(array_diff($targetPool, [$seedId]));
                if (empty($candidates)) {
                    continue;
                }
                shuffle($candidates);
                $pickCount = min(count($candidates), random_int(2, 6));
                foreach (array_slice($candidates, 0, $pickCount) as $targetId) {
                    $appreciationRows[] = [
                        'user_id' => $targetId,
                        'appreciator_id' => $seedId,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
            }
            if (! empty($appreciationRows)) {
                UserAppreciation::insertOrIgnore($appreciationRows);
            }
        }

        return back()->with('success', "Created {$created} seed account(s).");
    }

    public function destroySeedAccount(Request $request, ?User $user = null): RedirectResponse
    {
        $ids = $request->input('ids', $user ? [$user->id] : []);
        $ids = array_filter((array) $ids);

        if (empty($ids)) {
            return back()->withErrors(['ids' => 'No seed accounts selected.']);
        }

        $deleted = User::query()
            ->where('is_seed_account', true)
            ->whereIn('id', $ids)
            ->delete();

        return back()->with('success', "Deleted {$deleted} seed account(s).");
    }

    public function storeDripItems(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'items_json' => ['required', 'string'],
        ]);

        $decoded = json_decode($validated['items_json'], true);
        if (! is_array($decoded) || empty($decoded)) {
            return back()->withErrors(['items_json' => 'Please provide a valid non-empty JSON array of questions.']);
        }

        $created = 0;
        foreach ($decoded as $entry) {
            if (! is_array($entry) || empty($entry['body'])) {
                continue;
            }

            $answers = [];
            foreach ($entry['answers'] ?? [] as $answer) {
                if (is_string($answer) && trim($answer) !== '') {
                    $answers[] = trim($answer);
                } elseif (is_array($answer) && ! empty($answer['body'])) {
                    $answers[] = trim($answer['body']);
                }
            }

            $created++;
            ForumDripItem::create([
                'curriculum' => in_array($entry['curriculum'] ?? 'hsc', ['hsc', 'ssc'], true) ? $entry['curriculum'] : 'hsc',
                'subject_id' => $entry['subject_id'] ?? null,
                'chapter_id' => $entry['chapter_id'] ?? null,
                'body' => trim($entry['body']),
                'answers' => $answers,
            ]);
        }

        return back()->with('success', "Added {$created} forum post(s) to the queue.");
    }

    public function destroyDripItem(Request $request, ?ForumDripItem $item = null): RedirectResponse
    {
        $ids = $request->input('ids', $item ? [$item->id] : []);
        $ids = array_filter((array) $ids);

        if (empty($ids)) {
            return back()->withErrors(['ids' => 'No queued items selected.']);
        }

        $deleted = ForumDripItem::whereIn('id', $ids)->delete();

        return back()->with('success', "Deleted {$deleted} queued item(s).");
    }

    public function runNow(string $type): RedirectResponse
    {
        $command = match ($type) {
            'questions' => 'forum:post-questions',
            'answers' => 'forum:post-answers',
            'votes' => 'forum:post-votes',
            'chat' => 'chat:process-drip',
        };

        Artisan::call($command, ['--force' => true]);
        $output = trim(Artisan::output());

        return back()->with('success', $output ?: "Executed {$command}.");
    }

    public function destroyAnswerItem(Request $request, ?ForumAnswerDripItem $item = null): RedirectResponse
    {
        $ids = $request->input('ids', $item ? [$item->id] : []);
        $ids = array_filter((array) $ids);

        if (empty($ids)) {
            return back()->withErrors(['ids' => 'No queued answers selected.']);
        }

        $deleted = ForumAnswerDripItem::whereIn('id', $ids)->delete();

        return back()->with('success', "Deleted {$deleted} queued answer(s).");
    }

    public function storeChatItems(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'messages_json' => ['required', 'string'],
        ]);

        $decoded = json_decode($validated['messages_json'], true);
        if (! is_array($decoded) || empty($decoded)) {
            return back()->withErrors(['messages_json' => 'Please provide a valid non-empty JSON array of messages.']);
        }

        $seedAccountIds = User::query()
            ->where('is_seed_account', true)
            ->orderBy('id')
            ->pluck('id')
            ->all();

        $resolveFakeUser = function (mixed $userIndex) use ($seedAccountIds): ?int {
            if (empty($seedAccountIds)) {
                return null;
            }
            if (is_numeric($userIndex)) {
                $idx = max(0, (int) $userIndex - 1) % count($seedAccountIds);

                return $seedAccountIds[$idx];
            }

            return $seedAccountIds[array_rand($seedAccountIds)];
        };

        $created = 0;
        foreach ($decoded as $entry) {
            if (! is_array($entry)) {
                continue;
            }

            $text = trim((string) ($entry['message'] ?? $entry['content'] ?? ''));
            if ($text === '') {
                continue;
            }

            ChatDripItem::create([
                'content' => $text,
                'assigned_user_id' => $resolveFakeUser($entry['user'] ?? null),
            ]);
            $created++;
        }

        return back()->with('success', "Added {$created} chat message(s) to the queue.");
    }

    public function destroyChatItem(Request $request, ?ChatDripItem $item = null): RedirectResponse
    {
        $ids = $request->input('ids', $item ? [$item->id] : []);
        $ids = array_filter((array) $ids);

        if (empty($ids)) {
            return back()->withErrors(['ids' => 'No queued chat messages selected.']);
        }

        $deleted = ChatDripItem::whereIn('id', $ids)->delete();

        return back()->with('success', "Deleted {$deleted} queued chat message(s).");
    }
}
