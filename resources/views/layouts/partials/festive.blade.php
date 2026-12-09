{{--
    The Christmas season dress-up (App\Support\Season): falling snow behind everything and a small
    banner with the countdown (on a phone only on the signed-in home page, so it doesn't eat every page's first screen). Readers can close the banner and switch the snow off (resources/js/festive.js).
    The lights along the header come from html[data-festive] in resources/css/app.css.
--}}
@if (\App\Support\Season::isChristmas())
    <div class="festive-snow" aria-hidden="true"></div>
    @unless ($snowOnly ?? false)
        <aside class="festive-banner page-shell {{ auth()->check() && request()->routeIs('home') ? '' : 'festive-banner--not-here' }}" data-festive-banner="{{ now()->format('Y') }}" hidden aria-label="{{ __('Christmas at Bookworm') }}">
            <div class="festive-banner__inner">
                <span class="festive-banner__icon" aria-hidden="true">🎄</span>
                <p class="min-w-0 flex-1">
                    <strong>{{ __('Christmas at Bookworm') }}</strong>
                    <span class="festive-banner__text">{{ __('The Christmas tree shelf and the Christmas set are out for the holidays.') }}</span>
                    <x-season-countdown class="mt-1" />
                </p>
                <div class="flex shrink-0 flex-wrap items-center justify-end gap-2">
                    @auth
                        <a href="{{ route('users.show', auth()->user()->username) }}#bookshelf" class="festive-banner__link">{{ __('Decorate my shelf') }}</a>
                    @endauth
                    <button type="button" class="festive-banner__link" data-snow-toggle data-on="{{ __('Snow on') }}" data-off="{{ __('Snow off') }}">{{ __('Snow off') }}</button>
                    <button type="button" class="festive-banner__close" data-festive-close aria-label="{{ __('Close') }}">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
                    </button>
                </div>
            </div>
        </aside>
    @endunless
@endif
