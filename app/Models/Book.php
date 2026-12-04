<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Book extends Model
{
    protected static function booted(): void
    {
        // A removed book takes its files with it: readers' PDFs/EPUBs and a cached or uploaded cover.
        static::deleting(function (Book $book): void {
            foreach ($book->bookPdfs()->pluck('path') as $path) {
                \Illuminate\Support\Facades\Storage::disk('local')->delete($path);
            }
            if ($book->cover_url) {
                \Illuminate\Support\Facades\Storage::disk('local')->delete(\App\Support\CoverCache::relativePath($book));
            }
        });

        // A new cover means new spine colours (worked out again from the cover).
        static::saving(function (Book $book): void {
            if ($book->isDirty('cover_url')) {
                $book->spine_color = null;
                $book->spine_text = null;
            }
        });

        // Keep a copy of a new cover on our own server straight away (after the
        // page is sent), so nobody waits for Open Library when it's first shown.
        static::saved(function (Book $book): void {
            if (! $book->cover_url || ! ($book->wasRecentlyCreated || $book->wasChanged('cover_url')) || app()->runningUnitTests()) {
                return;
            }
            $id = $book->id;
            dispatch(function () use ($id) {
                $fresh = Book::find($id);
                if ($fresh && \App\Support\CoverCache::ensure($fresh)) {
                    \App\Support\SpineColor::for($fresh);
                }
            })->afterResponse();
        });
    }

    protected $fillable = [
        'ol_id',
        'isbn',
        'title',
        'author_name',
        'cover_url',
        'first_publish_year',
        'page_count',
        'description',
    ];

    /** The reader who added this book themselves (null for books from Open Library). */
    public function addedBy(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'added_by');
    }

    public function isReaderAdded(): bool
    {
        return str_starts_with((string) $this->ol_id, 'user:');
    }

    public function canBeEditedBy(?User $user): bool
    {
        return $user && $this->isReaderAdded() && ($user->is_admin || $user->id === $this->added_by);
    }

    /**
     * Where to borrow or buy a copy: [label, emoji, url]. ISBN when we have it, otherwise title and author.
     *
     * @return array<int, array{0: string, 1: string, 2: string}>
     */
    public function findCopyLinks(): array
    {
        $query = $this->isbn ?: trim($this->title . ' ' . $this->author_name);
        $q = rawurlencode($query);
        $openLibrary = preg_match('/^OL\d+W$/', (string) $this->ol_id)
            ? 'https://openlibrary.org/works/' . $this->ol_id
            : 'https://openlibrary.org/search?q=' . $q;

        return [
            ['Borrow free (Open Library)', '📖', $openLibrary],
            ['Find it in a library near you', '🏛️', 'https://search.worldcat.org/search?q=' . $q],
            ['Google Books', '🔎', 'https://www.google.com/search?tbm=bks&q=' . $q],
            ['Buy from a bookshop', '🛍️', 'https://bookshop.org/search?keywords=' . $q],
        ];
    }

    /** Cover URL served from our own cache (see CoverController). */
    public function getCoverSrcAttribute(): ?string
    {
        return $this->cover_url
            ? route('covers.show', ['book' => $this->id, 'v' => \App\Support\CoverCache::key($this)])
            : null;
    }

    /** The other books in this book's series, in order. */
    public function seriesBooks()
    {
        return $this->series_name
            ? static::where('series_name', $this->series_name)->orderByRaw('series_number IS NULL')->orderBy('series_number')->orderBy('title')->get()
            : collect();
    }

    public function reviews()
    {
        return $this->hasMany(Review::class);
    }

    public function shelfItems()
    {
        return $this->hasMany(UserBookShelf::class);
    }

    public function bookPdfs(): HasMany
    {
        return $this->hasMany(BookPdf::class);
    }

}
