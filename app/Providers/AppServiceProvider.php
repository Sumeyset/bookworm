<?php

namespace App\Providers;

use App\Models\Post;
use App\Models\Review;
use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Catch slow "one query per row" code early: tests fail on it, local development logs it.
        if (! app()->isProduction()) {
            Model::preventLazyLoading();
            if (! app()->runningUnitTests()) {
                Model::handleLazyLoadingViolationUsing(function ($model, $relation) {
                    logger()->warning('Lazy loading [' . $relation . '] on ' . $model::class . ' — eager-load it to avoid a query per row.');
                });
            }
        }

        // Page numbers everywhere use Bookworm's own accessible style.
        Paginator::defaultView('vendor.pagination.bookworm');
        Paginator::defaultSimpleView('vendor.pagination.bookworm');

        // Short, stable names for likes/comments instead of class names.
        Relation::morphMap([
            'post' => Post::class,
            'review' => Review::class,
            'user' => User::class,
        ]);

        // Passwords: at least 8 characters; in production also letters + numbers and not in a known data breach.
        Password::defaults(fn () => app()->isProduction()
            ? Password::min(8)->letters()->numbers()->uncompromised()
            : Password::min(8));

        // Rate limits: keep searches, posting and imports from being abused.
        $key = fn (Request $request) => $request->user()?->id ?: $request->ip();
        RateLimiter::for('search', fn (Request $request) => Limit::perMinute(40)->by($key($request)));
        RateLimiter::for('posting', fn (Request $request) => Limit::perMinute(20)->by($key($request)));
        RateLimiter::for('reactions', fn (Request $request) => Limit::perMinute(90)->by($key($request)));
        RateLimiter::for('import', fn (Request $request) => Limit::perHour(10)->by($key($request)));

        if ($codespace = config('services.codespaces.name')) {
            URL::forceRootUrl('https://' . $codespace . '-8000.' . config('services.codespaces.domain'));
            URL::forceScheme('https');
        }
    }
}
