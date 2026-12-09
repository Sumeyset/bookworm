<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\User;
use App\Models\UserBookShelf;
use App\Support\Acorns;
use App\Support\BookTree;
use App\Support\ShelfScene;
use App\Support\ShelfStyle;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserController extends Controller
{
    /** Most books drawn on a profile's tree at once. */
    private const TREE_LIMIT = 1500;

    public function index(Request $request): View
    {
        $query = trim((string) $request->query('q', ''));

        $readers = User::query()
            ->when($query === '', fn ($users) => $users->whereKey([]))
            ->when($query !== '', fn ($users) => $users->searchReaders($query, $request->user()))
            ->withCount('reviews')
            ->paginate(12)
            ->withQueryString();

        $following = $request->user()->following()
            ->withCount(['followers', 'reviews'])
            ->orderBy('name')
            ->take(9)
            ->get();

        return view('users.index', compact('query', 'readers', 'following'));
    }

    /** Live search: the top five readers for what's typed so far. */
    public function suggest(Request $request): JsonResponse
    {
        $query = trim((string) $request->query('q', ''));
        if (mb_strlen($query) > 60) {
            return response()->json([]);
        }

        if ($query === '') {
            // A bare "@" in a post or reply: offer the readers you follow, most recently followed first.
            if (! $request->boolean('following')) {
                return response()->json([]);
            }
            $readers = $request->user()->following()
                ->withCount('followers')
                ->latest('user_follows.created_at')
                ->take(5)
                ->get(['users.id', 'name', 'username', 'profile_photo_path'])
                ->each(fn (User $reader) => $reader->followed_by_viewer = true);
        } else {
            $readers = User::query()
                ->searchReaders($query, $request->user())
                ->take(5)
                ->get(['id', 'name', 'username', 'profile_photo_path']);
        }

        return response()->json($readers->map(fn (User $reader) => [
            'name' => $reader->name,
            'username' => $reader->username,
            'photo' => $reader->profile_photo_url,
            'followers' => $reader->followers_count,
            'following' => (bool) $reader->followed_by_viewer,
            'url' => route('users.show', $reader->username),
        ]));
    }

    /** Followers / following, 30 at a time (so long lists always load). */
    public function connections(Request $request, User $user, string $list): View
    {
        $viewer = $request->user();
        abort_if($viewer->isBlockedWith($user) || ($user->suspended_at && ! $viewer->is_admin), 404);
        abort_unless($user->visibleTo($viewer), 403);

        $people = ($list === 'followers' ? $user->followers() : $user->following())
            ->whereNull('suspended_at')
            ->whereNotIn('users.id', $viewer->blockedWithIds())
            ->orderBy('name')
            ->paginate(30);

        return view('users.connections', ['profile' => $user, 'list' => $list, 'people' => $people, 'myFollowing' => $viewer->following()->pluck('users.id')]);
    }

    public function show(Request $request, User $user): View
    {
        $viewer = $request->user();
        abort_if($viewer->isBlockedWith($user) || ($user->suspended_at && ! $viewer->is_admin && $viewer->isNot($user)), 404);
        $user->loadCount(['followers', 'following', 'reviews', 'posts']);

        // Private accounts: only their followers see past the header.
        if (! $user->visibleTo($viewer)) {
            return view('users.locked', [
                'profile' => $user,
                'isOwnProfile' => false,
                'isFollowing' => false,
                'requested' => $viewer->sentFollowRequests()->where('users.id', $user->id)->exists(),
            ]);
        }

        if ($request->user()->is($user)) {
            Acorns::welcome($user);
        }

        $isOwnProfile = $request->user()->id === $user->id;

        $isFollowing = $request->user()
            ->following()
            ->where('users.id', $user->id)
            ->exists();

        $requestedStatus = (string) $request->query('status', '');
        $status = array_key_exists($requestedStatus, UserBookShelf::STATUSES) ? $requestedStatus : '';
        $query = trim((string) $request->query('q', ''));
        $requestedSort = (string) $request->query('sort', 'recent');
        $sort = in_array($requestedSort, ['recent', 'added', 'title'], true) ? $requestedSort : 'recent';

        $shelfRelation = $user->shelfItems();
        $hasShelfItems = (clone $shelfRelation)->exists();
        $shelfStatusCounts = (clone $shelfRelation)
            ->when(! $isOwnProfile, fn ($items) => $items
                ->where('status', 'read')
                ->whereHas('book.reviews', fn ($reviews) => $reviews->where('user_id', $user->id)))
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $shelfQuery = $shelfRelation
            ->with([
                'book.bookPdfs' => fn ($pdfs) => $pdfs->where('user_id', $user->id),
                'book.reviews' => fn ($reviews) => $reviews->where('user_id', $user->id),
                'stickyNotes.author',
            ])
            ->when(! $isOwnProfile, fn ($items) => $items
                ->where('status', 'read')
                ->whereHas('book.reviews', fn ($reviews) => $reviews->where('user_id', $user->id)))
            ->when($status !== '', fn ($items) => $items->where('status', $status))
            ->when($query !== '', fn ($items) => $items->whereHas('book', function ($books) use ($query) {
                $books->where('title', 'like', '%' . $query . '%')
                    ->orWhere('author_name', 'like', '%' . $query . '%');
            }))
            ->when($sort === 'title', fn ($items) => $items->orderBy(
                Book::query()->select('title')->whereColumn('books.id', 'user_book_shelves.book_id'),
            ))
            ->when($sort === 'added', fn ($items) => $items->oldest('created_at'))
            ->when($sort === 'recent', fn ($items) => $items->latest('updated_at'));

        $bookshelf = $shelfQuery->paginate(12)->withQueryString();
        foreach ($bookshelf as $shelfItem) {
            $review = $shelfItem->book->reviews->first();
            $shelfItem->setAttribute('rating', $review?->rating);
            $shelfItem->setAttribute('review_body', $review?->body);
        }

        if (! $hasShelfItems) {
            $legacyReviews = $user->reviews()
                ->with([
                    'book',
                    'book.bookPdfs' => fn ($pdfs) => $pdfs->where('user_id', $user->id),
                ])
                ->when($status !== '' && $status !== 'read', fn ($reviews) => $reviews->whereRaw('1 = 0'))
                ->when($query !== '', fn ($reviews) => $reviews->whereHas('book', function ($books) use ($query) {
                    $books->where('title', 'like', '%' . $query . '%')
                        ->orWhere('author_name', 'like', '%' . $query . '%');
                }))
                ->when($sort === 'title', fn ($reviews) => $reviews->orderBy(
                    Book::query()->select('title')->whereColumn('books.id', 'reviews.book_id'),
                ))
                ->when($sort === 'added', fn ($reviews) => $reviews->oldest('created_at'))
                ->when($sort === 'recent', fn ($reviews) => $reviews->latest('updated_at'))
                ->paginate(12)
                ->withQueryString();

            $legacyReviews->setCollection($legacyReviews->getCollection()->map(function ($review): UserBookShelf {
                $shelfItem = new UserBookShelf([
                    'book_id' => $review->book_id,
                    'status' => 'read',
                    'read_at' => $review->updated_at,
                ]);
                $shelfItem->setRelation('book', $review->book);
                $shelfItem->setAttribute('rating', $review->rating);
                $shelfItem->setAttribute('review_body', $review->body);
                $shelfItem->setAttribute('created_at', $review->created_at);
                $shelfItem->setAttribute('updated_at', $review->updated_at);

                return $shelfItem;
            }));

            $bookshelf = $legacyReviews;
            $shelfStatusCounts = $shelfStatusCounts->put('read', $user->reviews()->count());
        }

        // One query for every book on the tree; stats are computed from it
        // instead of running a separate query for each number.
        $allUserShelfItems = $user->shelfItems()
            ->with([
                'book.bookPdfs' => fn ($pdfs) => $pdfs->where('user_id', $user->id)->latest(),
                'book.reviews' => fn ($reviews) => $reviews->where('user_id', $user->id),
                // Sticky notes in one query (the owner sees all; a friend only their own).
                'stickyNotes' => fn ($notes) => $notes->with('author:id,name')->when(! $isOwnProfile, fn ($q) => $q->where('author_id', $viewer->id)),
            ])
            // A bound, so a library of tens of thousands of books can't take the page down.
            // The tree shows the most recently touched ones; the shelf list below pages through all.
            ->latest('updated_at')
            ->take(self::TREE_LIMIT)
            ->get();

        $readThisYear = $allUserShelfItems->filter(
            fn ($item) => $item->status === 'read' && $item->read_at?->year === now()->year,
        );
        $monthlyReads = $readThisYear->countBy(fn ($item) => (int) $item->read_at->format('n'));

        $treeItems = $isOwnProfile
            ? $allUserShelfItems
            : $allUserShelfItems->filter(fn ($item) => $item->status === 'read' && $item->book->reviews->isNotEmpty());
        $scene = ShelfStyle::for($user)['scene'];
        $treeShelves = $scene
            ? ShelfScene::shelves($scene, $user, $treeItems, $isOwnProfile)
            : BookTree::build($user, $treeItems, $isOwnProfile);

        // Books that no longer fit where they were (a shelf that holds fewer
        // books in this style) were moved on screen; remember where they went.
        if ($isOwnProfile) {
            foreach ($treeShelves as $shelf) {
                foreach ($shelf['items'] as $order => $item) {
                    $item->forceFill(['shelf_slot' => $shelf['slot'], 'shelf_order' => $order]);
                    if ($item->isDirty(['shelf_slot', 'shelf_order'])) {
                        $item->saveQuietly();
                    }
                }
            }
        }

        // Instagram-style grid of the reader's posts, newest first.
        $posts = $user->posts()
            ->with(['photos', 'book'])
            ->withCount(['likes', 'comments'])
            ->latest()
            ->latest('id')
            ->paginate(18, ['*'], 'posts')
            ->withQueryString()
            ->fragment('posts');

        return view('users.show', [
            'profile' => $user,
            'posts' => $posts,
            'bookshelf' => $bookshelf,
            'shelfStatuses' => UserBookShelf::statusLabels(),
            'shelfStatus' => $status,
            'shelfQuery' => $query,
            'shelfSort' => $sort,
            'shelfStatusCounts' => $shelfStatusCounts->put('all', $shelfStatusCounts->sum()),
            'isOwnProfile' => $isOwnProfile,
            'isFollowing' => $isFollowing,
            'requested' => false,
            'treeShelves' => $treeShelves,
            'treeBookCount' => $treeItems->count(),
            'readingStats' => [
                'books_this_year' => $readThisYear->count(),
                'currently_reading' => $allUserShelfItems->where('status', 'reading')->count(),
                'pages_read' => $readThisYear->sum('total_pages'),
                'monthly_reads' => collect(range(1, 12))->map(fn ($month) => $monthlyReads[$month] ?? 0),
                'yearly_goal' => $user->yearly_reading_goal ?: 12,
                'genres' => $user->preferred_genres ?? [],
            ],
        ]);
    }
}
