<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BlogController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\ForumController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LeaderboardController;
use App\Http\Controllers\NoteController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PeerController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PushSubscriptionController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ResourceController;
use App\Http\Controllers\ShortUrlController;
use App\Http\Controllers\StudyTrackerController;
use App\Http\Controllers\SupportTicketController;
use App\Http\Controllers\UserProfileController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::middleware('throttle:60,1')->get('/api/auth/status', function (Request $request) {
    return response()->json([
        'authenticated' => Auth::check(),
        'user' => $request->user(),
    ]);
});

Route::middleware(['throttle:60,1', 'auth'])->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::get('/account/delete', [ProfileController::class, 'deleteAccount'])->name('account.delete');
    Route::post('/api/short-urls', [ShortUrlController::class, 'store'])->name('short-urls.store');

    // Signed Account Deletion by User
    Route::withoutMiddleware(['auth'])->middleware(['throttle:6,1'])->group(function () {
        Route::get('/account/delete/verify/{user}', [ProfileController::class, 'showConfirm'])->name('account.delete.verify');
        Route::post('/account/delete/verify/{user}', [ProfileController::class, 'confirmDelete'])->middleware('signed')->name('account.delete.confirm');
    });

    // Blog Authoring & Management
    Route::middleware('permission:create blogs|manage blogs')->group(function () {
        Route::get('/blogs/create', [BlogController::class, 'create'])->name('blogs.create');
        Route::post('/blogs', [BlogController::class, 'store'])->name('blogs.store');
    });
    Route::middleware('can:update,blog')->group(function () {
        Route::get('/blogs/{blog}/edit', [BlogController::class, 'edit'])->name('blogs.edit');
        Route::match(['post', 'patch'], '/blogs/{blog}/patch', [BlogController::class, 'update'])->name('blogs.update');
    });
    Route::delete('/blogs/{blog}', [BlogController::class, 'destroy'])
        ->middleware('can:delete,blog')
        ->name('blogs.destroy');

    // Product Management
    Route::middleware('permission:manage products')->group(function () {
        Route::get('/products/create', [ProductController::class, 'create'])->name('products.create');
        Route::post('/products', [ProductController::class, 'store'])->name('products.store');
        Route::get('/products/{product}/edit', [ProductController::class, 'edit'])->name('products.edit');
        Route::match(['post', 'patch'], '/products/{product}/patch', [ProductController::class, 'update'])->name('products.update');
        Route::delete('/products/{product}', [ProductController::class, 'destroy'])->name('products.destroy');
    });

    Route::post('/blogs/{blog}/react', [BlogController::class, 'toggleReaction'])->name('blogs.react');
    Route::post('/blogs/{blog}/comments', [BlogController::class, 'storeComment'])->name('blogs.comments.store');
    Route::delete('/blogs/comments/{comment}', [BlogController::class, 'destroyComment'])->name('blogs.comments.destroy');

    // Resource Actions & Uploads
    Route::middleware('throttle:10,1')->post('/resources/upload-url', [ResourceController::class, 'generateUploadUrl'])->name('resources.upload-url');
    Route::middleware('throttle:10,1')->post('/resources/fetch-playlist', [ResourceController::class, 'fetchPlaylist'])->name('resources.fetch-playlist');
    Route::post('/resources', [ResourceController::class, 'store'])->name('resources.store');
    Route::patch('/resources/{resource}', [ResourceController::class, 'update'])->middleware('can:update,resource')->name('resources.update');
    Route::post('/resources/{resource}/vote', [ResourceController::class, 'vote'])->name('resources.vote');
    Route::post('/resources/{resource}/comments', [ResourceController::class, 'storeComment'])->name('resources.comments.store');
    Route::delete('/resources/comments/{comment}', [ResourceController::class, 'destroyComment'])->name('resources.comments.destroy');
    Route::post('/resources/comments/{comment}/report', [ReportController::class, 'store'])->defaults('reportable_type', 'resource_comment')->name('resources.comments.report');

    // Centralized Public Reporting Route
    Route::post('/reports', [ReportController::class, 'store'])->name('reports.store');

    // My Submissions
    Route::get('/my-submissions', [ResourceController::class, 'mySubmissions'])->name('submissions.index');
    Route::post('/tracker/chapters/{chapter}/toggle', [StudyTrackerController::class, 'toggleChapter'])->name('tracker.chapters.toggle');
    Route::post('/tracker/nodes/{chapter}/toggle', [StudyTrackerController::class, 'toggleChapter'])->name('tracker.nodes.toggle');
    Route::post('/tracker/log-time', [StudyTrackerController::class, 'logTime'])->name('tracker.log-time');
    Route::post('/tracker/reset-today', [StudyTrackerController::class, 'resetToday'])->name('tracker.reset-today');
    Route::post('/tracker/curriculum', [StudyTrackerController::class, 'updateCurriculum'])->name('tracker.curriculum');
    Route::post('/u/{user}/appreciate', [UserProfileController::class, 'toggleAppreciate'])->name('user.appreciate');
    Route::post('/u/{user}/poke', [UserProfileController::class, 'poke'])->name('user.poke');
    Route::get('/support/my-tickets', [SupportTicketController::class, 'myTickets'])->name('support.my-tickets');
    Route::post('/support/tickets', [SupportTicketController::class, 'store'])->name('support.tickets.store');

    // Forum Authenticated Actions
    Route::middleware('throttle:10,1')->post('/forum/upload-url', [ForumController::class, 'generateUploadUrl'])->name('forum.upload-url');
    Route::post('/forum', [ForumController::class, 'store'])->name('forum.store');
    Route::post('/forum/questions', [ForumController::class, 'store'])->name('forum.questions.store');
    Route::delete('/forum/posts/{post:id}', [ForumController::class, 'destroy'])->name('forum.destroy');
    Route::post('/forum/posts/{post:id}/report', [ForumController::class, 'report'])->name('forum.posts.report');
    Route::post('/forum/posts/{post:id}/answers', [ForumController::class, 'storeAnswer'])->name('forum.answers.store');
    Route::delete('/forum/answers/{answer}', [ForumController::class, 'destroyAnswer'])->name('forum.answers.destroy');
    Route::post('/forum/answers/{answer}/report', [ForumController::class, 'reportAnswer'])->name('forum.answers.report');
    Route::post('/forum/posts/{post:id}/vote', [ForumController::class, 'votePost'])->name('forum.posts.vote');
    Route::post('/forum/answers/{answer}/vote', [ForumController::class, 'voteAnswer'])->name('forum.answers.vote');

    Route::get('/me', function (Request $request) {
        return redirect()->route('user.profile', ['username' => $request->user()->username]);
    })->name('me');

    // In-App Notifications
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/mark-all-read', [NotificationController::class, 'markAllRead'])->name('notifications.mark-all-read');
    Route::post('/notifications/{id}/read', [NotificationController::class, 'markAsRead'])->name('notifications.read');
    Route::delete('/notifications/clear-all', [NotificationController::class, 'clearAll'])->name('notifications.clear-all');

    // Web Push Subscriptions
    Route::get('/api/webpush/key', [PushSubscriptionController::class, 'key'])->name('webpush.key');
    Route::post('/api/webpush/subscribe', [PushSubscriptionController::class, 'store'])->name('webpush.subscribe');
    Route::post('/api/webpush/unsubscribe', [PushSubscriptionController::class, 'destroy'])->name('webpush.unsubscribe');

    // Global Chat Actions
    Route::post('/api/chat/messages', [ChatController::class, 'store'])->name('chat.messages.store');
    Route::delete('/api/chat/messages/{message}', [ChatController::class, 'destroy'])->name('chat.messages.destroy');
    Route::post('/api/chat/reports', [ChatController::class, 'report'])->name('chat.reports.store');
    Route::middleware('throttle:60,1')->post('/api/chat/messages/{message}/reactions', [ChatController::class, 'toggleReaction'])->name('chat.messages.react');
});

// Global Chat Messages List (Public Read)
Route::middleware('throttle:60,1')->get('/api/chat/messages', [ChatController::class, 'index'])->name('chat.messages.index');

Route::prefix('admin')
    ->middleware(['throttle:45,1', 'auth', 'verified', 'permission:view admin'])
    ->name('admin.')
    ->group(base_path('routes/admin.php'));

Route::get('/local/oauth2callback', function (Request $request) {
    abort_unless(app()->environment('local'), 403);

    dd($request->code);
});

Route::middleware('throttle:60,1')->group(function () {
    Route::inertia('/privacy-policy', 'legal/PrivacyPolicy');
    Route::inertia('/terms-service', 'legal/TermsConditions');
    Route::inertia('/content-policy', 'legal/ContentPolicy');
    Route::inertia('/donate', 'Donate')->name('donate');
    Route::get('/support', [SupportTicketController::class, 'index'])->name('support.index');
    Route::inertia('/join', 'platform/JoinTeam');
    Route::inertia('/guide', 'ContributorGuide');
    Route::inertia('/ai', 'ai/Index');
    Route::get('/products', [ProductController::class, 'index'])->name('products.index');
    Route::permanentRedirect('/projects', '/products');

    Route::inertia('/about', 'platform/About')->name('about');
    Route::get('/contributors', [HomeController::class, 'aboutUs'])->name('contributors');
    Route::redirect('/about-us', '/contributors', 301);

    Route::get('/login', [AuthController::class, 'index'])->name('login');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/auth/google', [AuthController::class, 'redirectToGoogle'])->name('auth.google');
    Route::get('/auth/google/callback', [AuthController::class, 'handleGoogleCallback'])->name('auth.google.callback');
    Route::get('/onboarding', [AuthController::class, 'showOnboarding'])->name('onboarding');
    Route::post('/api/check-username', [AuthController::class, 'checkUsername'])->name('api.check-username');
    Route::post('/onboarding', [AuthController::class, 'completeOnboarding'])->name('onboarding.complete');

    Route::get('/blogs', [BlogController::class, 'index'])->name('blogs.index');
    Route::get('/blogs/{blog}', [BlogController::class, 'show'])
        ->middleware('can:view,blog')
        ->name('blogs.show');
    Route::get('/forum', [ForumController::class, 'index'])->name('forum.index');
    Route::get('/forum/questions/{post:slug}', [ForumController::class, 'show'])->name('forum.show');
    Route::get('/chat', [ChatController::class, 'index'])->name('chat.index');
    Route::get('/peers', [PeerController::class, 'index'])->name('peers.index');
    Route::get('/tracker', [StudyTrackerController::class, 'index'])->name('tracker.index');
    Route::get('/leaderboard', [LeaderboardController::class, 'index'])->name('leaderboard.index');
    Route::get('/u/{user}/appreciators', [UserProfileController::class, 'appreciators'])->name('user.appreciators');
    Route::get('/u/{user}/appreciating', [UserProfileController::class, 'appreciating'])->name('user.appreciating');
    Route::get('/u/{username}', [UserProfileController::class, 'show'])->name('user.profile');

    Route::get('/', [HomeController::class, 'index'])->name('index');
    Route::get('/api/feed', [HomeController::class, 'feed'])->name('feed.api');

    Route::get('/notes', [NoteController::class, 'index'])->name('notes.index');
    Route::get('/resources', [NoteController::class, 'index'])->name('resources.index');

    Route::get('/resources/{id}', [ResourceController::class, 'show'])->name('resources.show');
});
