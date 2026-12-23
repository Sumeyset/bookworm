<?php

use App\Models\Book;
use App\Models\Post;
use App\Models\SponsoredBook;
use App\Models\User;
use App\Support\Acorns;
use App\Support\Pro;

/** Paddle keys set, so Pro can be bought and Pro extras are locked for free readers. */
function paddleOn(array $extra = []): void
{
    config(['services.paddle' => array_merge([
        'environment' => 'sandbox', 'api_key' => 'pdl_key', 'client_token' => 'test_tok', 'webhook_secret' => 'pdl_secret',
        'price_monthly' => 'pri_m', 'price_yearly' => 'pri_y',
        'acorn_packs' => ['handful' => ['pri_acorn_s', 500, '$0.99'], 'sack' => ['pri_acorn_l', 4000, '$4.99']],
        'gifts' => ['month' => ['pri_gift_m', 1, '$2.99'], 'year' => ['pri_gift_y', 12, '$19.99']],
    ], $extra)]);
}

function paddlePost($test, array $event)
{
    $body = json_encode($event);
    $ts = time();

    return $test->call('POST', route('paddle.webhook'), [], [], [], ['HTTP_PADDLE_SIGNATURE' => 'ts=' . $ts . ';h1=' . hash_hmac('sha256', $ts . ':' . $body, 'pdl_secret'), 'CONTENT_TYPE' => 'application/json'], $body);
}

test('nothing is locked until Pro can actually be bought', function () {
    $free = User::factory()->create();
    expect(Pro::locked($free))->toBeFalse();

    paddleOn();
    expect(Pro::locked($free))->toBeTrue();
    $free->forceFill(['pro_gifted_until' => now()->addWeek()])->save();
    expect(Pro::locked($free->fresh()))->toBeFalse()->and($free->fresh()->isPro())->toBeTrue();
});

test('Barnaby: recaps and "who is this" are Pro extras, and running out points to Pro', function () {
    paddleOn();
    config(['barnaby.providers' => ['gemini'], 'barnaby.gemini.key' => 'k', 'barnaby.per_day' => 1]);
    $free = User::factory()->create();
    $book = Book::create(['ol_id' => 'OL-PX', 'title' => 'Emma']);
    $free->shelfItems()->create(['book_id' => $book->id, 'status' => 'reading', 'current_page' => 30]);

    $this->actingAs($free)->postJson(route('barnaby.recap', $book))->assertOk()->assertJsonPath('pro', true)->assertJsonPath('upgrade', route('pro.show'));
    $this->postJson(route('barnaby.who'), ['name' => 'Emma', 'book_id' => $book->id, 'page' => 30])->assertOk()->assertJsonPath('pro', true);

    Http::fake(['generativelanguage.googleapis.com/*' => Http::response(['candidates' => [['content' => ['parts' => [['text' => 'Hello!']]]]]])]);
    $this->postJson(route('barnaby.chat'), ['message' => 'Hi'])->assertOk();
    $this->postJson(route('barnaby.chat'), ['message' => 'Again'])->assertStatus(429)
        ->assertJsonPath('upgrade', route('pro.show'))
        ->assertJsonPath('reply', fn ($reply) => str_contains($reply, 'Bookworm Pro'));

    $free->forceFill(['pro_until' => now()->addMonth()])->save();
    $this->actingAs($free->fresh())->postJson(route('barnaby.recap', $book))->assertOk()->assertJsonPath('reply', 'Hello!');
});

test('Pro decorations: bought only on Pro, packed away when Pro ends, not gifted to free readers', function () {
    paddleOn();
    $me = User::factory()->create(['acorns' => 1000]);
    $friend = User::factory()->create();

    expect(Acorns::buy($me, 'blossom'))->toContain('Pro');
    expect($me->decorations()->count())->toBe(0);

    $me->forceFill(['pro_until' => now()->addMonth()])->save();
    expect(Acorns::buy($me, 'blossom'))->toBeNull();
    expect(Acorns::enabled($me))->toContain('blossom');
    expect(Acorns::gift($me, $friend, 'aurora'))->toContain('isn’t on Pro');

    $me->forceFill(['pro_until' => now()->subDay()])->save();
    expect(Acorns::enabled($me->fresh()))->not->toContain('blossom');
    $this->actingAs($me->fresh())->get(route('shop.index'))->assertOk()->assertSee('Yours · back on with Pro ✦');
});

test('the window nook is a Pro shelf, but readers who already picked it keep it', function () {
    paddleOn();
    $free = User::factory()->create();
    $this->actingAs($free)->post(route('shelf.style'), ['style' => 'window'])->assertRedirect(route('pro.show'));
    expect($free->fresh()->shelf_style)->not->toBe('window');

    $old = User::factory()->create(['shelf_style' => 'window']);
    $this->actingAs($old)->post(route('shelf.style'), ['style' => 'window'])->assertRedirect();
    expect($old->fresh()->shelf_style)->toBe('window');
});

test('Pro quote card designs need Pro', function () {
    paddleOn();
    $free = User::factory()->create();
    $this->actingAs($free)->post(route('posts.store'), ['type' => 'quote', 'quote_text' => 'A line', 'card_style' => 'gilded'])->assertSessionHasErrors('card_style');

    $free->forceFill(['pro_until' => now()->addMonth()])->save();
    $this->actingAs($free->fresh())->post(route('posts.store'), ['type' => 'quote', 'quote_text' => 'A line', 'card_style' => 'gilded'])->assertSessionHasNoErrors();
    expect(Post::latest('id')->value('card_style'))->toBe('gilded');
});

test('acorn packs and Pro gifts are paid once, and what was bought comes from the price, not the browser', function () {
    paddleOn();
    $buyer = User::factory()->create(['acorns' => 0]);
    $friend = User::factory()->create();

    $event = ['event_id' => 'evt_t1', 'event_type' => 'transaction.completed', 'data' => [
        'id' => 'txn_1', 'subscription_id' => null,
        'custom_data' => ['user_id' => (string) $buyer->id, 'pack' => 'sack'],
        'items' => [['price' => ['id' => 'pri_acorn_s'], 'quantity' => 1]],
    ]];
    paddlePost($this, $event)->assertOk();
    paddlePost($this, $event)->assertSee('Already handled');
    expect($buyer->fresh()->acorns)->toBe(500);

    // Pro readers don't get the 1.25× bonus on bought acorns.
    $buyer->forceFill(['pro_until' => now()->addMonth()])->save();
    paddlePost($this, ['event_id' => 'evt_t2', 'event_type' => 'transaction.completed', 'data' => [
        'id' => 'txn_2', 'custom_data' => ['user_id' => (string) $buyer->id], 'items' => [['price' => ['id' => 'pri_acorn_l'], 'quantity' => 1]],
    ]])->assertOk();
    expect($buyer->fresh()->acorns)->toBe(4500);

    paddlePost($this, ['event_id' => 'evt_t3', 'event_type' => 'transaction.completed', 'data' => [
        'id' => 'txn_3', 'custom_data' => ['user_id' => (string) $buyer->id, 'gift_to' => (string) $friend->id], 'items' => [['price' => ['id' => 'pri_gift_y'], 'quantity' => 1]],
    ]])->assertOk();
    $friend->refresh();
    expect($friend->isPro())->toBeTrue()
        ->and($friend->pro_gifted_until->isAfter(now()->addMonths(11)))->toBeTrue()
        ->and($friend->notifications()->count())->toBe(1);

    // A subscription renewal is not a one-time purchase.
    paddlePost($this, ['event_id' => 'evt_t4', 'event_type' => 'transaction.completed', 'data' => [
        'id' => 'txn_4', 'subscription_id' => 'sub_9', 'custom_data' => ['user_id' => (string) $buyer->id], 'items' => [['price' => ['id' => 'pri_acorn_l'], 'quantity' => 1]],
    ]])->assertOk();
    expect($buyer->fresh()->acorns)->toBe(4500);
});

test('the Pro page offers gifts and the shop offers acorn packs once their prices are set', function () {
    paddleOn();
    $me = User::factory()->create();
    $me->following()->attach(User::factory()->create()->id);
    $this->actingAs($me)->get(route('pro.show'))->assertOk()->assertSee('Gift Pro to a friend')->assertSee('data-paddle-checkout="pri_gift_y"', false);
    $this->get(route('shop.index'))->assertOk()->assertSee('data-paddle-checkout="pri_acorn_s"', false);

    config(['services.paddle.acorn_packs' => ['handful' => [null, 500, '$0.99']]]);
    $this->get(route('shop.index'))->assertOk()->assertDontSee('Need a few more acorns?');
});

test('sponsored books: labelled, counted, hidden from Pro members, managed by admins', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $book = Book::create(['ol_id' => 'OL-SP', 'title' => 'New Release']);

    $this->actingAs($admin)->post(route('admin.sponsored.store'), [
        'book_id' => $book->id, 'sponsor' => 'Kitab Evi', 'blurb' => 'A summer novel.', 'starts_on' => today()->toDateString(), 'ends_on' => today()->addWeek()->toDateString(), 'active' => '1',
    ])->assertSessionHasNoErrors();
    $pick = SponsoredBook::firstOrFail();

    $reader = User::factory()->create();
    $this->actingAs($reader)->get(route('feed.index'))->assertOk()->assertSee('Sponsored')->assertSee('New Release');
    expect($pick->fresh()->impressions)->toBe(1);

    $this->get(route('sponsored.go', $pick))->assertRedirect(route('books.show', $book));
    expect($pick->fresh()->clicks)->toBe(1);

    $reader->forceFill(['pro_until' => now()->addMonth()])->save();
    $this->actingAs($reader->fresh())->get(route('feed.index'))->assertOk()->assertDontSee('Kitab Evi');

    $pick->update(['ends_on' => today()->subDay(), 'starts_on' => today()->subWeek()]);
    $this->get(route('sponsored.go', $pick))->assertNotFound();

    $this->actingAs($reader)->get(route('admin.sponsored'))->assertForbidden();
    $this->get(route('advertise'))->assertOk()->assertSee('Advertise on Bookworm');
});
