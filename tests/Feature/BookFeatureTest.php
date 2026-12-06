<?php

use App\Models\Book;
use App\Models\Review;
use App\Models\User;
use Illuminate\Support\Facades\Http;

test('book search shows the restored card design and rating controls', function () {
    Http::fake([
        'https://openlibrary.org/search.json*' => Http::response([
            'docs' => [[
                'key' => '/works/OL82563W',
                'title' => 'A Test Book',
                'author_name' => ['A. Author'],
                'cover_i' => 123,
            ]],
        ]),
    ]);

    $response = $this->actingAs(User::factory()->create())->get('/books?q=test');

    $response->assertOk()
        ->assertSee('Bookworm')
        ->assertSee('Find your next favorite book,')
        ->assertSee('A Test Book')
        ->assertSee('A. Author')
        ->assertSee('aria-label="Rate 0.5 stars"', false)
        ->assertSee('Book details & reviews')
        ->assertDontSee('comments');
});

test('a user can save a half-star review and update it without creating duplicates', function () {
    $user = User::factory()->create();
    $book = Book::create([
        'ol_id' => 'OL82563W',
        'title' => 'A Test Book',
    ]);

    $this->actingAs($user)->post(route('reviews.store', $book), [
        'rating' => 4.5,
        'body' => 'A first impression.',
    ])->assertRedirect(route('books.show', $book));

    $this->post(route('reviews.store', $book), [
        'rating' => 3.5,
        'body' => 'A revised impression.',
    ])->assertRedirect(route('books.show', $book));

    expect(Review::where('book_id', $book->id)->where('user_id', $user->id)->count())->toBe(1)
        ->and((float) Review::where('book_id', $book->id)->where('user_id', $user->id)->value('rating'))->toBe(3.5)
        ->and(Review::where('book_id', $book->id)->where('user_id', $user->id)->value('body'))->toBe('A revised impression.');

    $this->get(route('books.show', $book))
        ->assertOk()
        ->assertSee('Your thoughts (optional)')
        ->assertSee('Reader reviews')
        ->assertSee(route('users.show', $user->username))
        ->assertSee('@' . $user->username)
        ->assertDontSee('comment');

    $this->post('/books/' . $book->id . '/comments', ['body' => 'No longer supported.'])
        ->assertNotFound();
});

test('my bookshelf combines the readers shelf, ratings, and reading journal', function () {
    $user = User::factory()->create();
    $book = Book::create([
        'ol_id' => 'OL82563W',
        'title' => 'A Test Book',
        'author_name' => 'A. Author',
        'cover_url' => 'https://covers.example.test/a-test-book.jpg',
    ]);

    Review::create([
        'user_id' => $user->id,
        'book_id' => $book->id,
        'rating' => 4.5,
        'body' => 'A lovely read.',
    ]);

    // Reviews written before shelves existed get a place on the shelf (once, by a migration).
    (require database_path('migrations/2026_12_20_000001_backfill_shelves_from_reviews.php'))->up();
    expect($user->shelfItems()->where('book_id', $book->id)->value('status'))->toBe('read');

    $response = $this->actingAs($user)->get(route('users.show', $user->username));

    $response->assertOk()
        ->assertSee('My bookshelf')
        ->assertSee('href="' . route('users.show', $user->username) . '"', false)
        ->assertSee('Bookshelf')
        ->assertSee('My bookshelf')
        ->assertSee('A Test Book')
        ->assertSee('A. Author')
        ->assertSee('Bookshelf · your reading life, all on one shelf')
        ->assertSee('role="region" aria-label="Tree-shaped bookshelf"', false)
        ->assertSee('data-book-tree', false)
        ->assertSee('aria-label="A Test Book by A. Author, Read"', false)
        ->assertSee('Your living library')
        ->assertSee('Cover of A Test Book')
        ->assertSee(route('covers.show', $book), false)
        ->assertSee('Shelf list')
        ->assertSee('Want to read')
        ->assertSee('Currently reading')
        ->assertSee('4.5 out of 5 stars')
        ->assertSee('A lovely read.');
});
