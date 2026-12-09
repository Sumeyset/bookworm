<?php

use App\Models\Book;
use App\Models\Bookshop;
use App\Models\BookshopClick;
use App\Models\Review;
use App\Models\User;
use App\Support\BookInsights;

test('reviews carry moods and pace, and the book page sums them up', function () {
    $me = User::factory()->create();
    $book = Book::create(['ol_id' => 'OL-MOOD', 'title' => 'Moody Book']);

    $this->actingAs($me)->post(route('reviews.store', $book), ['rating' => 4, 'moods' => ['cosy', 'mysterious'], 'pace' => 'slow'])->assertRedirect();
    expect(Review::first()->moods)->toBe(['cosy', 'mysterious'])->and(Review::first()->pace)->toBe('slow');

    $this->actingAs($me)->post(route('reviews.store', $book), ['rating' => 4, 'moods' => ['cosy', 'dark', 'sad', 'funny']])->assertSessionHasErrors('moods');

    $this->actingAs($me)->get(route('books.show', $book))->assertOk()->assertSee('Readers say it’s…')->assertSee('Cosy')->assertSee('How did it feel?');
});

test('readers who loved this also loved', function () {
    $book = Book::create(['ol_id' => 'OL-A', 'title' => 'Book A']);
    $b = Book::create(['ol_id' => 'OL-B', 'title' => 'Book B']);
    $c = Book::create(['ol_id' => 'OL-C', 'title' => 'Book C']);
    foreach (range(1, 3) as $i) {
        $u = User::factory()->create();
        Review::withoutEvents(fn () => Review::create(['user_id' => $u->id, 'book_id' => $book->id, 'rating' => 5]));
        Review::withoutEvents(fn () => Review::create(['user_id' => $u->id, 'book_id' => $b->id, 'rating' => 4.5]));
        if ($i === 1) {
            Review::withoutEvents(fn () => Review::create(['user_id' => $u->id, 'book_id' => $c->id, 'rating' => 4]));
        }
    }

    $also = BookInsights::alsoLoved($book);
    expect($also->pluck('title')->all())->toBe(['Book B', 'Book C'])->and($also->first()->fans)->toBe(3);
    $this->actingAs(User::factory()->create())->get(route('books.show', $book))->assertSee('Readers who loved this also loved')->assertSee('3 readers loved both');
});

test('series: readers mark the series, the page lists it, finishing suggests the next', function () {
    $me = User::factory()->create();
    $one = Book::create(['ol_id' => 'OL-S1', 'title' => 'The First']);
    $two = Book::create(['ol_id' => 'OL-S2', 'title' => 'The Second']);

    $stranger = User::factory()->create();
    $this->actingAs($stranger)->post(route('books.series', $one), ['series_name' => 'Vandalised'])->assertForbidden();
    $me->shelfItems()->create(['book_id' => $one->id, 'status' => 'want_to_read']);
    $this->actingAs($me)->post(route('books.series', $one), ['series_name' => 'The Saga', 'series_number' => 1]);
    $admin = User::factory()->create(['is_admin' => true]);
    $this->actingAs($admin)->post(route('books.series', $two), ['series_name' => 'the saga', 'series_number' => 2]);
    expect($two->fresh()->series_name)->toBe('The Saga');

    $this->actingAs($me)->get(route('books.show', $one))->assertSee('The Saga')->assertSee('The Second')->assertSee('You’ve read 0 of 2');

    $item = $me->shelfItems()->where('book_id', $one->id)->first();
    $item->update(['status' => 'reading']);
    $item->update(['status' => 'read', 'read_at' => now()]);
    expect($me->notifications()->where('data->kind', 'series')->first()->data['message'])->toContain('The Second');
});

test('a book page sends readers to bookshops for their country, counting clicks', function () {
    config(['bookworm.bookshop_links' => true]);
    $user = User::factory()->create(['timezone' => 'Asia/Baku']);
    $book = Book::create(['ol_id' => 'OL123W', 'title' => 'Linked Book', 'author_name' => 'Ann', 'isbn' => '9780000000001']);
    $local = Bookshop::create(['name' => 'Baku Books', 'emoji' => '🏪', 'kind' => 'buy', 'url' => 'https://bakubooks.example/search?q={query}', 'countries' => ['AZ'], 'is_partner' => true, 'active' => true]);
    $turkey = Bookshop::where('name', 'Kitapyurdu')->first();

    $page = $this->actingAs($user)->get(route('books.show', $book))->assertOk()->assertSee('Find a copy')->assertSee('Baku Books')->assertSee('Partner');
    expect($page->getContent())->not->toContain(route('bookshops.go', [$turkey, $book])); // a Turkish shop isn't shown in Azerbaijan

    $this->actingAs($user)->get(route('bookshops.go', [$local, $book]))->assertRedirect('https://bakubooks.example/search?q=9780000000001');
    expect(BookshopClick::where('bookshop_id', $local->id)->value('country'))->toBe('AZ');

    // Amazon with an affiliate code gets the tag; without one, no empty tag.
    $amazon = Bookshop::where('name', 'like', 'Amazon%')->first();
    expect($amazon->linkFor($book))->not->toContain('tag=');
    $amazon->update(['affiliate_code' => 'bookworm-20']);
    expect($amazon->linkFor($book))->toContain('tag=bookworm-20');
    $shop = Bookshop::where('name', 'like', 'Bookshop.org%')->first();
    expect($shop->linkFor($book))->toBe('https://bookshop.org/search?keywords=9780000000001');
});

test('only admins manage bookshops', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $this->actingAs(User::factory()->create())->get(route('admin.bookshops'))->assertForbidden();
    $this->actingAs($admin)->get(route('admin.bookshops'))->assertOk()->assertSee('Bookshops & partners');
    $this->actingAs($admin)->post(route('admin.bookshops.store'), ['name' => 'Ali & Nino', 'kind' => 'buy', 'url' => 'https://alinino.az/search?q={query}', 'countries' => 'az', 'is_partner' => '1', 'active' => '1'])->assertSessionHasNoErrors();
    expect(Bookshop::where('name', 'Ali & Nino')->first()->countries)->toBe(['AZ']);
    $this->actingAs($admin)->post(route('admin.bookshops.store'), ['name' => 'Bad', 'kind' => 'buy', 'url' => 'javascript:alert(1)'])->assertSessionHasErrors('url');
});

test('shop links stay hidden while they are switched off', function () {
    $user = User::factory()->create();
    $book = Book::create(['ol_id' => 'OL-NOSHOP-1', 'title' => 'No Shops Here']);
    $shop = Bookshop::where('name', 'like', 'Amazon%')->firstOrFail();

    $this->actingAs($user)->get(route('books.show', $book))->assertOk()->assertDontSee(route('bookshops.go', [$shop, $book]), false);
    $this->get(route('bookshops.go', [$shop, $book]))->assertNotFound();
});
