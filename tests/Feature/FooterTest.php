<?php

use App\Models\User;
use Illuminate\Support\Facades\Http;

test('the footer speaks the reader’s language and its quote changes', function () {
    $quotes = collect(range(1, 12))->map(fn () => $this->withSession(['locale' => 'az'])->get('/')
        ->assertOk()
        ->assertSeeText('Rəfini qur') // Build your shelf
        ->assertDontSeeText('Build your shelf')
        ->getContent())
        ->map(fn ($html) => preg_match('/<blockquote class="[^"]*font-serif[^>]*>(.*?)<\/blockquote>/s', $html, $m) ? $m[1] : null);

    expect($quotes->filter()->count())->toBe(12)
        ->and($quotes->unique()->count())->toBeGreaterThan(1);
});

test('the daily quote is in the reader’s language', function () {
    Http::fake();
    $me = User::factory()->create(['locale' => 'ru']);

    $this->actingAs($me)->get('/')->assertOk()->assertDontSeeText('ZenQuotes');
    Http::assertNothingSent(); // the English-only quote service isn't asked
});
