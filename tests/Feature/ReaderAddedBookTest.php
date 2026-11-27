<?php

use App\Models\Book;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

test('a reader can add a book that is not on Open Library, with a cover', function () {
    Storage::fake('local');
    $user = User::factory()->create();

    $this->actingAs($user)->get(route('books.create', ['title' => 'My Zine']))->assertOk()->assertSee('Add a book yourself');

    $response = $this->actingAs($user)->post(route('books.store'), [
        'title' => '  My Little Zine ',
        'author_name' => 'Pat Printer',
        'first_publish_year' => 2025,
        'page_count' => 48,
        'isbn' => '978-1-23456-789-7',
        'description' => 'Poems from the bus.',
        'status' => 'reading',
        'cover' => UploadedFile::fake()->image('cover.jpg', 400, 600),
    ]);

    $book = Book::where('title', 'My Little Zine')->firstOrFail();
    $response->assertRedirect(route('books.show', $book));
    expect($book->isReaderAdded())->toBeTrue()
        ->and($book->added_by)->toBe($user->id)
        ->and($book->isbn)->toBe('9781234567897')
        ->and($book->cover_url)->toStartWith('upload:');
    Storage::disk('local')->assertExists(\App\Support\CoverCache::relativePath($book));
    expect($user->shelfItems()->where('book_id', $book->id)->value('status'))->toBe('reading');

    $this->get(route('covers.show', $book))->assertOk();
    $this->get(route('books.show', $book))->assertOk()->assertSee('Added by you')->assertSee('Poems from the bus.')->assertSee('Edit details');
});

test('adding a book that already exists reuses it instead of making a twin', function () {
    $user = User::factory()->create();
    $existing = Book::create(['ol_id' => 'OL-DUP', 'title' => 'Twin Peaks Diary', 'author_name' => 'Laura P']);

    $this->actingAs($user)->post(route('books.store'), ['title' => 'twin peaks diary', 'author_name' => 'laura p', 'status' => 'want_to_read'])
        ->assertRedirect(route('books.show', $existing));
    expect(Book::where('title', 'like', 'twin peaks%')->count())->toBe(1)
        ->and($user->shelfItems()->where('book_id', $existing->id)->exists())->toBeTrue();
});

test('only the reader who added a book (or an admin) can edit it', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $admin = User::factory()->create(['is_admin' => true]);
    $this->actingAs($owner)->post(route('books.store'), ['title' => 'Tpyo Tales', 'status' => 'read']);
    $book = Book::where('title', 'Tpyo Tales')->firstOrFail();

    $this->actingAs($other)->get(route('books.edit', $book))->assertForbidden();
    $this->actingAs($other)->put(route('books.update', $book), ['title' => 'Vandal'])->assertForbidden();
    $this->actingAs($owner)->put(route('books.update', $book), ['title' => 'Typo Tales', 'author_name' => 'Fixed Author'])->assertRedirect(route('books.show', $book));
    expect($book->fresh()->title)->toBe('Typo Tales');
    $this->actingAs($admin)->get(route('books.edit', $book))->assertOk();

    // Books from Open Library can't be edited this way.
    $ol = Book::create(['ol_id' => 'OL-NOEDIT', 'title' => 'Open Book']);
    $this->actingAs($admin)->get(route('books.edit', $ol))->assertForbidden();
});

test('the search page offers to add a missing book', function () {
    \Illuminate\Support\Facades\Http::fake(['openlibrary.org/*' => \Illuminate\Support\Facades\Http::response(['docs' => []])]);
    $this->actingAs(User::factory()->create())->get(route('books.index', ['q' => 'Nowhere Book']))
        ->assertOk()->assertSee('No books found')->assertSee('yourself');
});
