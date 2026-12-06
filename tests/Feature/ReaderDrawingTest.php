<?php

use App\Models\Book;
use App\Models\BookPdf;
use App\Models\ReaderDrawing;
use App\Models\User;

function drawingSetup(): array
{
    $user = User::factory()->create();
    $book = Book::create(['ol_id' => 'OL-INK-1', 'title' => 'Inked Book']);
    $pdf = BookPdf::create(['user_id' => $user->id, 'book_id' => $book->id, 'path' => 'book-pdfs/x/book.pdf', 'original_name' => 'book.pdf', 'size_bytes' => 10]);

    return [$user, $book, $pdf];
}

function stroke(array $overrides = []): array
{
    return array_merge([
        'tool' => 'pen',
        'color' => '#B91C1C',
        'width' => 0.12,
        'points' => [[0.1, 0.2, 0.5], [0.15, 0.22, 0.6], [0.3, 0.25, 0.5]],
    ], $overrides);
}

test('a reader can draw on their book, see it again and erase it', function () {
    [$user, $book, $pdf] = drawingSetup();

    $id = $this->actingAs($user)
        ->postJson(route('books.pdfs.drawings.store', [$book, $pdf]), ['page_key' => 'book:120', 'stroke' => stroke()])
        ->assertCreated()
        ->assertJsonPath('stroke.color', '#b91c1c')
        ->json('id');

    $this->postJson(route('books.pdfs.drawings.store', [$book, $pdf]), ['page_key' => 'pdf:3', 'stroke' => stroke(['tool' => 'marker', 'color' => '#facc15'])])
        ->assertCreated();

    $this->getJson(route('books.pdfs.drawings.index', [$book, $pdf]))
        ->assertOk()
        ->assertJsonCount(2)
        ->assertJsonPath('0.page_key', 'book:120');

    $this->deleteJson(route('books.pdfs.drawings.destroy', [$book, $pdf, $id]))->assertOk();
    expect(ReaderDrawing::count())->toBe(1);

    $this->postJson(route('books.pdfs.drawings.clear', [$book, $pdf]), ['ids' => ReaderDrawing::pluck('id')->all()])
        ->assertOk()
        ->assertJsonPath('deleted', 1);
    expect(ReaderDrawing::count())->toBe(0);
});

test('drawings are private to the reader who made them', function () {
    [$user, $book, $pdf] = drawingSetup();
    $drawing = ReaderDrawing::create(['user_id' => $user->id, 'book_pdf_id' => $pdf->id, 'page_key' => 'pdf:1', 'stroke' => stroke()]);
    $stranger = User::factory()->create();

    $this->actingAs($stranger)->getJson(route('books.pdfs.drawings.index', [$book, $pdf]))->assertNotFound();
    $this->postJson(route('books.pdfs.drawings.store', [$book, $pdf]), ['page_key' => 'pdf:1', 'stroke' => stroke()])->assertNotFound();
    $this->deleteJson(route('books.pdfs.drawings.destroy', [$book, $pdf, $drawing]))->assertNotFound();
    $this->postJson(route('books.pdfs.drawings.clear', [$book, $pdf]), ['ids' => [$drawing->id]])->assertNotFound();

    expect(ReaderDrawing::count())->toBe(1);
});

test('strokes are validated', function () {
    [$user, $book, $pdf] = drawingSetup();
    $url = route('books.pdfs.drawings.store', [$book, $pdf]);
    $this->actingAs($user);

    $this->postJson($url, ['page_key' => 'javascript:alert(1)', 'stroke' => stroke()])->assertUnprocessable();
    $this->postJson($url, ['page_key' => 'pdf:1', 'stroke' => stroke(['tool' => 'spray'])])->assertUnprocessable();
    $this->postJson($url, ['page_key' => 'pdf:1', 'stroke' => stroke(['color' => 'red; background:url(x)'])])->assertUnprocessable();
    $this->postJson($url, ['page_key' => 'pdf:1', 'stroke' => stroke(['points' => [[1, 2]]])])->assertUnprocessable();
    $this->postJson($url, ['page_key' => 'pdf:1', 'stroke' => stroke(['points' => []])])->assertUnprocessable();

    expect(ReaderDrawing::count())->toBe(0);
});

test('the readers include the drawing tools', function () {
    [$user, $book, $pdf] = drawingSetup();
    Illuminate\Support\Facades\Storage::fake('local');
    Illuminate\Support\Facades\Storage::disk('local')->put($pdf->path, '%PDF-1.4');

    $this->actingAs($user)->get(route('books.pdfs.reader', [$book, $pdf]))
        ->assertOk()
        ->assertSee('data-ink-toolbar', false)
        ->assertSee('data-drawings-url', false)
        ->assertSee('data-setting="turn"', false);
});
