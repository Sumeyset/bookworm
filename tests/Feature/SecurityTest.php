<?php

use App\Models\Book;
use App\Models\Review;
use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

test('pages send security headers', function () {
    $this->get('/')->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    expect($this->get('/')->headers->get('Content-Security-Policy'))->toContain("frame-ancestors 'self'")->toContain("object-src 'none'");
});

test('a reader can sign out every other device', function () {
    $user = User::factory()->create(['password' => Hash::make('password')]);
    $this->post('/login', ['email' => $user->email, 'password' => 'password']);

    $this->get(route('profile.edit'))->assertOk()->assertSee('Sign out other devices');
    $this->from(route('profile.edit'))->delete(route('other-devices.destroy'), ['current_password' => 'wrong'])
        ->assertSessionHasErrorsIn('otherDevices', 'current_password');

    $oldHash = $user->fresh()->password;
    $this->from(route('profile.edit'))->delete(route('other-devices.destroy'), ['current_password' => 'password'])
        ->assertRedirect(route('profile.edit'))->assertSessionHas('status', 'other-devices-logged-out');
    expect($user->fresh()->password)->not->toBe($oldHash); // re-hashed, so old sessions no longer match
    $this->get(route('profile.edit'))->assertOk(); // still signed in here
});

test('changing your password keeps you signed in on this device', function () {
    $user = User::factory()->create(['password' => Hash::make('password')]);
    $this->post('/login', ['email' => $user->email, 'password' => 'password']);
    $this->get(route('profile.edit'))->assertOk();
    $this->put(route('password.update'), ['current_password' => 'password', 'password' => 'new-password1', 'password_confirmation' => 'new-password1'])->assertSessionHasNoErrors();
    $this->get(route('profile.edit'))->assertOk();
});

test('readers can download their shelf as a CSV, safe for spreadsheets', function () {
    $user = User::factory()->create();
    $book = Book::create(['ol_id' => 'OL-EXP', 'title' => '=cmd|calc', 'author_name' => 'Ann Author']);
    $user->shelfItems()->create(['book_id' => $book->id, 'status' => 'read', 'read_at' => now(), 'note' => 'Loved it']);

    $response = $this->actingAs($user)->get(route('export'))->assertOk();
    $csv = $response->streamedContent();
    expect($csv)->toContain('Exclusive Shelf')->toContain("'=cmd|calc")->toContain('Ann Author')->toContain('Loved it')->toContain(',read,');
    $this->get(route('privacy'))->assertOk()->assertSee('never sell your data');
    $this->get(route('terms'))->assertOk()->assertSee('Be kind');
});

test('error pages are friendly and branded', function () {
    $this->get('/this-page-does-not-exist')->assertNotFound()->assertSee('wandered off the shelf');
});

test('pages carry link-preview tags', function () {
    $this->get('/')->assertSee('og:image', false)->assertSee('images/og-image.jpg', false);
});

test('with email confirmation on, new readers confirm before using Bookworm', function () {
    config(['auth.require_email_verification' => true]);
    Notification::fake();

    $this->post('/register', ['name' => 'New Reader', 'username' => 'newreader', 'email' => 'new@example.test', 'password' => 'reading123', 'password_confirmation' => 'reading123']);
    $user = User::where('username', 'newreader')->firstOrFail();
    Notification::assertSentTo($user, VerifyEmail::class);

    $this->get('/feed')->assertRedirect(route('verification.notice'));
    $this->get(route('verification.notice'))->assertOk()->assertSee('Check your email');

    $user->markEmailAsVerified();
    $this->actingAs($user->fresh())->get('/feed')->assertOk();
});

test('with email confirmation off (the default), nobody is blocked and no email is sent', function () {
    Notification::fake();
    $this->post('/register', ['name' => 'Free Reader', 'username' => 'freereader', 'email' => 'free@example.test', 'password' => 'reading123', 'password_confirmation' => 'reading123']);
    $user = User::where('username', 'freereader')->firstOrFail();
    Notification::assertNothingSentTo($user);
    $this->get('/feed')->assertOk();
});

test('readers can download everything they added as one ZIP', function () {
    Storage::fake('public');
    $user = User::factory()->create(['bio' => 'I read at night']);
    $book = Book::create(['ol_id' => 'OL-ZIP', 'title' => 'Zipped Tales']);
    $user->shelfItems()->create(['book_id' => $book->id, 'status' => 'read', 'read_at' => now()]);
    Review::withoutEvents(fn () => Review::create(['user_id' => $user->id, 'book_id' => $book->id, 'rating' => 4, 'body' => 'Lovely.']));
    $user->posts()->create(['type' => 'post', 'body' => 'My first post']);

    $response = $this->actingAs($user)->get(route('export.everything'))->assertOk();
    $zip = new ZipArchive;
    $zip->open($response->getFile()->getPathname());
    expect($zip->getFromName('shelf.csv'))->toContain('Zipped Tales')
        ->and(json_decode($zip->getFromName('account.json'), true)['bio'])->toBe('I read at night')
        ->and($zip->getFromName('reviews.json'))->toContain('Lovely.')
        ->and($zip->getFromName('posts.json'))->toContain('My first post')
        ->and($zip->locateName('README.txt'))->not->toBeFalse();
    $zip->close();
});

test('the dev server is allowed when vite runs on an IPv6 address (Windows)', function () {
    file_put_contents(public_path('hot'), 'http://[::1]:5173');
    try {
        $csp = $this->get('/')->headers->get('Content-Security-Policy');
        expect($csp)->toContain("style-src 'self' 'unsafe-inline' https://*.paddle.com http://localhost:*")
            ->and($csp)->not->toContain('[::1]');
    } finally {
        @unlink(public_path('hot'));
    }
});

test('behind Cloudflare the real visitor address is used, and others cannot fake it', function () {
    config(['trustedproxy' => require (function () {
        putenv('TRUSTED_PROXIES=cloudflare');
        $_ENV['TRUSTED_PROXIES'] = $_SERVER['TRUSTED_PROXIES'] = 'cloudflare';

        return config_path('trustedproxy.php');
    })()]);
    Route::get('/_ip', fn (Request $request) => $request->ip());

    // Through Cloudflare: the visitor's address.
    $this->call('GET', '/_ip', [], [], [], ['REMOTE_ADDR' => '172.64.1.1', 'HTTP_X_FORWARDED_FOR' => '203.0.113.7'])->assertSee('203.0.113.7');
    // Straight to the server with a made-up header: the real connection address.
    $this->call('GET', '/_ip', [], [], [], ['REMOTE_ADDR' => '198.51.100.9', 'HTTP_X_FORWARDED_FOR' => '203.0.113.7'])->assertSee('198.51.100.9');

    putenv('TRUSTED_PROXIES');
    unset($_ENV['TRUSTED_PROXIES'], $_SERVER['TRUSTED_PROXIES']);
});

test('inline scripts need this response’s nonce, and inline event handlers are not used', function () {
    $response = $this->get('/');
    $csp = $response->headers->get('Content-Security-Policy');

    preg_match("/script-src [^;]*'nonce-([A-Za-z0-9+\/=]+)'/", $csp, $match);
    expect($match)->not->toBeEmpty()
        ->and($csp)->not->toMatch("/script-src [^;]*'unsafe-inline'/")
        ->and($csp)->toContain("script-src-attr 'none'")
        ->and($response->getContent())->toContain('<script nonce="' . $match[1] . '">');

    // The policy blocks onclick="…" and friends, so the views must not rely on them.
    $handlers = collect(File::allFiles(resource_path('views')))
        ->filter(fn ($file) => preg_match('/\son(click|change|submit|load|input|error|key\w+|mouse\w+|focus|blur)\s*=/i', $file->getContents()))
        ->map(fn ($file) => $file->getRelativePathname())
        ->values()->all();
    expect($handlers)->toBe([]);
});
