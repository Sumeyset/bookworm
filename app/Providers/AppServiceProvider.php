<?php

namespace App\Providers;

use App\Models\Post;
use App\Models\Review;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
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

        // Account emails in Bookworm's own words (the look is in resources/views/vendor/mail).
        VerifyEmail::toMailUsing(fn ($user, string $url) => (new MailMessage)
            ->subject(__('Welcome to Bookworm! Confirm your email 📚'))
            ->greeting(__('Hello :name!', ['name' => Str::before($user->name, ' ') ?: $user->name]))
            ->line(__('Welcome to Bookworm — we’re so glad you’re here. One tap to confirm this is your email, and your shelves are ready.'))
            ->action(__('Confirm my email'), $url)
            ->line(__('Didn’t sign up? You can ignore this email; nothing will happen.'))
            ->salutation(__('Happy reading,') . "\n" . __('Barnaby and the Bookworm team 🪱')));

        ResetPassword::toMailUsing(fn ($user, string $token) => (new MailMessage)
            ->subject(__('Reset your Bookworm password'))
            ->greeting(__('Hello :name!', ['name' => Str::before($user->name, ' ') ?: $user->name]))
            ->line(__('Someone (hopefully you) asked to reset the password for your Bookworm account.'))
            ->action(__('Choose a new password'), url(route('password.reset', ['token' => $token, 'email' => $user->getEmailForPasswordReset()], false)))
            ->line(__('This link works for :count minutes.', ['count' => config('auth.passwords.' . config('auth.defaults.passwords') . '.expire')]))
            ->line(__('Didn’t ask for this? Ignore this email and your password stays the same.'))
            ->salutation(__('Happy reading,') . "\n" . __('Barnaby and the Bookworm team 🪱')));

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
