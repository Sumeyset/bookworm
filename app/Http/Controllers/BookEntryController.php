<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\UserBookShelf;
use App\Support\CoverCache;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Books readers add themselves when the Open Library search doesn't find them. */
class BookEntryController extends Controller
{
    public function create(Request $request): View
    {
        return view('books.entry', [
            'book' => new Book(['title' => Str::limit(trim((string) $request->query('title')), 250, '')]),
            'statuses' => UserBookShelf::statusLabels(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request, withStatus: true);
        $user = $request->user();

        // Already on Bookworm? Use that book instead of making a twin.
        $book = $data['isbn'] ? Book::where('isbn', $data['isbn'])->first() : null;
        $book ??= Book::whereRaw('LOWER(title) = ?', [mb_strtolower($data['title'])])
            ->when($data['author_name'], fn ($q) => $q->whereRaw('LOWER(author_name) = ?', [mb_strtolower($data['author_name'])]), fn ($q) => $q->whereNull('author_name'))
            ->first();
        $found = (bool) $book;

        if (! $book) {
            $book = new Book(collect($data)->only(['title', 'author_name', 'first_publish_year', 'page_count', 'isbn', 'description'])->all());
            $book->ol_id = 'user:' . Str::lower(Str::ulid());
            $book->added_by = $user->id;
            $book->save();
            $this->saveCover($request, $book);
        }

        $item = $user->shelfItems()->firstOrNew(['book_id' => $book->id]);
        if (! $item->exists) {
            $item->fill([
                'status' => $data['status'],
                'total_pages' => $book->page_count,
                'read_at' => $data['status'] === 'read' ? now() : null,
            ])->save();
        }

        return to_route('books.show', $book)->with('status', $found
            ? __('That book was already on Bookworm, so we added it to your shelf.')
            : __('Thanks! “:title” is now on Bookworm and on your shelf.', ['title' => $book->title]));
    }

    public function edit(Request $request, Book $book): View
    {
        abort_unless($book->canBeEditedBy($request->user()), 403);

        return view('books.entry', ['book' => $book, 'statuses' => UserBookShelf::statusLabels()]);
    }

    public function update(Request $request, Book $book): RedirectResponse
    {
        abort_unless($book->canBeEditedBy($request->user()), 403);
        $data = $this->validated($request, withStatus: false, ignore: $book);
        $book->fill(collect($data)->only(['title', 'author_name', 'first_publish_year', 'page_count', 'isbn', 'description'])->all())->save();
        $this->saveCover($request, $book);
        if ($request->boolean('remove_cover') && ! $request->hasFile('cover')) {
            $book->forceFill(['cover_url' => null])->save();
        }

        return to_route('books.show', $book)->with('status', __('Book details saved.'));
    }

    private function validated(Request $request, bool $withStatus, ?Book $ignore = null): array
    {
        $request->merge(['isbn' => preg_replace('/[^0-9Xx]/', '', (string) $request->input('isbn')) ?: null]);
        $data = $request->validate([
            'title' => ['required', 'string', 'max:250'],
            'author_name' => ['nullable', 'string', 'max:250'],
            'first_publish_year' => ['nullable', 'integer', 'min:1', 'max:' . (now()->year + 2)],
            'page_count' => ['nullable', 'integer', 'min:1', 'max:20000'],
            'isbn' => ['nullable', 'string', 'regex:/^(\d{9}[\dXx]|\d{13})$/', Rule::unique('books', 'isbn')->ignore($ignore?->id)],
            'description' => ['nullable', 'string', 'max:2000'],
            'cover' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'status' => [$withStatus ? 'required' : 'nullable', Rule::in(array_keys(UserBookShelf::STATUSES))],
        ], [
            'isbn.regex' => __('An ISBN has 10 or 13 digits.'),
            'isbn.unique' => __('A book with this ISBN is already on Bookworm — search for it instead.'),
            'cover.image' => __('The cover must be a photo (JPG, PNG or WebP).'),
        ]);
        $data['title'] = trim($data['title']);
        $data['author_name'] = isset($data['author_name']) ? trim($data['author_name']) ?: null : null;
        $data['isbn'] = isset($data['isbn']) ? strtoupper($data['isbn']) : null;

        return $data;
    }

    private function saveCover(Request $request, Book $book): void
    {
        if (! $request->hasFile('cover')) {
            return;
        }
        $book->cover_url = 'upload:' . Str::random(12);
        if (CoverCache::storeUpload($book, $request->file('cover'))) {
            $book->save();
        } else {
            $book->refresh();
        }
    }
}
