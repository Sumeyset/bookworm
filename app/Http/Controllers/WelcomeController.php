<?php

namespace App\Http\Controllers;

use App\Support\ReadingQuotes;
use App\Support\Recommender;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\View\View;
use UnexpectedValueException;

class WelcomeController extends Controller
{
    public function __invoke(): View
    {
        if (auth()->guest()) {
            return view('landing');
        }

        $quote = null;

        // The quote is cached for a day. If ZenQuotes is slow or down we
        // remember that for 30 minutes, so the home page never waits on it
        // again (it used to block every page load for up to 8 seconds).
        $quote = Cache::get('zenquotes:today');

        // ZenQuotes only speaks English; in other languages the quote comes from Bookworm's own translated shelf.
        // Off by default (licence to be checked): BOOKWORM_ZENQUOTES=true turns it back on.
        $english = app()->getLocale() === 'en' && config('bookworm.zenquotes');
        if (! $english) {
            $quote = null;
        }

        if ($english && $quote === null && ! Cache::has('zenquotes:unavailable')) {
            try {
                $quotes = Http::timeout(2)->connectTimeout(2)
                    ->get('https://zenquotes.io/api/today')
                    ->throw()
                    ->json();

                $dailyQuote = $quotes[0] ?? null;

                if (! is_array($dailyQuote) || empty($dailyQuote['q']) || empty($dailyQuote['a'])) {
                    throw new UnexpectedValueException('ZenQuotes returned an invalid daily quote response.');
                }

                $quote = ['text' => $dailyQuote['q'], 'author' => $dailyQuote['a']];
                Cache::put('zenquotes:today', $quote, now()->endOfDay());
            } catch (ConnectionException|RequestException|UnexpectedValueException $exception) {
                report($exception);
                Cache::put('zenquotes:unavailable', true, now()->addMinutes(30));
            }
        }

        // Never show an error: fall back to Bookworm's own little shelf of quotes.
        $quoteFromService = $quote !== null;
        $quote ??= ReadingQuotes::today();
        $quoteError = false;

        $user = auth()->user();
        $reading = $user->shelfItems()
            ->with('book')
            ->where('status', 'reading')
            ->latest('updated_at')
            ->take(4)
            ->get();
        $shelfCount = $user->shelfItems()->count();

        $streak = $user->readingStreak();
        $readToday = $user->readingSessions()->whereDate('read_on', $user->localToday()->toDateString())->exists();
        // First steps for new readers; the card disappears once they're all done.
        $gettingStarted = [
            ['📚', __('Add your first book'), __('Search or import your list.'), $shelfCount > 0, route('books.index')],
            ['🎯', __('Tell us what you like'), __('Favourite genres and a yearly goal.'), (bool) $user->onboarding_completed_at, route('onboarding.show')],
            ['🪟', __('Choose your room'), __('A tree, a window nook, wall shelves…'), (bool) $user->shelf_style, route('users.show', $user->username) . '#bookshelf'],
            ['👋', __('Follow a reader'), __('See what friends are reading.'), $user->following()->exists(), route('users.index')],
            ['🖼️', __('Add a photo or bio'), __('Help friends recognise you.'), (bool) ($user->profile_photo_path || $user->bio), route('profile.edit')],
            ['☕', __('Join a club or reading room'), __('Read along with others.'), $user->bookClubs()->exists(), route('clubs.index')],
        ];
        $gettingStartedDone = collect($gettingStarted)->where(3, true)->count();

        $recommendations = array_slice(Recommender::for($user, includeGenres: false), 0, 1);

        return view('welcome', compact('quote', 'quoteError', 'quoteFromService', 'gettingStarted', 'gettingStartedDone', 'reading', 'shelfCount', 'streak', 'readToday', 'recommendations'));
    }
}
