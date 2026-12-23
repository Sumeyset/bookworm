<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\Auth\OtherDevicesController;
use App\Http\Controllers\Auth\TwoFactorController;
use App\Http\Controllers\AuthorController;
use App\Http\Controllers\BarnabyController;
use App\Http\Controllers\BookClubController;
use App\Http\Controllers\BookController;
use App\Http\Controllers\BookEntryController;
use App\Http\Controllers\BookPdfController;
use App\Http\Controllers\BookPdfHighlightController;
use App\Http\Controllers\BookRatingController;
use App\Http\Controllers\BookshopController;
use App\Http\Controllers\BuddyReadController;
use App\Http\Controllers\ChallengeController;
use App\Http\Controllers\CoverController;
use App\Http\Controllers\DecorPositionController;
use App\Http\Controllers\ExportController;
use App\Http\Controllers\FeedController;
use App\Http\Controllers\FollowController;
use App\Http\Controllers\ImportController;
use App\Http\Controllers\InsightsController;
use App\Http\Controllers\LibraryController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OnboardingController;
use App\Http\Controllers\PostController;
use App\Http\Controllers\ProController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PushSubscriptionController;
use App\Http\Controllers\QuoteController;
use App\Http\Controllers\QuoteWallController;
use App\Http\Controllers\ReactionController;
use App\Http\Controllers\ReaderDrawingController;
use App\Http\Controllers\ReadingLogController;
use App\Http\Controllers\ReadingRoomController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\SafetyController;
use App\Http\Controllers\SecurityTxtController;
use App\Http\Controllers\SeriesController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\ShareController;
use App\Http\Controllers\ShelfEntryController;
use App\Http\Controllers\ShelfNoteController;
use App\Http\Controllers\ShelfStyleController;
use App\Http\Controllers\ShopController;
use App\Http\Controllers\SpoilerController;
use App\Http\Controllers\SponsoredBookController;
use App\Http\Controllers\SupportController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\WelcomeController;
use App\Http\Controllers\YearInReadingController;
use App\Http\Middleware\EnsureAdmin;
use App\Models\User;
use Illuminate\Support\Facades\Route;

Route::get('/', WelcomeController::class)->name('home');
Route::view('/offline', 'offline')->name('offline');
Route::view('/privacy', 'legal.privacy')->name('privacy');
Route::view('/terms', 'legal.terms')->name('terms');
Route::view('/advertise', 'legal.advertise')->name('advertise');
Route::get('/.well-known/security.txt', SecurityTxtController::class)->name('security.txt');
Route::post('/locale', LocaleController::class)->middleware('throttle:30,1')->name('locale.switch');
Route::get('/help', [SupportController::class, 'show'])->name('help.show');
Route::post('/help', [SupportController::class, 'store'])->middleware('throttle:5,10')->name('help.store');
Route::match(['get', 'post'], '/email/unsubscribe/{user}', function (User $user) {
    $user->forceFill(['weekly_email' => false])->save();

    return view('emails.unsubscribed');
})->middleware('signed')->name('email.unsubscribe');
Route::post('/stripe/webhook', [ProController::class, 'webhook'])->middleware('throttle:120,1')->name('stripe.webhook');
Route::post('/paddle/webhook', [ProController::class, 'paddleWebhook'])->middleware('throttle:120,1')->name('paddle.webhook');
Route::get('/posts/{post}', [PostController::class, 'show'])->whereNumber('post')->middleware('throttle:120,1')->name('posts.show');
Route::get('/quotes/{quote:share_token}', [QuoteController::class, 'showPublic'])->name('quotes.public');
Route::get('/covers/{book}', [CoverController::class, 'show'])->name('covers.show');
// Public share pages (only for readers who turned sharing on)
Route::get('/u/{user:username}', [ShareController::class, 'tree'])->name('share.tree');
Route::get('/u/{user:username}/year/{year?}', [YearInReadingController::class, 'show'])->whereNumber('year')->name('year.show');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    Route::post('/two-factor/enable', [TwoFactorController::class, 'enable'])->middleware('throttle:6,1')->name('two-factor.enable');
    Route::post('/two-factor/confirm', [TwoFactorController::class, 'confirm'])->middleware('throttle:10,1')->name('two-factor.confirm');
    Route::post('/two-factor/recovery-codes', [TwoFactorController::class, 'recoveryCodes'])->middleware('throttle:6,1')->name('two-factor.recovery-codes');
    Route::delete('/two-factor', [TwoFactorController::class, 'disable'])->middleware('throttle:6,1')->name('two-factor.disable');
    Route::delete('/sessions/others', [OtherDevicesController::class, 'destroy'])->middleware('throttle:6,1')->name('other-devices.destroy');
    Route::post('/push/subscriptions', [PushSubscriptionController::class, 'store'])->middleware('throttle:20,1')->name('push.subscribe');
    Route::delete('/push/subscriptions', [PushSubscriptionController::class, 'destroy'])->name('push.unsubscribe');
    Route::patch('/settings/privacy', [SafetyController::class, 'privacy'])->name('settings.privacy');
    Route::get('/follow-requests', [SafetyController::class, 'requests'])->name('follow-requests.index');
    Route::post('/follow-requests/{user:username}', [SafetyController::class, 'approve'])->name('follow-requests.approve');
    Route::delete('/follow-requests/{user:username}', [SafetyController::class, 'decline'])->name('follow-requests.decline');
    Route::post('/users/{user:username}/block', [SafetyController::class, 'block'])->name('users.block');
    Route::delete('/users/{user:username}/block', [SafetyController::class, 'unblock'])->name('users.unblock');
    Route::post('/reports', [ReportController::class, 'store'])->middleware('throttle:20,1')->name('reports.store');
    Route::middleware(EnsureAdmin::class)->group(function () {
        Route::get('/admin', [AdminController::class, 'index'])->name('admin.index');
        Route::get('/admin/users.csv', [AdminController::class, 'exportUsers'])->middleware('throttle:6,1')->name('admin.users.export');
        Route::post('/admin/users/{user}/suspend', [AdminController::class, 'suspend'])->name('admin.users.suspend');
        Route::delete('/admin/books/{book}', [AdminController::class, 'destroyBook'])->name('admin.books.destroy');
        Route::get('/admin/help', [SupportController::class, 'index'])->name('admin.help');
        Route::post('/admin/help/{ticket}', [SupportController::class, 'reply'])->name('admin.help.reply');
        Route::get('/admin/bookshops', [BookshopController::class, 'index'])->name('admin.bookshops');
        Route::post('/admin/bookshops', [BookshopController::class, 'store'])->name('admin.bookshops.store');
        Route::put('/admin/bookshops/{bookshop}', [BookshopController::class, 'update'])->name('admin.bookshops.update');
        Route::delete('/admin/bookshops/{bookshop}', [BookshopController::class, 'destroy'])->name('admin.bookshops.destroy');
        Route::get('/admin/sponsored', [SponsoredBookController::class, 'index'])->name('admin.sponsored');
        Route::post('/admin/sponsored', [SponsoredBookController::class, 'store'])->name('admin.sponsored.store');
        Route::put('/admin/sponsored/{sponsoredBook}', [SponsoredBookController::class, 'update'])->name('admin.sponsored.update');
        Route::delete('/admin/sponsored/{sponsoredBook}', [SponsoredBookController::class, 'destroy'])->name('admin.sponsored.destroy');
    });
    Route::get('/sponsored/{sponsoredBook}/go', [SponsoredBookController::class, 'go'])->middleware('throttle:60,1')->name('sponsored.go');
    Route::get('/admin/reports', [ReportController::class, 'index'])->name('admin.reports');
    Route::post('/admin/reports/{report}', [ReportController::class, 'resolve'])->name('admin.reports.resolve');
    Route::patch('/settings/reminders', [SettingsController::class, 'reminders'])->name('settings.reminders');
    Route::patch('/settings/timezone', [SettingsController::class, 'timezone'])->middleware('throttle:10,1')->name('settings.timezone');
    Route::get('/books', [BookController::class, 'index'])->middleware('throttle:search')->name('books.index');
    Route::get('/library', [LibraryController::class, 'index'])->name('library.index');
    Route::post('/books/{book}/shelf', [LibraryController::class, 'update'])->name('books.shelf.update');
    Route::post('/books/{book}/series', [SeriesController::class, 'update'])->middleware('throttle:30,1')->name('books.series');
    Route::post('/books/{book}/log', [ReadingLogController::class, 'store'])->name('books.log');
    Route::post('/shelves/{slot}/title', [LibraryController::class, 'updateShelfTitle'])->name('shelves.title.update');
    Route::patch('/shelf/{book}', [ShelfEntryController::class, 'update'])->name('shelf.entry.update');
    Route::patch('/shelf/{book}/move', [ShelfEntryController::class, 'move'])->name('shelf.entry.move');
    Route::delete('/shelves/{slot}/books/{book}', [LibraryController::class, 'removeBookFromShelf'])->name('shelves.books.remove');
    Route::get('/feed', [FeedController::class, 'index'])->name('feed.index');
    Route::get('/onboarding', [OnboardingController::class, 'show'])->name('onboarding.show');
    Route::post('/onboarding', [OnboardingController::class, 'store'])->name('onboarding.store');
    Route::post('/onboarding/skip', [OnboardingController::class, 'skip'])->name('onboarding.skip');
    Route::post('/pdfs/{bookPdf}/highlights/{highlight}/quote', [QuoteController::class, 'store'])->name('quotes.store');
    Route::post('/quotes/{quote}/share', [QuoteController::class, 'share'])->name('quotes.share');
    Route::delete('/quotes/{quote}', [QuoteController::class, 'destroy'])->name('quotes.destroy');
    Route::post('/books/rating', [BookRatingController::class, 'store'])->name('books.rate');
    Route::get('/books/new', [BookEntryController::class, 'create'])->name('books.create');
    Route::post('/books/new', [BookEntryController::class, 'store'])->middleware('throttle:20,1')->name('books.store');
    Route::get('/books/{book}/edit', [BookEntryController::class, 'edit'])->name('books.edit');
    Route::put('/books/{book}', [BookEntryController::class, 'update'])->middleware('throttle:30,1')->name('books.update');
    Route::get('/books/{book}', [BookController::class, 'show'])->name('books.show');
    Route::get('/authors/{name}', [AuthorController::class, 'show'])->where('name', '.+')->name('authors.show');
    Route::post('/books/{book}/pdfs', [BookPdfController::class, 'store'])->name('books.pdfs.store');
    Route::get('/books/{book}/pdfs/{bookPdf}', [BookPdfController::class, 'download'])->name('books.pdfs.download');
    Route::get('/books/{book}/pdfs/{bookPdf}/read', [BookPdfController::class, 'reader'])->name('books.pdfs.reader');
    Route::get('/books/{book}/pdfs/{bookPdf}/file', [BookPdfController::class, 'file'])->name('books.pdfs.file');
    Route::delete('/books/{book}/pdfs/{bookPdf}', [BookPdfController::class, 'destroy'])->name('books.pdfs.destroy');
    Route::get('/books/{book}/pdfs/{bookPdf}/highlights', [BookPdfHighlightController::class, 'index'])->name('books.pdfs.highlights.index');
    Route::post('/books/{book}/pdfs/{bookPdf}/highlights', [BookPdfHighlightController::class, 'store'])->name('books.pdfs.highlights.store');
    Route::delete('/books/{book}/pdfs/{bookPdf}/highlights/{highlight}', [BookPdfHighlightController::class, 'destroy'])->name('books.pdfs.highlights.destroy');
    Route::get('/books/{book}/pdfs/{bookPdf}/drawings', [ReaderDrawingController::class, 'index'])->name('books.pdfs.drawings.index');
    Route::post('/books/{book}/pdfs/{bookPdf}/drawings', [ReaderDrawingController::class, 'store'])->middleware('throttle:240,1')->name('books.pdfs.drawings.store');
    Route::post('/books/{book}/pdfs/{bookPdf}/drawings/clear', [ReaderDrawingController::class, 'clear'])->name('books.pdfs.drawings.clear');
    Route::delete('/books/{book}/pdfs/{bookPdf}/drawings/{drawing}', [ReaderDrawingController::class, 'destroy'])->name('books.pdfs.drawings.destroy');
    Route::post('/books/{book}/reviews', [ReviewController::class, 'store'])->name('reviews.store');
    Route::delete('/reviews/{review}', [ReviewController::class, 'destroy'])->name('reviews.destroy');
    Route::get('/users', [UserController::class, 'index'])->name('users.index');
    Route::get('/users/suggest', [UserController::class, 'suggest'])->middleware('throttle:120,1')->name('users.suggest');

    // Barnaby the worm (AI reading assistant)
    Route::post('/barnaby/chat', [BarnabyController::class, 'chat'])->name('barnaby.chat');
    Route::post('/barnaby/who', [BarnabyController::class, 'who'])->name('barnaby.who');
    Route::get('/barnaby/weekly', [BarnabyController::class, 'weekly'])->middleware('throttle:20,1')->name('barnaby.weekly');
    Route::post('/barnaby/explain', [BarnabyController::class, 'explain'])->name('barnaby.explain');
    Route::post('/barnaby/recap/{book}', [BarnabyController::class, 'recap'])->name('barnaby.recap');
    Route::post('/barnaby/buddy-reads/{buddyRead}/questions', [BarnabyController::class, 'discussion'])->name('barnaby.discussion');

    // Direct messages
    Route::get('/messages', [MessageController::class, 'index'])->name('messages.index');
    Route::get('/messages/contacts', [MessageController::class, 'contacts'])->name('messages.contacts');
    Route::get('/messages/list', [MessageController::class, 'list'])->middleware('throttle:120,1')->name('messages.list');
    Route::get('/messages/unread', [MessageController::class, 'unread'])->middleware('throttle:60,1')->name('messages.unread');
    Route::get('/messages/attachments/{attachment}', [MessageController::class, 'attachment'])->name('messages.attachment');
    Route::get('/messages/to/{user:username}', [MessageController::class, 'start'])->name('messages.start');
    Route::get('/messages/{conversation}', [MessageController::class, 'show'])->whereNumber('conversation')->name('messages.show');
    Route::post('/messages/{conversation}', [MessageController::class, 'store'])->whereNumber('conversation')->middleware('throttle:60,1')->name('messages.store');
    Route::get('/messages/{conversation}/poll', [MessageController::class, 'poll'])->whereNumber('conversation')->middleware('throttle:120,1')->name('messages.poll');
    Route::post('/messages/{conversation}/accept', [MessageController::class, 'accept'])->whereNumber('conversation')->name('messages.accept');
    Route::delete('/messages/{conversation}', [MessageController::class, 'destroy'])->whereNumber('conversation')->name('messages.destroy');
    Route::delete('/messages/sent/{message}', [MessageController::class, 'unsend'])->whereNumber('message')->middleware('throttle:60,1')->name('messages.unsend');
    Route::post('/posts/{post}/send', [MessageController::class, 'sendPost'])->middleware('throttle:30,1')->name('posts.send');

    // Posts, likes and replies
    Route::post('/posts', [PostController::class, 'store'])->middleware('throttle:posting')->name('posts.store');
    Route::delete('/posts/{post}', [PostController::class, 'destroy'])->name('posts.destroy');
    Route::post('/react/{type}/{id}/like', [ReactionController::class, 'like'])->whereIn('type', ['post', 'review'])->whereNumber('id')->middleware('throttle:reactions')->name('reactions.like');
    Route::get('/react/{type}/{id}/likes', [ReactionController::class, 'likers'])->whereIn('type', ['post', 'review'])->whereNumber('id')->middleware('throttle:60,1')->name('reactions.likers');
    Route::post('/react/{type}/{id}/comments', [ReactionController::class, 'comment'])->whereIn('type', ['post', 'review'])->whereNumber('id')->middleware('throttle:posting')->name('reactions.comment');
    Route::delete('/comments/{comment}', [ReactionController::class, 'destroyComment'])->name('comments.destroy');
    Route::patch('/spoiler/{type}/{id}', SpoilerController::class)->whereIn('type', ['comment', 'review', 'post'])->whereNumber('id')->middleware('throttle:reactions')->name('spoiler.toggle');

    // Notifications
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::get('/notifications/{id}', [NotificationController::class, 'open'])->name('notifications.open');
    Route::post('/notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.readAll');

    // Quote wall
    Route::get('/quotes', [QuoteWallController::class, 'index'])->name('quotes.index');

    // Import from Goodreads / StoryGraph
    Route::get('/import', [ImportController::class, 'show'])->name('import.show');
    Route::get('/export', ExportController::class)->middleware('throttle:10,1')->name('export');
    Route::get('/export/everything', [ExportController::class, 'everything'])->middleware('throttle:3,1')->name('export.everything');
    Route::post('/import', [ImportController::class, 'store'])->middleware('throttle:import')->name('import.store');
    Route::get('/import/{token}', [ImportController::class, 'preview'])->name('import.preview');
    Route::post('/import/{token}', [ImportController::class, 'confirm'])->middleware('throttle:import')->name('import.confirm');
    Route::delete('/import/{token}', [ImportController::class, 'cancel'])->name('import.cancel');

    // Sharing
    Route::post('/share/toggle', [ShareController::class, 'toggle'])->name('share.toggle');
    Route::post('/shelf-style', ShelfStyleController::class)->name('shelf.style');
    Route::get('/shop', [ShopController::class, 'index'])->name('shop.index');
    Route::post('/shelf-notes/{item}', [ShelfNoteController::class, 'store'])->middleware('throttle:20,1')->name('shelf-notes.store');
    Route::delete('/shelf-notes/{note}', [ShelfNoteController::class, 'destroy'])->name('shelf-notes.destroy');
    Route::get('/pro', [ProController::class, 'show'])->name('pro.show');
    Route::get('/insights', InsightsController::class)->name('insights.show');
    Route::get('/go/{bookshop}/{book}', [BookshopController::class, 'go'])->middleware('throttle:60,1')->name('bookshops.go');
    Route::post('/pro/checkout', [ProController::class, 'checkout'])->middleware('throttle:10,1')->name('pro.checkout');
    Route::post('/pro/portal', [ProController::class, 'portal'])->name('pro.portal');
    Route::post('/pro/cancel', [ProController::class, 'cancel'])->middleware('throttle:10,1')->name('pro.cancel');
    Route::post('/pro/resume', [ProController::class, 'resume'])->middleware('throttle:10,1')->name('pro.resume');
    Route::post('/decor-positions', [DecorPositionController::class, 'store'])->middleware('throttle:60,1')->name('decor.positions');
    Route::delete('/decor-positions', [DecorPositionController::class, 'destroy'])->name('decor.positions.reset');
    Route::post('/shop/streak-freeze', [ShopController::class, 'freeze'])->name('shop.freeze');
    Route::post('/shop/{item}', [ShopController::class, 'buy'])->whereAlpha('item')->name('shop.buy');
    Route::post('/shop/{item}/gift', [ShopController::class, 'gift'])->whereAlpha('item')->middleware('throttle:posting')->name('shop.gift');
    Route::post('/shop/{item}/toggle', [ShopController::class, 'toggle'])->whereAlpha('item')->name('shop.toggle');

    // Monthly reading challenges and badges
    Route::get('/challenges', [ChallengeController::class, 'index'])->name('challenges.index');

    // Reading rooms
    Route::get('/rooms', [ReadingRoomController::class, 'index'])->name('rooms.index');
    Route::post('/rooms', [ReadingRoomController::class, 'store'])->middleware('throttle:10,1')->name('rooms.store');
    Route::get('/rooms/{room}', [ReadingRoomController::class, 'show'])->name('rooms.show');
    Route::post('/rooms/{room}/join', [ReadingRoomController::class, 'join'])->name('rooms.join');
    Route::delete('/rooms/{room}/leave', [ReadingRoomController::class, 'leave'])->name('rooms.leave');
    Route::get('/rooms/{room}/state', [ReadingRoomController::class, 'state'])->middleware('throttle:60,1')->name('rooms.state');
    Route::post('/rooms/{room}/messages', [ReadingRoomController::class, 'message'])->middleware('throttle:30,1')->name('rooms.message');

    // Book clubs
    Route::get('/clubs', [BookClubController::class, 'index'])->name('clubs.index');
    Route::post('/clubs', [BookClubController::class, 'store'])->middleware('throttle:posting')->name('clubs.store');
    Route::get('/clubs/{club}', [BookClubController::class, 'show'])->name('clubs.show');
    Route::patch('/clubs/{club}', [BookClubController::class, 'update'])->name('clubs.update');
    Route::post('/clubs/{club}/join', [BookClubController::class, 'join'])->name('clubs.join');
    Route::delete('/clubs/{club}/leave', [BookClubController::class, 'leave'])->name('clubs.leave');
    Route::post('/clubs/{club}/invite', [BookClubController::class, 'invite'])->middleware('throttle:posting')->name('clubs.invite');
    Route::post('/clubs/{club}/rounds', [BookClubController::class, 'startRound'])->name('clubs.rounds.store');
    Route::post('/clubs/{club}/rounds/finish', [BookClubController::class, 'finishRound'])->name('clubs.rounds.finish');
    Route::post('/clubs/{club}/sections/{section}/posts', [BookClubController::class, 'post'])->middleware('throttle:posting')->name('clubs.posts.store');
    Route::delete('/clubs/{club}/posts/{post}', [BookClubController::class, 'destroyPost'])->name('clubs.posts.destroy');
    Route::delete('/clubs/{club}/members/{member}', [BookClubController::class, 'removeMember'])->name('clubs.members.remove');
    Route::post('/barnaby/clubs/{club}/sections/{section}/questions', [BarnabyController::class, 'clubQuestions'])->name('barnaby.club');

    // Buddy reads
    Route::get('/buddy-reads', [BuddyReadController::class, 'index'])->name('buddy.index');
    Route::post('/buddy-reads', [BuddyReadController::class, 'store'])->middleware('throttle:posting')->name('buddy.store');
    Route::get('/buddy-reads/{buddyRead}', [BuddyReadController::class, 'show'])->name('buddy.show');
    Route::post('/buddy-reads/{buddyRead}/join', [BuddyReadController::class, 'join'])->name('buddy.join');
    Route::delete('/buddy-reads/{buddyRead}/leave', [BuddyReadController::class, 'leave'])->name('buddy.leave');
    Route::post('/buddy-reads/{buddyRead}/invite', [BuddyReadController::class, 'invite'])->middleware('throttle:posting')->name('buddy.invite');
    Route::post('/buddy-reads/{buddyRead}/comments', [BuddyReadController::class, 'comment'])->middleware('throttle:posting')->name('buddy.comment');
    Route::get('/users/{user:username}', [UserController::class, 'show'])->name('users.show');
    Route::get('/users/{user:username}/followers', [UserController::class, 'connections'])->defaults('list', 'followers')->name('users.followers');
    Route::get('/users/{user:username}/following', [UserController::class, 'connections'])->defaults('list', 'following')->name('users.following');
    Route::post('/users/{user:username}/follow', [FollowController::class, 'store'])->name('users.follow');
    Route::delete('/users/{user:username}/follow', [FollowController::class, 'destroy'])->name('users.unfollow');
});

require __DIR__ . '/auth.php';

// Unknown pages go through the web middleware too, so the 404 page speaks the reader's language.
Route::any('{fallbackPlaceholder}', fn () => abort(404))->where('fallbackPlaceholder', '.*')->fallback();
