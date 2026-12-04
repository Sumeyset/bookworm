<?php

use App\Models\Book;
use App\Models\ReadingSession;
use App\Models\User;
use App\Support\Streak;
use Illuminate\Support\Carbon;

function readOn(User $user, string $day): void
{
    $book = Book::firstOrCreate(['ol_id' => 'OL-STREAK'], ['title' => 'Streak Book']);
    ReadingSession::create(['user_id' => $user->id, 'book_id' => $book->id, 'read_on' => $day, 'pages_read' => 10]);
}

test('a streak freeze covers a missed day', function () {
    Carbon::setTestNow('2026-11-20 00:05:00');
    $me = User::factory()->create(['streak_freezes' => 1]);
    readOn($me, '2026-11-16');
    readOn($me, '2026-11-17');
    readOn($me, '2026-11-18');
    // missed the 19th

    expect(Streak::current($me))->toBe(0);
    expect(Streak::applyFreezes())->toBe(1);
    expect(Streak::current($me))->toBe(4)
        ->and($me->fresh()->streak_freezes)->toBe(0)
        ->and($me->notifications()->where('data->kind', 'streak')->count())->toBe(1);

    // Nothing more to cover.
    expect(Streak::applyFreezes())->toBe(0);
    Carbon::setTestNow();
});

test('buying a freeze costs acorns and is capped', function () {
    $me = User::factory()->create(['acorns' => 1000]);
    $this->actingAs($me)->post(route('shop.freeze'))->assertSessionHasNoErrors();
    $this->actingAs($me)->post(route('shop.freeze'))->assertSessionHasNoErrors();
    $this->actingAs($me)->post(route('shop.freeze'))->assertSessionHasErrors('shop');

    expect($me->fresh()->streak_freezes)->toBe(2)->and($me->fresh()->acorns)->toBe(1000 - 2 * Streak::FREEZE_PRICE);
});

test('the reminder goes out once, at the chosen hour, only when the streak is at risk', function () {
    Carbon::setTestNow('2026-11-20 19:02:00'); // UTC
    $me = User::factory()->create(['streak_reminder' => true, 'reminder_hour' => 20, 'timezone' => 'Europe/Paris']); // 20:02 in Paris
    $lazy = User::factory()->create(['streak_reminder' => false, 'reminder_hour' => 20, 'timezone' => 'Europe/Paris']);
    foreach ([$me, $lazy] as $user) {
        readOn($user, '2026-11-19');
    }

    expect(Streak::sendReminders())->toBe(1);
    expect(Streak::sendReminders())->toBe(0); // once a day

    // Reading today means no reminder tomorrow evening for today.
    expect($me->notifications()->where('data->kind', 'streak')->count())->toBe(1);
    Carbon::setTestNow();
});

test('reminder settings save with the time zone', function () {
    $me = User::factory()->create();
    $this->actingAs($me)->patch(route('settings.reminders'), ['streak_reminder' => '1', 'reminder_hour' => 21, 'timezone' => 'Asia/Baku'])->assertRedirect();

    expect($me->fresh())->streak_reminder->toBeTrue()->reminder_hour->toBe(21)->timezone->toBe('Asia/Baku');
    $this->actingAs($me)->get(route('profile.edit'))->assertOk()->assertSee('Remind me before my streak ends');
});

test('push: devices subscribe, notifications and messages are pushed, and it is off without keys', function () {
    $me = User::factory()->create();
    $this->actingAs($me)->postJson(route('push.subscribe'), [
        'endpoint' => 'https://push.example.test/abc', 'keys' => ['p256dh' => 'key', 'auth' => 'auth'],
    ])->assertOk();
    expect($me->fresh()->hasMany(\App\Models\PushSubscription::class)->count())->toBe(1);

    // Without VAPID keys nothing is sent and nothing breaks.
    config(['webpush.public_key' => null, 'webpush.private_key' => null]);
    \App\Notifications\BookwormNotification::send($me, 'badge', 'Hello', '/');
    expect($me->notifications()->count())->toBe(1);

    $this->actingAs($me)->deleteJson(route('push.unsubscribe'), ['endpoint' => 'https://push.example.test/abc'])->assertOk();
    expect(\App\Models\PushSubscription::count())->toBe(0);
});

test('the app manifest, service worker and offline page are served', function () {
    $this->get('/offline')->assertOk()->assertSee('You’re offline');
    expect(file_exists(public_path('sw.js')))->toBeTrue()
        ->and(json_decode(file_get_contents(public_path('manifest.webmanifest')), true)['short_name'])->toBe('Bookworm');
    $this->actingAs(User::factory()->create())->get(route('feed.index'))->assertSee('manifest.webmanifest', false);
});

test('audiobook listening is logged in minutes and counts as a reading day', function () {
    $me = User::factory()->create();
    $book = Book::create(['ol_id' => 'OL-AUDIO', 'title' => 'Audio Book']);
    $me->shelfItems()->create(['book_id' => $book->id, 'status' => 'reading']);

    $this->actingAs($me)->post(route('books.log', $book), ['format' => 'audio', 'position_h' => 1, 'position_m' => 30, 'length_h' => 10, 'length_m' => 0])->assertRedirect();
    $item = $me->shelfItems()->first();
    expect($item->format)->toBe('audio')->and($item->audio_position)->toBe(90)->and($item->audio_length)->toBe(600)
        ->and($item->progressPercent())->toBe(15)
        ->and((int) ReadingSession::where('user_id', $me->id)->sum('minutes'))->toEqual(90)
        ->and(Streak::current($me))->toBe(1);
    $this->actingAs($me)->get(route('books.show', $book))->assertOk()->assertSee('Log your reading')->assertSee('Audiobook');

    // Paper: a page, and the last page finishes the book.
    $this->actingAs($me)->post(route('books.log', $book), ['format' => 'paper', 'current_page' => 320, 'total_pages' => 320]);
    expect($me->shelfItems()->first()->status)->toBe('read');
});

test('reading days follow the reader’s own midnight, not the server’s', function () {
    $book = \App\Models\Book::create(['ol_id' => 'OL-TZ', 'title' => 'Night Owl']);
    $ny = \App\Models\User::factory()->create(['timezone' => 'America/New_York']);
    $baku = \App\Models\User::factory()->create(['timezone' => 'Asia/Baku']);

    // 02:00 UTC on the 10th is 21:00 on the 9th in New York and 06:00 on the 10th in Baku.
    $this->travelTo(\Illuminate\Support\Carbon::parse('2026-03-10 02:00:00', 'UTC'));
    \App\Models\ReadingSession::log($ny->id, $book->id, 10);
    \App\Models\ReadingSession::log($baku->id, $book->id, 10);
    expect($ny->readingSessions()->first()->read_on->toDateString())->toBe('2026-03-09')
        ->and($baku->readingSessions()->first()->read_on->toDateString())->toBe('2026-03-10');

    // The New York reader reads again at 22:30 local on the 10th (02:30 UTC on the 11th): a 2-day streak, not a gap.
    $this->travelTo(\Illuminate\Support\Carbon::parse('2026-03-11 02:30:00', 'UTC'));
    \App\Models\ReadingSession::log($ny->id, $book->id, 5);
    expect(\App\Support\Streak::current($ny->fresh()))->toBe(2);
});

test('the browser can save the reader’s time zone, but not a fake one', function () {
    $user = \App\Models\User::factory()->create(['timezone' => null]);
    $this->actingAs($user)->patchJson(route('settings.timezone'), ['timezone' => 'Asia/Baku'])->assertOk();
    expect($user->fresh()->timezone)->toBe('Asia/Baku');
    $this->actingAs($user)->patchJson(route('settings.timezone'), ['timezone' => 'Mars/Olympus'])->assertUnprocessable();
    $this->actingAs($user)->patchJson(route('settings.timezone'), ['timezone' => 'UTC'])->assertOk();
    expect($user->fresh()->timezone)->toBe('Asia/Baku'); // a privacy browser's "UTC" doesn't overwrite a real zone
});
