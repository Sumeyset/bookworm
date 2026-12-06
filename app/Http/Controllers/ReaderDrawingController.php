<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\BookPdf;
use App\Models\ReaderDrawing;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Drawing on the pages of your own books: pen, highlighter, eraser.
 * Strokes are private to the reader who drew them.
 */
class ReaderDrawingController extends Controller
{
    /** A generous cap so one book can't fill the database. */
    private const MAX_STROKES_PER_BOOK = 5000;

    public function index(Request $request, Book $book, BookPdf $bookPdf): JsonResponse
    {
        $this->authorizePdf($request, $book, $bookPdf);

        return response()->json(
            ReaderDrawing::where('user_id', $request->user()->id)
                ->where('book_pdf_id', $bookPdf->id)
                ->orderBy('id')
                ->get(['id', 'page_key', 'stroke']),
        );
    }

    public function store(Request $request, Book $book, BookPdf $bookPdf): JsonResponse
    {
        $this->authorizePdf($request, $book, $bookPdf);

        $validated = $request->validate([
            'page_key' => ['required', 'string', 'max:191', 'regex:/^(pdf|book|epub):\S+$/'],
            'stroke' => ['required', 'array'],
            'stroke.tool' => ['required', 'in:pen,marker'],
            'stroke.color' => ['required', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'stroke.width' => ['required', 'numeric', 'gt:0', 'max:100'],
            'stroke.points' => ['required', 'array', 'min:1', 'max:2000'],
            'stroke.points.*' => ['required', 'array', 'size:3'],
            'stroke.points.*.*' => ['required', 'numeric', 'between:-1000,1000'],
        ]);

        $count = ReaderDrawing::where('user_id', $request->user()->id)->where('book_pdf_id', $bookPdf->id)->count();
        abort_if($count >= self::MAX_STROKES_PER_BOOK, 422, __('This book is full of drawings. Erase some to draw more.'));

        $drawing = ReaderDrawing::create([
            'user_id' => $request->user()->id,
            'book_pdf_id' => $bookPdf->id,
            'page_key' => $validated['page_key'],
            'stroke' => [
                'tool' => $validated['stroke']['tool'],
                'color' => strtolower($validated['stroke']['color']),
                'width' => (float) $validated['stroke']['width'],
                'points' => array_map(
                    fn ($point) => array_map(fn ($value) => round((float) $value, 4), $point),
                    $validated['stroke']['points'],
                ),
            ],
        ]);

        return response()->json($drawing->only(['id', 'page_key', 'stroke']), 201);
    }

    public function destroy(Request $request, Book $book, BookPdf $bookPdf, ReaderDrawing $drawing): JsonResponse
    {
        $this->authorizePdf($request, $book, $bookPdf);
        abort_unless($drawing->book_pdf_id === $bookPdf->id && $drawing->user_id === $request->user()->id, 404);

        $drawing->delete();

        return response()->json(['deleted' => true]);
    }

    /** Erase several strokes at once (the "clear page" button). */
    public function clear(Request $request, Book $book, BookPdf $bookPdf): JsonResponse
    {
        $this->authorizePdf($request, $book, $bookPdf);
        $ids = $request->validate([
            'ids' => ['required', 'array', 'max:5000'],
            'ids.*' => ['integer'],
        ])['ids'];

        $deleted = ReaderDrawing::where('user_id', $request->user()->id)
            ->where('book_pdf_id', $bookPdf->id)
            ->whereIn('id', $ids)
            ->delete();

        return response()->json(['deleted' => $deleted]);
    }

    private function authorizePdf(Request $request, Book $book, BookPdf $bookPdf): void
    {
        abort_unless($bookPdf->book_id === $book->id, 404);
        abort_unless($bookPdf->user_id === $request->user()->id, 404);
    }
}
