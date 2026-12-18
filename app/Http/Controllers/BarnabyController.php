<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\BookClub;
use App\Models\BookClubSection;
use App\Models\BuddyRead;
use App\Models\UserBookShelf;
use App\Support\Barnaby\Barnaby;
use App\Support\Barnaby\BarnabyClient;
use App\Support\Barnaby\BarnabyUnavailable;
use App\Support\Pro;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Barnaby the worm: chat, recommendations, passage help, recaps, discussion questions. */
class BarnabyController extends Controller
{
    public function __construct(private Barnaby $barnaby) {}

    public function chat(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'message' => ['required', 'string', 'max:1500'],
            'history' => ['nullable', 'array', 'max:20'],
            'history.*.role' => ['required', 'in:user,assistant'],
            'history.*.text' => ['required', 'string', 'max:6000'],
            'book_id' => ['nullable', 'integer', 'exists:books,id'],
            'page' => ['nullable', 'integer', 'min:0', 'max:100000'],
        ]);

        return $this->answer($request, fn () => $this->barnaby->chat(
            $request->user(),
            trim($validated['message']),
            $validated['history'] ?? [],
            isset($validated['book_id']) ? Book::find($validated['book_id']) : null,
            $validated['page'] ?? null,
        ));
    }

    public function explain(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'text' => ['required', 'string', 'max:2000'],
            'book_id' => ['required', 'integer', 'exists:books,id'],
            'page' => ['nullable', 'integer', 'min:0', 'max:100000'],
        ]);

        return $this->answer($request, fn () => ['reply' => $this->barnaby->explain(Book::findOrFail($validated['book_id']), $validated['text'], $validated['page'] ?? null)]);
    }

    public function recap(Request $request, Book $book): JsonResponse
    {
        $validated = $request->validate(['page' => ['nullable', 'integer', 'min:1', 'max:100000']]);
        $item = $request->user()->shelfItems()->where('book_id', $book->id)->first();
        $page = (int) ($validated['page'] ?? $item?->current_page ?? 0);

        if (Pro::locked($request->user())) {
            return $this->proOnly(__('“Where was I?” recaps are a Bookworm Pro extra ✦ Barnaby rereads everything up to your bookmark and catches you up, without a single spoiler.'));
        }

        if ($page < 1) {
            return response()->json(['reply' => __('Move your bookmark first (or read a few pages), and Barnaby will catch you up on everything up to there. 🔖')], 200);
        }

        return $this->answer($request, fn () => ['reply' => $this->barnaby->recap($request->user(), $book, $page, $item?->total_pages ?? $book->page_count), 'page' => $page]);
    }

    public function discussion(Request $request, BuddyRead $buddyRead): JsonResponse
    {
        abort_unless($buddyRead->hasMember($request->user()), 404);

        // Spoiler-safe for everyone: only up to the page the slowest joined member has reached.
        $joined = $buddyRead->members()->whereNotNull('buddy_read_user.joined_at')->pluck('users.id');
        $items = UserBookShelf::query()->where('book_id', $buddyRead->book_id)->whereIn('user_id', $joined)->get();
        $page = $joined->map(fn ($id) => (int) ($items->firstWhere('user_id', $id)?->status === 'read' ? PHP_INT_MAX : ($items->firstWhere('user_id', $id)?->current_page ?? 0)))->min() ?? 0;
        $page = $page === PHP_INT_MAX ? (int) ($items->max('total_pages') ?: $buddyRead->book->page_count ?: 1000) : $page;

        return $this->answer($request, fn () => ['reply' => $this->barnaby->discussion($buddyRead->load('book'), max(0, $page)), 'page' => $page]);
    }

    public function who(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'book_id' => ['required', 'integer', 'exists:books,id'],
            'page' => ['required', 'integer', 'min:1', 'max:100000'],
        ]);

        if (Pro::locked($request->user())) {
            return $this->proOnly(__('“Who is this?” is a Bookworm Pro extra ✦ Barnaby reminds you who a character is, using only the pages you’ve read.'));
        }

        return $this->answer($request, fn () => ['reply' => $this->barnaby->who(Book::findOrFail($validated['book_id']), $validated['name'], (int) $validated['page'])]);
    }

    /** Barnaby's pick of the week (the same all week; doesn't use up the reader's questions). */
    public function weekly(Request $request): JsonResponse
    {
        if (! BarnabyClient::configured()) {
            return response()->json(['book' => null]);
        }
        try {
            return response()->json(['book' => $this->barnaby->weeklyPick($request->user())]);
        } catch (BarnabyUnavailable) {
            return response()->json(['book' => null]);
        }
    }

    /** Questions for one section of a book club's schedule (only up to that section's last page). */
    public function clubQuestions(Request $request, BookClub $club, BookClubSection $section): JsonResponse
    {
        abort_unless($club->hasMember($request->user()) && $section->round->book_club_id === $club->id, 404);
        $book = $section->round->book;

        return $this->answer($request, fn () => [
            'reply' => $this->barnaby->questions($book, $section->to_page, 'a book club', $section->title . " (pages {$section->from_page}–{$section->to_page})"),
            'page' => $section->to_page,
        ]);
    }

    private function answer(Request $request, Closure $work): JsonResponse
    {
        if (! BarnabyClient::configured()) {
            return response()->json(['reply' => __('Barnaby is still asleep in his book 💤 (No AI key is set up yet: add GEMINI_API_KEY or GROQ_API_KEY to .env.)'), 'offline' => true], 503);
        }

        [$allowed, $reason] = $this->barnaby->allow($request->user());
        if (! $allowed) {
            return response()->json(['reply' => $reason, 'limited' => true] + ($request->user()->isPro() || ! Pro::configured() ? [] : ['upgrade' => route('pro.show')]), 429);
        }

        try {
            $result = $work();
        } catch (BarnabyUnavailable) {
            return response()->json(['reply' => __('Barnaby got lost between the pages and couldn’t answer just now. Please try again in a minute. 🪱'), 'offline' => true], 503);
        }

        return response()->json($result + ['remaining' => $this->barnaby->remainingToday($request->user())]);
    }

    /** A friendly "this is a Pro extra" answer (it doesn't use up a question). */
    private function proOnly(string $message): JsonResponse
    {
        return response()->json(['reply' => $message, 'pro' => true, 'upgrade' => route('pro.show')]);
    }
}
