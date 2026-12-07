<?php

namespace App\Http\Controllers;

use App\Models\Post;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/**
 * The reading feed: posts and shared quotes, newest first.
 * "Following" shows you and the readers you follow; "Everyone" shows all readers.
 */
class FeedController extends Controller
{
    private const PAGE = 15;

    public function index(Request $request): View
    {
        $user = $request->user();
        // Everyone's posts by default; "Following" narrows it to the people you follow.
        $scope = $request->query('scope') === 'following' ? 'following' : 'everyone';
        // Calm the feed down: only posts about books, or only quotes.
        $kind = in_array($request->query('kind'), ['books', 'quotes'], true) ? $request->query('kind') : 'all';
        $muted = $user->muted_words ?? [];
        $before = $request->filled('before') ? Carbon::parse((string) $request->query('before')) : null;

        $authorIds = $scope === 'following'
            ? $user->following()->pluck('users.id')->push($user->id)
            : null;

        // Only posts and shared quotes. Ratings, reviews and reading progress
        // reach followers as notifications instead (see App\Support\FriendActivity).
        $followingIds = $user->following()->pluck('users.id')->push($user->id);
        $posts = Post::query()
            ->when($authorIds, fn ($q) => $q->whereIn('user_id', $authorIds))
            ->whereNotIn('user_id', $user->blockedWithIds())
            ->whereHas('user', fn ($authors) => $authors->whereNull('suspended_at')->where(fn ($a) => $a->where('is_private', false)->orWhereIn('users.id', $followingIds)))
            ->when($before, fn ($q) => $q->where('created_at', '<', $before))
            ->when($kind === 'books', fn ($q) => $q->where(fn ($q) => $q->whereNotNull('book_id')->orWhere('type', 'quote')))
            ->when($kind === 'quotes', fn ($q) => $q->where('type', 'quote'))
            ->when($muted, fn ($q) => $q->where(function ($q) use ($muted) {
                foreach ($muted as $word) {
                    $like = '%' . $word . '%';
                    $q->where(fn ($q) => $q->whereNull('body')->orWhereRaw('LOWER(body) NOT LIKE ?', [$like]))
                        ->where(fn ($q) => $q->whereNull('quote_text')->orWhereRaw('LOWER(quote_text) NOT LIKE ?', [$like]));
                }
            }))
            ->latest()
            ->latest('id')
            ->take(self::PAGE + 1)
            ->with(['user', 'book', 'photos'])
            ->withReactions($user, Post::INLINE_REPLIES)
            ->get();

        $items = $posts->take(self::PAGE)->values();
        $nextBefore = $posts->count() > self::PAGE ? $items->last()->created_at->toIso8601String() : null;

        return view('feed.index', [
            'items' => $items,
            'scope' => $scope,
            'kind' => $kind,
            'mutedCount' => count($muted),
            'nextBefore' => $nextBefore,
            'following' => $user->following()->withCount('reviews')->orderBy('name')->take(8)->get(),
            'shelfBooks' => $user->shelfItems()->with('book:id,title,author_name')->latest('updated_at')->take(300)->get()->pluck('book')->filter()->unique('id')->values(),
            'quoteCards' => $user->quoteCards()->with('highlight.bookPdf.book:id,title,author_name')->latest()->take(60)->get(),
        ]);
    }
}
