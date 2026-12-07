<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Review;
use App\Support\BookInsights;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ReviewController extends Controller
{
    public function store(Request $request, Book $book): RedirectResponse
    {
        $validated = $request->validate([
            'rating' => ['required', 'numeric', 'between:0.5,5', 'multiple_of:0.5'],
            'body' => ['nullable', 'string', 'max:3000'],
            'moods' => ['nullable', 'array', 'max:3'],
            'moods.*' => [Rule::in(array_keys(BookInsights::MOODS))],
            'pace' => ['nullable', Rule::in(array_keys(BookInsights::PACES))],
            'spoiler' => ['nullable', 'boolean'],
        ], ['moods.max' => __('Pick up to 3 moods.')]);

        $book->reviews()->updateOrCreate(
            ['user_id' => $request->user()->id],
            [
                'rating' => $validated['rating'],
                'body' => $validated['body'] ?? null,
                'moods' => array_values(array_unique($validated['moods'] ?? [])) ?: null,
                'pace' => $validated['pace'] ?? null,
                'is_spoiler' => $request->boolean('spoiler'),
            ],
        );
        $request->user()->shelfItems()
            ->firstOrNew(['book_id' => $book->id])
            ->markAsRead();

        return to_route('books.show', $book)->with('status', __('Your review has been saved.'));
    }

    public function destroy(Request $request, Review $review): RedirectResponse
    {
        abort_unless($review->user_id === $request->user()->id, 403);

        $book = $review->book;
        $review->delete();

        return to_route('books.show', $book)->with('status', __('Your review has been deleted.'));
    }
}
