<?php

namespace App\Support;

use App\Models\ReadingSession;
use App\Models\Review;
use App\Models\User;
use Illuminate\Support\Carbon;

/** A reader's habits, worked out from their reading days, shelf and ratings (the Pro insights page). */
class ReadingInsights
{
    /** Cached until the reader's reading changes (and at most a day). */
    public static function for(User $user): array
    {
        return ReaderCache::remember($user, 'insights', now()->addDay(), fn () => self::compute($user));
    }

    public static function compute(User $user): array
    {
        $today = $user->localToday();
        $sessions = ReadingSession::where('user_id', $user->id)->get(['read_on', 'pages_read', 'minutes', 'book_id']);
        $finished = $user->shelfItems()->with('book:id,title,author_name,page_count')->where('status', 'read')->whereNotNull('read_at')->get();

        $yearStats = function (int $year) use ($sessions, $finished) {
            $s = $sessions->filter(fn ($row) => $row->read_on?->year === $year);

            return [
                'books' => $finished->filter(fn ($i) => $i->read_at->year === $year)->count(),
                'pages' => (int) $s->sum('pages_read'),
                'minutes' => (int) $s->sum('minutes'),
                'days' => $s->pluck('read_on')->map->toDateString()->unique()->count(),
            ];
        };

        // Pages (and listening minutes, which count like pages) per month, the last 12 months.
        $months = collect(range(11, 0))->map(function ($ago) use ($today, $sessions) {
            $month = $today->copy()->startOfMonth()->subMonths($ago);
            $rows = $sessions->filter(fn ($row) => $row->read_on && $row->read_on->isSameMonth($month));

            return ['label' => $month->translatedFormat('M'), 'value' => (int) $rows->sum('pages_read') + (int) $rows->sum('minutes')];
        });

        $days = $sessions->pluck('read_on')->filter()->map->toDateString()->unique()->sort()->values();
        $longest = 0;
        $run = 0;
        $previous = null;
        foreach ($days as $day) {
            $run = $previous && Carbon::parse($previous)->addDay()->toDateString() === $day ? $run + 1 : 1;
            $longest = max($longest, $run);
            $previous = $day;
        }

        $weekdays = $days->countBy(fn ($day) => Carbon::parse($day)->translatedFormat('l'))->sortDesc();
        $durations = $finished->filter(fn ($i) => $i->started_at && $i->read_at->gte($i->started_at))
            ->map(fn ($i) => max(1, $i->started_at->diffInDays($i->read_at)));
        $ratings = Review::where('user_id', $user->id)->whereNotNull('rating')->pluck('rating');

        return [
            'this_year' => $yearStats($today->year),
            'last_year' => $yearStats($today->year - 1),
            'months' => $months,
            'months_max' => max(1, $months->max('value')),
            'pages_per_day' => $days->count() ? (int) round(($sessions->sum('pages_read')) / $days->count()) : 0,
            'best_weekday' => $weekdays->keys()->first(),
            'days_to_finish' => $durations->count() ? (int) round($durations->median()) : null,
            'longest_streak' => $longest,
            'current_streak' => Streak::current($user),
            'top_authors' => $finished->pluck('book.author_name')->filter()->countBy()->sortDesc()->take(5),
            'average_rating' => $ratings->count() ? round($ratings->avg(), 1) : null,
            'ratings' => collect([5, 4, 3, 2, 1])->mapWithKeys(fn ($star) => [$star => $ratings->filter(fn ($r) => (int) ceil($r) === $star)->count()]),
            'formats' => $user->shelfItems()->whereNotNull('format')->get(['format'])->countBy('format'),
            'longest_book' => $finished->sortByDesc(fn ($i) => $i->total_pages ?: $i->book?->page_count)->first(),
        ];
    }
}
