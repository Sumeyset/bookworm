<?php

namespace App\Support;

use App\Models\User;
use Closure;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Caches work that depends on one reader's reading life (insights, recommendations).
 * The key includes a cheap fingerprint of their shelf, reading days and reviews, so the cache
 * is fresh the moment they update a book: nothing needs to remember to clear it.
 */
class ReaderCache
{
    public static function remember(User $user, string $name, \DateTimeInterface|\DateInterval|int $ttl, Closure $callback): mixed
    {
        return Cache::remember(
            "reader:{$user->id}:{$name}:" . app()->getLocale() . ':' . self::fingerprint($user),
            $ttl,
            $callback,
        );
    }

    /** Changes whenever a shelf item, reading day or review of this reader is added, changed or removed. */
    public static function fingerprint(User $user): string
    {
        $parts = [$user->localToday()->toDateString()]; // "this year", streaks and "today" move at midnight
        foreach (['user_book_shelves', 'reading_sessions', 'reviews'] as $table) {
            $row = DB::table($table)->where('user_id', $user->id)->selectRaw('COUNT(*) as total, MAX(updated_at) as changed')->first();
            $parts[] = $row->total . '@' . $row->changed;
        }

        return md5(implode('|', $parts));
    }
}
