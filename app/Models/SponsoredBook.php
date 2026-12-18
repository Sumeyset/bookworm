<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A sponsored book pick: a publisher or bookshop pays for a spot in the feed.
 * Always labelled "Sponsored", only books, never shown to Pro members,
 * and nothing about the reader is shared with the sponsor (only total views and clicks).
 */
class SponsoredBook extends Model
{
    protected $fillable = ['book_id', 'sponsor', 'blurb', 'url', 'starts_on', 'ends_on', 'active'];

    protected function casts(): array
    {
        return ['starts_on' => 'date', 'ends_on' => 'date', 'active' => 'boolean'];
    }

    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class);
    }

    public function scopeLive(Builder $query): Builder
    {
        $today = now()->toDateString();

        return $query->where('active', true)->whereDate('starts_on', '<=', $today)->whereDate('ends_on', '>=', $today);
    }

    public function isLive(): bool
    {
        return $this->active && $this->starts_on->lte(today()) && $this->ends_on->gte(today());
    }

    /** One live pick for this reader (none for Pro members), counted as one view. */
    public static function pickFor(?User $user): ?self
    {
        if (! $user || $user->isPro()) {
            return null;
        }
        $pick = self::live()->with('book')->inRandomOrder()->first();
        if ($pick) {
            self::whereKey($pick->id)->increment('impressions');
        }

        return $pick;
    }

    /** Where a click goes: the sponsor's link, or the book's page on Bookworm. */
    public function destination(): string
    {
        return $this->url ?: route('books.show', $this->book_id);
    }
}
