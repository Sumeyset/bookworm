<?php

use App\Models\Book;
use App\Models\BookPdf;
use App\Models\BookPdfHighlight;
use App\Models\ReadingSession;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

test('a user can upload and download multiple private PDFs for a book', function () {
    Storage::fake('local');
    $user = User::factory()->create();
    $book = Book::create([
        'ol_id' => 'OL-PDF-1',
        'title' => 'A Test Book',
    ]);

    $this->actingAs($user)
        ->post(route('books.pdfs.store', $book), [
            'pdfs' => [
                UploadedFile::fake()->createWithContent('notes.pdf', "%PDF-1.4\nPrivate notes\n%%EOF"),
                UploadedFile::fake()->createWithContent('reading-list.pdf', "%PDF-1.4\nReading list\n%%EOF"),
            ],
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('books.show', $book));

    $pdfs = BookPdf::where('user_id', $user->id)->where('book_id', $book->id)->get();

    expect($pdfs)->toHaveCount(2);

    foreach ($pdfs as $pdf) {
        Storage::disk('local')->assertExists($pdf->path);
        expect($pdf->path)->toStartWith('book-pdfs/' . $user->id . '/' . $book->id . '/');
    }

    $this->get(route('books.pdfs.download', [$book, $pdfs->first()]))
        ->assertOk()
        ->assertHeader('Content-Type', 'application/pdf')
        ->assertDownload($pdfs->first()->original_name);

    $this->get(route('books.show', $book))
        ->assertOk()
        ->assertSee('Your book files')
        ->assertSee('notes.pdf')
        ->assertSee('reading-list.pdf');

    $firstPdf = $pdfs->first();
    $this->delete(route('books.pdfs.destroy', [$book, $firstPdf]))
        ->assertRedirect(route('books.show', $book));

    Storage::disk('local')->assertMissing($firstPdf->path);
    expect($firstPdf->fresh())->toBeNull();
});

test('a user cannot access or delete another users book PDFs', function () {
    Storage::fake('local');
    $owner = User::factory()->create();
    $otherUser = User::factory()->create();
    $book = Book::create([
        'ol_id' => 'OL-PDF-2',
        'title' => 'A Private Book',
    ]);
    $path = 'book-pdfs/' . $owner->id . '/' . $book->id . '/private-notes.pdf';
    Storage::disk('local')->put($path, "%PDF-1.4\nPrivate notes\n%%EOF");
    $pdf = BookPdf::create([
        'user_id' => $owner->id,
        'book_id' => $book->id,
        'path' => $path,
        'original_name' => 'private-notes.pdf',
    ]);

    $this->actingAs($otherUser)
        ->get(route('books.pdfs.download', [$book, $pdf]))
        ->assertNotFound();

    $this->get(route('books.show', $book))
        ->assertOk()
        ->assertDontSee('private-notes.pdf');

    $this->delete(route('books.pdfs.destroy', [$book, $pdf]))
        ->assertNotFound();

    Storage::disk('local')->assertExists($path);
    expect($pdf->fresh())->not->toBeNull();
});

test('book PDF uploads require valid PDF files', function () {
    Storage::fake('local');
    $user = User::factory()->create();
    $book = Book::create([
        'ol_id' => 'OL-PDF-3',
        'title' => 'Another Test Book',
    ]);

    $this->actingAs($user)
        ->from(route('books.show', $book))
        ->post(route('books.pdfs.store', $book), [
            'pdfs' => [UploadedFile::fake()->create('not-a-pdf.txt', 10, 'text/plain')],
        ])
        ->assertSessionHasErrors('pdfs.0');

    expect(BookPdf::count())->toBe(0);
});

test('deleting an account removes its private book PDFs', function () {
    Storage::fake('local');
    $user = User::factory()->create();
    $book = Book::create([
        'ol_id' => 'OL-PDF-4',
        'title' => 'A Book to Remove',
    ]);
    $path = 'book-pdfs/' . $user->id . '/' . $book->id . '/notes.pdf';
    Storage::disk('local')->put($path, "%PDF-1.4\nPrivate notes\n%%EOF");
    BookPdf::create([
        'user_id' => $user->id,
        'book_id' => $book->id,
        'path' => $path,
        'original_name' => 'notes.pdf',
    ]);

    $this->actingAs($user)
        ->delete('/profile', ['password' => 'password'])
        ->assertRedirect('/');

    Storage::disk('local')->assertMissing($path);
    expect(BookPdf::count())->toBe(0);
});

test('a user can read a private PDF and save and remove text highlights', function () {
    Storage::fake('local');
    $user = User::factory()->create();
    $book = Book::create([
        'ol_id' => 'OL-PDF-5',
        'title' => 'A Book to Read',
    ]);
    $path = 'book-pdfs/' . $user->id . '/' . $book->id . '/reading.pdf';
    Storage::disk('local')->put($path, "%PDF-1.4\nPrivate reading copy\n%%EOF");
    $pdf = BookPdf::create([
        'user_id' => $user->id,
        'book_id' => $book->id,
        'path' => $path,
        'original_name' => 'reading.pdf',
    ]);

    $this->actingAs($user)
        ->get(route('books.pdfs.reader', [$book, $pdf]))
        ->assertOk()
        ->assertSee('Reading settings')
        ->assertSee('Saved highlights');

    $fileResponse = $this->get(route('books.pdfs.file', [$book, $pdf]));
    $fileResponse->assertOk()
        ->assertHeader('Content-Type', 'application/pdf')
        ->assertHeader('Content-Disposition', 'inline; filename="book.pdf"');

    $highlightResponse = $this->postJson(route('books.pdfs.highlights.store', [$book, $pdf]), [
        'page_number' => 1,
        'text' => 'A selected sentence',
        'rectangles' => [
            ['x' => 0.1, 'y' => 0.2, 'width' => 0.5, 'height' => 0.03],
        ],
    ])->assertCreated()
        ->assertJsonPath('text', 'A selected sentence');

    $highlightId = $highlightResponse->json('id');

    $this->getJson(route('books.pdfs.highlights.index', [$book, $pdf]))
        ->assertOk()
        ->assertJsonCount(1)
        ->assertJsonPath('0.text', 'A selected sentence')
        ->assertJsonPath('0.quoted', false);

    $this->postJson(route('quotes.store', [$pdf, $highlightId]))->assertCreated();

    $this->getJson(route('books.pdfs.highlights.index', [$book, $pdf]))
        ->assertJsonPath('0.quoted', true);

    $this->deleteJson(route('books.pdfs.highlights.destroy', [$book, $pdf, $highlightId]))
        ->assertOk()
        ->assertJsonPath('deleted', true);

    expect(BookPdfHighlight::count())->toBe(0);
});

test('book PDF highlights and reader are private to the PDF owner', function () {
    Storage::fake('local');
    $owner = User::factory()->create();
    $otherUser = User::factory()->create();
    $book = Book::create([
        'ol_id' => 'OL-PDF-6',
        'title' => 'Another Private Book',
    ]);
    $path = 'book-pdfs/' . $owner->id . '/' . $book->id . '/private-reading.pdf';
    Storage::disk('local')->put($path, "%PDF-1.4\nPrivate copy\n%%EOF");
    $pdf = BookPdf::create([
        'user_id' => $owner->id,
        'book_id' => $book->id,
        'path' => $path,
        'original_name' => 'private-reading.pdf',
    ]);

    $this->actingAs($owner)->postJson(route('books.pdfs.highlights.store', [$book, $pdf]), [
        'page_number' => 1,
        'text' => 'Owner-only highlight',
        'rectangles' => [
            ['x' => 0.1, 'y' => 0.2, 'width' => 0.5, 'height' => 0.03],
        ],
    ])->assertCreated();

    $this->actingAs($otherUser)
        ->get(route('books.pdfs.reader', [$book, $pdf]))
        ->assertNotFound();

    $this->get(route('books.pdfs.file', [$book, $pdf]))
        ->assertNotFound();

    $this->getJson(route('books.pdfs.highlights.index', [$book, $pdf]))
        ->assertNotFound();
});

test('the PDF card can upload with progress (JSON) and lands back on the book', function () {
    Storage::fake('local');
    $user = User::factory()->create();
    $book = Book::create(['ol_id' => 'OL-PDF-JSON', 'title' => 'Uploaded Book']);

    $this->actingAs($user)
        ->post(route('books.pdfs.store', $book), ['pdfs' => [UploadedFile::fake()->createWithContent('my-copy.pdf', "%PDF-1.4\nHello\n%%EOF")]], ['Accept' => 'application/json'])
        ->assertCreated()
        ->assertJsonPath('uploaded', 1)
        ->assertJsonPath('redirect', route('books.show', $book) . '#private-pdfs');

    $this->get(route('books.show', $book))
        ->assertOk()
        ->assertSee('my-copy.pdf')
        ->assertSee('Your book file was uploaded privately.');

    $this->post(route('books.pdfs.store', $book), ['pdfs' => [UploadedFile::fake()->create('photo.jpg', 10, 'image/jpeg')]], ['Accept' => 'application/json'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('pdfs.0');
});

test('the reader knows how long you were away, for the "Where was I?" recap', function () {
    $user = User::factory()->create();
    $book = Book::create(['ol_id' => 'OL-AWAY', 'title' => 'Away Book']);
    $path = 'book-pdfs/' . $user->id . '/' . $book->id . '/away.pdf';
    Storage::disk('local')->put($path, "%PDF-1.4\n%%EOF");
    $pdf = BookPdf::create(['user_id' => $user->id, 'book_id' => $book->id, 'path' => $path, 'original_name' => 'away.pdf']);
    ReadingSession::create(['user_id' => $user->id, 'book_id' => $book->id, 'read_on' => today()->subDays(9), 'pages_read' => 20]);

    $this->actingAs($user)->get(route('books.pdfs.reader', [$book, $pdf]))
        ->assertOk()->assertSee('data-days-away="9"', false)->assertSee('data-welcome-back', false);
});

test('an EPUB can be uploaded and opens in the EPUB reader', function () {
    $user = User::factory()->create();
    $book = Book::create(['ol_id' => 'OL-EPUB', 'title' => 'Epub Book']);
    $file = UploadedFile::fake()->createWithContent('story.epub', "PK\x03\x04mimetypeapplication/epub+zip");

    $this->actingAs($user)->post(route('books.pdfs.store', $book), ['pdfs' => [$file]])->assertRedirect();
    $epub = BookPdf::firstOrFail();
    expect($epub->isEpub())->toBeTrue()->and($epub->mime())->toBe('application/epub+zip');

    $this->actingAs($user)->get(route('books.pdfs.reader', [$book, $epub]))->assertOk()->assertSee('data-epub-reader', false);
    $this->actingAs($user)->get(route('books.pdfs.file', [$book, $epub]))->assertOk()->assertHeader('Content-Type', 'application/epub+zip');

    // Other files are still refused.
    $this->actingAs($user)->post(route('books.pdfs.store', $book), ['pdfs' => [UploadedFile::fake()->create('notes.docx', 10)]])->assertSessionHasErrors();
});
