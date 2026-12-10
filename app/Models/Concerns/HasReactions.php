<?php

namespace App\Models\Concerns;

use App\Models\Comment;
use App\Models\Like;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Collection;

/** Likes and comments, shared by posts and reviews. */
trait HasReactions
{
    public function likes(): MorphMany
    {
        return $this->morphMany(Like::class, 'likeable');
    }

    /** Newest likes first; the feed loads a few of these for "Liked by …". */
    public function recentLikes(): MorphMany
    {
        return $this->likes()->latest('id');
    }

    public function comments(): MorphMany
    {
        return $this->morphMany(Comment::class, 'commentable')->oldest();
    }

    /** How many replies a feed card or quote shows inline; the full thread is on the post page. */
    public const INLINE_REPLIES = 10;

    /**
     * Eager-load what a feed card needs: counts, whether $viewer liked it, and the comments.
     * With $replyLimit only the newest replies load per item, so one busy thread can't make a whole page slow.
     */
    public function scopeWithReactions(Builder $query, ?User $viewer, ?int $replyLimit = null): Builder
    {
        $hidden = $viewer?->blockedWithIds() ?? [];

        return $query
            ->withCount(['likes', 'comments' => fn ($comments) => $comments->whereNotIn('user_id', $hidden)])
            ->withExists(['likes as liked_by_viewer' => fn ($likes) => $likes->where('user_id', $viewer?->id ?? 0)])
            ->with(['recentLikes' => fn ($likes) => $likes->whereNotIn('user_id', $hidden)->limit(3)->with('user')])
            ->with(['comments' => fn ($comments) => $comments->whereNotIn('user_id', $hidden)->with('user')
                ->when($replyLimit, fn ($newest) => $newest->reorder()->latest()->latest('id')->limit($replyLimit))]);
    }

    /** The loaded replies in reading order (oldest first), whether or not they were limited to the newest few. */
    public function inlineReplies(): Collection
    {
        return $this->comments->sortBy([['created_at', 'asc'], ['id', 'asc']])->values();
    }

    public function reactionKey(): string
    {
        return $this->getMorphClass() . ':' . $this->getKey();
    }
}
