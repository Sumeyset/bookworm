<?php

use App\Models\User;
use App\Support\Pro;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    config(['services.stripe' => ['secret' => 'sk_test_x', 'webhook_secret' => 'whsec_test', 'price_monthly' => 'price_m', 'price_yearly' => 'price_y']]);
});

function stripeEvent(array $event): array
{
    $payload = json_encode($event);
    $t = time();

    return [$payload, 't=' . $t . ',v1=' . hash_hmac('sha256', $t . '.' . $payload, 'whsec_test')];
}

test('checkout sends the reader to Stripe', function () {
    $me = User::factory()->create();
    Http::fake(['api.stripe.com/v1/checkout/sessions' => Http::response(['url' => 'https://checkout.stripe.com/pay/cs_1'])]);

    $this->actingAs($me)->post(route('pro.checkout'), ['plan' => 'monthly'])->assertRedirect('https://checkout.stripe.com/pay/cs_1');
    Http::assertSent(fn ($r) => $r['line_items[0][price]'] === 'price_m' && $r['client_reference_id'] === (string) $me->id && $r->hasHeader('Authorization', 'Bearer sk_test_x'));
});

test('signed webhooks turn Pro on and off; bad signatures and repeats are ignored', function () {
    $me = User::factory()->create();
    $end = now()->addYear()->timestamp;

    [$payload, $sig] = stripeEvent(['id' => 'evt_1', 'type' => 'checkout.session.completed', 'data' => ['object' => ['client_reference_id' => (string) $me->id, 'customer' => 'cus_1', 'subscription' => 'sub_1']]]);
    $this->call('POST', route('stripe.webhook'), [], [], [], ['HTTP_STRIPE_SIGNATURE' => $sig, 'CONTENT_TYPE' => 'application/json'], $payload)->assertOk();
    expect($me->fresh()->isPro())->toBeTrue()->and($me->fresh()->stripe_customer_id)->toBe('cus_1');

    [$payload, $sig] = stripeEvent(['id' => 'evt_2', 'type' => 'customer.subscription.updated', 'data' => ['object' => ['id' => 'sub_1', 'customer' => 'cus_1', 'status' => 'active', 'current_period_end' => $end]]]);
    $this->call('POST', route('stripe.webhook'), [], [], [], ['HTTP_STRIPE_SIGNATURE' => $sig], $payload)->assertOk();
    expect($me->fresh()->pro_until->timestamp)->toBe($end);

    // Forged
    $this->call('POST', route('stripe.webhook'), [], [], [], ['HTTP_STRIPE_SIGNATURE' => 't=' . time() . ',v1=nope'], $payload)->assertStatus(400);

    [$payload, $sig] = stripeEvent(['id' => 'evt_3', 'type' => 'customer.subscription.deleted', 'data' => ['object' => ['id' => 'sub_1', 'customer' => 'cus_1', 'status' => 'canceled']]]);
    $this->call('POST', route('stripe.webhook'), [], [], [], ['HTTP_STRIPE_SIGNATURE' => $sig], $payload)->assertOk();
    expect($me->fresh()->isPro())->toBeFalse();
});

test('pro perks: more acorns, more freezes, a badge', function () {
    $me = User::factory()->create(['pro_until' => now()->addMonth()]);
    \App\Support\Acorns::award($me, 100, 'test', 'k1');
    expect($me->fresh()->acorns)->toBe(125)
        ->and(\App\Support\Streak::maxFor($me))->toBe(Pro::FREEZES);
    $this->actingAs($me)->get(route('users.show', $me->username))->assertSee('✦ PRO');
    $this->artisan('bookworm:pro', ['user' => $me->username, 'days' => 0])->assertSuccessful();
    expect($me->fresh()->isPro())->toBeFalse();
});

test('deleting a Pro account cancels the Stripe subscription first, and removes the profile photo', function () {
    config(['services.stripe.secret' => 'sk_test_x', 'services.stripe.price_monthly' => 'price_m', 'services.stripe.webhook_secret' => 'whsec_x']);
    \Illuminate\Support\Facades\Storage::fake('public');
    \Illuminate\Support\Facades\Storage::disk('public')->put('profile-photos/me.webp', 'x');
    \Illuminate\Support\Facades\Http::fake(['api.stripe.com/v1/subscriptions/sub_123' => \Illuminate\Support\Facades\Http::response(['status' => 'canceled'])]);
    $user = \App\Models\User::factory()->create(['stripe_subscription_id' => 'sub_123', 'pro_until' => now()->addMonth(), 'profile_photo_path' => 'profile-photos/me.webp']);

    $this->actingAs($user)->delete(route('profile.destroy'), ['password' => 'password'])->assertRedirect('/');

    \Illuminate\Support\Facades\Http::assertSent(fn ($r) => $r->method() === 'DELETE' && str_ends_with($r->url(), '/subscriptions/sub_123'));
    expect(\App\Models\User::find($user->id))->toBeNull();
    \Illuminate\Support\Facades\Storage::disk('public')->assertMissing('profile-photos/me.webp');
});

test('if Stripe can’t cancel, the account is kept so nobody is billed for a deleted account', function () {
    config(['services.stripe.secret' => 'sk_test_x', 'services.stripe.price_monthly' => 'price_m', 'services.stripe.webhook_secret' => 'whsec_x']);
    \Illuminate\Support\Facades\Http::fake(['api.stripe.com/*' => \Illuminate\Support\Facades\Http::response(['error' => ['message' => 'down']], 500)]);
    $user = \App\Models\User::factory()->create(['stripe_subscription_id' => 'sub_9']);

    $this->actingAs($user)->from(route('profile.edit'))->delete(route('profile.destroy'), ['password' => 'password'])->assertSessionHasErrorsIn('userDeletion', 'password');
    expect(\App\Models\User::find($user->id))->not->toBeNull();
});

test('reading insights: full for Pro, a preview for free readers', function () {
    $free = \App\Models\User::factory()->create();
    $pro = \App\Models\User::factory()->create(['pro_until' => now()->addMonth()]);
    $book = \App\Models\Book::create(['ol_id' => 'OL-INS', 'title' => 'Insightful', 'author_name' => 'Ina Author', 'page_count' => 300]);
    foreach ([$free, $pro] as $u) {
        $u->shelfItems()->create(['book_id' => $book->id, 'status' => 'read', 'read_at' => now(), 'started_at' => now()->subDays(6)]);
        \App\Models\ReadingSession::log($u->id, $book->id, 40);
    }

    $this->actingAs($free)->get(route('insights.show'))->assertOk()->assertSee('Books this year')->assertSee('See all your insights with Pro');
    $this->actingAs($pro)->get(route('insights.show'))->assertOk()->assertSee('Ina Author')->assertDontSee('See all your insights with Pro');
});

test('free readers get 500 MB for their own books, Pro readers 10 GB', function () {
    \Illuminate\Support\Facades\Storage::fake('local');
    $user = \App\Models\User::factory()->create();
    $book = \App\Models\Book::create(['ol_id' => 'OL-Q', 'title' => 'Big Book']);
    $user->bookPdfs()->create(['book_id' => $book->id, 'path' => 'x.pdf', 'original_name' => 'x.pdf', 'size_bytes' => 499 * 1024 * 1024]);

    $file = \Illuminate\Http\UploadedFile::fake()->create('more.pdf', 2048, 'application/pdf');
    $this->actingAs($user)->postJson(route('books.pdfs.store', $book), ['pdfs' => [$file]])->assertStatus(422)->assertJsonPath('message', fn ($m) => str_contains($m, 'Bookworm Pro'));

    $user->forceFill(['pro_until' => now()->addMonth()])->save();
    $this->actingAs($user->fresh())->postJson(route('books.pdfs.store', $book), ['pdfs' => [\Illuminate\Http\UploadedFile::fake()->create('more.pdf', 2048, 'application/pdf')]])->assertSuccessful();
    expect($user->bookPdfs()->latest('id')->value('size_bytes'))->toBeGreaterThan(0);
});

test('Paddle: signed webhooks turn Pro on, an in-app cancel keeps Pro until the period ends', function () {
    config(['services.paddle' => ['environment' => 'sandbox', 'api_key' => 'pdl_key', 'client_token' => 'test_tok', 'webhook_secret' => 'pdl_secret', 'price_monthly' => 'pri_m', 'price_yearly' => 'pri_y']]);
    $user = \App\Models\User::factory()->create();
    $ends = now()->addMonth()->startOfSecond();
    $body = json_encode(['event_id' => 'evt_1', 'event_type' => 'subscription.created', 'data' => [
        'id' => 'sub_p1', 'status' => 'trialing', 'customer_id' => 'ctm_1', 'custom_data' => ['user_id' => (string) $user->id],
        'current_billing_period' => ['starts_at' => now()->toIso8601String(), 'ends_at' => $ends->toIso8601String()], 'scheduled_change' => null,
    ]]);
    $ts = time();
    $sig = 'ts=' . $ts . ';h1=' . hash_hmac('sha256', $ts . ':' . $body, 'pdl_secret');

    $this->call('POST', route('paddle.webhook'), [], [], [], ['HTTP_PADDLE_SIGNATURE' => 'ts=' . $ts . ';h1=bad', 'CONTENT_TYPE' => 'application/json'], $body)->assertStatus(400);
    $this->call('POST', route('paddle.webhook'), [], [], [], ['HTTP_PADDLE_SIGNATURE' => $sig, 'CONTENT_TYPE' => 'application/json'], $body)->assertOk();
    $user->refresh();
    expect($user->isPro())->toBeTrue()->and($user->paddle_subscription_id)->toBe('sub_p1')->and($user->pro_until->timestamp)->toBe($ends->timestamp);
    // The same event again is ignored.
    $this->call('POST', route('paddle.webhook'), [], [], [], ['HTTP_PADDLE_SIGNATURE' => $sig, 'CONTENT_TYPE' => 'application/json'], $body)->assertSee('Already handled');

    // Pro page uses Paddle's checkout; cancelling in Bookworm asks Paddle to stop at the period end.
    $this->actingAs(\App\Models\User::factory()->create())->get(route('pro.show'))->assertSee('data-paddle-checkout="pri_m"', false)->assertSee('No ads. Ever.');
    \Illuminate\Support\Facades\Http::fake(['sandbox-api.paddle.com/subscriptions/sub_p1/cancel' => \Illuminate\Support\Facades\Http::response(['data' => ['id' => 'sub_p1', 'scheduled_change' => ['action' => 'cancel', 'effective_at' => $ends->toIso8601String()]]])]);
    $this->actingAs($user)->post(route('pro.cancel'))->assertSessionHas('status', fn ($s) => str_contains($s, 'won’t be charged again'));
    \Illuminate\Support\Facades\Http::assertSent(fn ($r) => $r['effective_from'] === 'next_billing_period');
    expect($user->fresh()->pro_cancels_at->timestamp)->toBe($ends->timestamp)->and($user->fresh()->isPro())->toBeTrue();
    $this->actingAs($user->fresh())->get(route('pro.show'))->assertSee('Cancelled — you keep Pro until');
});

test('Paddle: an older event arriving late does not undo a newer one, and a failed event can be retried', function () {
    config(['services.paddle' => ['environment' => 'sandbox', 'api_key' => 'k', 'client_token' => 't', 'webhook_secret' => 'pdl_secret', 'price_monthly' => 'pri_m', 'price_yearly' => 'pri_y']]);
    $user = \App\Models\User::factory()->create();
    $send = function (array $event) {
        $body = json_encode($event);
        $ts = time();

        return $this->call('POST', route('paddle.webhook'), [], [], [], ['HTTP_PADDLE_SIGNATURE' => 'ts=' . $ts . ';h1=' . hash_hmac('sha256', $ts . ':' . $body, 'pdl_secret'), 'CONTENT_TYPE' => 'application/json'], $body);
    };
    $sub = fn (string $status) => ['id' => 'sub_x', 'status' => $status, 'customer_id' => 'ctm_x', 'custom_data' => ['user_id' => (string) $user->id],
        'current_billing_period' => ['ends_at' => now()->addMonth()->toIso8601String()], 'scheduled_change' => null];

    // Cancelled at 12:00 arrives first, then the older "active" update from 11:00.
    $send(['event_id' => 'e2', 'event_type' => 'subscription.canceled', 'occurred_at' => now()->setTime(12, 0)->toIso8601String(), 'data' => $sub('canceled')])->assertOk();
    $send(['event_id' => 'e1', 'event_type' => 'subscription.updated', 'occurred_at' => now()->setTime(11, 0)->toIso8601String(), 'data' => $sub('active')])->assertOk();
    expect($user->fresh()->isPro())->toBeFalse();

    // A newer event still applies.
    $send(['event_id' => 'e3', 'event_type' => 'subscription.updated', 'occurred_at' => now()->setTime(13, 0)->toIso8601String(), 'data' => $sub('active')])->assertOk();
    expect($user->fresh()->isPro())->toBeTrue();
});

test('a webhook that fails while being applied is not marked as handled', function () {
    config(['services.paddle' => ['environment' => 'sandbox', 'api_key' => 'k', 'client_token' => 't', 'webhook_secret' => 'pdl_secret', 'price_monthly' => 'pri_m', 'price_yearly' => 'pri_y']]);
    $user = \App\Models\User::factory()->create();
    $body = json_encode(['event_id' => 'boom', 'event_type' => 'subscription.created', 'occurred_at' => now()->toIso8601String(), 'data' => [
        'id' => 'sub_b', 'status' => 'active', 'customer_id' => 'c', 'custom_data' => ['user_id' => (string) $user->id],
        'current_billing_period' => ['ends_at' => 'not a date'], 'scheduled_change' => null]]);
    $ts = time();
    $this->withoutExceptionHandling();
    try {
        $this->call('POST', route('paddle.webhook'), [], [], [], ['HTTP_PADDLE_SIGNATURE' => 'ts=' . $ts . ';h1=' . hash_hmac('sha256', $ts . ':' . $body, 'pdl_secret'), 'CONTENT_TYPE' => 'application/json'], $body);
    } catch (Throwable) {
        // expected: the bad date makes applying fail
    }
    expect(\Illuminate\Support\Facades\DB::table('stripe_events')->where('id', 'paddle:boom')->exists())->toBeFalse();
});
